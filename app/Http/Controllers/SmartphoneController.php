<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Color;
use App\Models\Image;
use App\Models\Smartphone;
use App\Support\CatalogFilters;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Carbon;

class SmartphoneController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return View
     */
    public function index(Request $request)
    {
        $filters = CatalogFilters::fromRequest($request);

        // one clean URL per set of filters; old links (?Apple=Apple&min-price=…) redirect permanently
        if ((string) $request->server('QUERY_STRING') !== $filters->canonicalQueryString()) {
            return redirect()->to($filters->url([], true), $filters->legacy ? 301 : 302);
        }

        $smartphones = $filters->applySort($filters->apply(Smartphone::query()))
            ->with(['images', 'brand', 'color'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->paginate(12)
            ->withPath($filters->url());

        $data = [
            'smartphones' => $smartphones,
            'filters' => $filters,
            'facets' => $filters->facets(),
            'priceBounds' => CatalogFilters::priceBounds(),
        ];

        // filter changes from catalog-filters.js: only the parts of the page that change
        if ($request->header('X-Catalog-Partial') === '1') {
            return response()->json([
                'title' => $filters->pageTitle(),
                'status' => trans_choice(':count phone|:count phones', $smartphones->total(), ['count' => $smartphones->total()]),
                'filters' => view('layout.products.partials.filters', $data)->render(),
                'results' => view('layout.products.partials.results', $data)->render(),
            ])->header('Vary', 'X-Catalog-Partial')->header('Cache-Control', 'no-store, private');
        }

        return response()->view('layout.products.smartphones', $data)->header('Vary', 'X-Catalog-Partial');
    }

    /**
     * Search suggestions for the header search box.
     *
     * @return JsonResponse
     */
    public function suggest(Request $request)
    {
        $filters = CatalogFilters::fromRequest($request);
        if (mb_strlen($filters->q) < 2) {
            return response()->json(['results' => [], 'total' => 0]);
        }

        $query = $filters->apply(Smartphone::query());
        $total = (clone $query)->count();
        $results = $filters->applySort($query)->with(['images', 'brand'])->limit(6)->get()
            ->map(function (Smartphone $smartphone) {
                $image = $smartphone->images->first();

                return [
                    'name' => $smartphone->name,
                    'price' => formattedPrice($smartphone->current_price),
                    'in_stock' => $smartphone->quantity > 0,
                    'image' => $image ? $image->thumb_url : null,
                    'url' => route('details', $smartphone),
                ];
            });

        return response()->json([
            'results' => $results,
            'total' => $total,
            'all_url' => $filters->url(),
        ]);
    }

    const ADMIN_SORTS = [
        'newest' => ['id', 'desc'],
        'name' => ['name', 'asc'],
        'price-asc' => ['price', 'asc'],
        'price-desc' => ['price', 'desc'],
        'stock' => ['quantity', 'asc'],
    ];

    /**
     * Admin product list with a name search and sorting.
     */
    public function adminIndex(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $sort = (string) $request->query('sort', '');
        $sort = array_key_exists($sort, self::ADMIN_SORTS) ? $sort : 'newest';
        [$column, $direction] = self::ADMIN_SORTS[$sort];

        $smartphones = Smartphone::query()
            ->with(['images', 'brand'])
            ->when($q !== '', fn ($query) => $query->whereRaw('smartphones.name ilike ?', ['%'.addcslashes($q, '%_\\').'%']))
            ->orderBy($column, $direction)
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('layout.admin.admin', ['smartphones' => $smartphones, 'q' => $q, 'sort' => $sort]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Application|Factory|View|Response
     */
    public function create()
    {
        return view('layout.admin.create', [
            'brands' => Brand::orderBy('name')->get(),
            'colors' => Color::orderBy('id')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Application|RedirectResponse|Redirector
     */
    public function store(Request $request)
    {
        $request->validate($this->rules($request));

        if ($request->color != null) {
            $color_id = Color::firstWhere('name_en', $request->color)->id;
        } else {
            $color_id = null;
        }

        if ($request->brand != null) {
            $brand_id = Brand::firstWhere('name', $request->brand)->id;
        } else {
            $brand_id = null;
        }

        $smartphone = Smartphone::create([
            'name' => $request->name,
            'price' => $request->price,
            ...$this->saleFields($request),
            'quantity' => $request->quantity,
            'description' => $request->description,
            'description_translations' => $this->descriptionTranslations($request),
            'operating_system' => $request->operating_system,
            'os_version' => $request->os_version,
            'display_size' => $request->display_size,
            'resolution' => $request->resolution,
            'height' => $request->height,
            'width' => $request->width,
            'thickness' => $request->thickness,
            'ram' => $request->ram,
            'color_id' => $color_id,
            'brand_id' => $brand_id,
        ]);
        if ($request->user()->isDemoAdmin()) {
            $smartphone->forceFill(['demo_owner_id' => $request->user()->id])->save();
        }

        foreach ($request->file('images', []) as $image) {
            Image::storeUpload($image, $smartphone);
        }

        return redirect()->route('admin')->with('success_message', __('Product :name was successfully added!', ['name' => $request->name]));
    }

    /**
     * Display the specified resource.
     *
     * @return Application|Factory|View
     */
    public function show(Request $request, Smartphone $smartphone)
    {
        // old links (/smartphones/24) and renamed phones go to the current URL
        if ($request->route()->originalParameter('smartphone') !== $smartphone->getRouteKey()) {
            return redirect()->route('details', $smartphone, 301);
        }

        return view('layout.products.details', [
            'smartphone' => $smartphone->load(['images', 'brand', 'reviews.user']),
            'similar' => $smartphone->similar(),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return Application|Factory|View|Response
     */
    public function edit(Smartphone $smartphone)
    {
        return view('layout.admin.edit', [
            'smartphone' => $smartphone->load(['images', 'brand', 'color']),
            'brands' => Brand::orderBy('name')->get(),
            'colors' => Color::orderBy('id')->get(),
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Application|RedirectResponse|Response|Redirector
     */
    public function update(Request $request, Smartphone $smartphone)
    {
        $request->validate($this->rules($request));

        // images ticked for removal; only this phone's own images can be removed
        foreach ($smartphone->images()->whereIn('id', (array) $request->input('remove_images', []))->get() as $image) {
            $image->deleteFile();
            $image->delete();
        }

        foreach ($request->file('images', []) as $image) {
            Image::storeUpload($image, $smartphone);
        }

        if ($request->color != null) {
            $color_id = Color::firstWhere('name_en', $request->color)->id;
        } else {
            $color_id = null;
        }

        if ($request->brand != null) {
            $brand_id = Brand::firstWhere('name', $request->brand)->id;
        } else {
            $brand_id = null;
        }

        $smartphone->update([
            'name' => $request->name,
            'price' => $request->price,
            ...$this->saleFields($request),
            'quantity' => $request->quantity,
            'description' => $request->description,
            'description_translations' => $this->descriptionTranslations($request),
            'operating_system' => $request->operating_system,
            'os_version' => $request->os_version,
            'display_size' => $request->display_size,
            'resolution' => $request->resolution,
            'height' => $request->height,
            'width' => $request->width,
            'thickness' => $request->thickness,
            'ram' => $request->ram,
            'color_id' => $color_id,
            'brand_id' => $brand_id,
        ]);

        return redirect()->route('admin')->with('success_message', __('Product :name was successfully updated!', ['name' => $smartphone->name]));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return RedirectResponse|Response
     */
    public function destroy(Request $request, Smartphone $smartphone)
    {
        // past orders keep pointing at their phones
        if ($smartphone->orders()->exists()) {
            return back()->withErrors(['delete' => __(':name has been ordered, so it can\'t be deleted. Set its stock to 0 to stop selling it.', ['name' => $smartphone->name])]);
        }

        // the files go last, so a phone that could not be deleted keeps its photos
        $images = $smartphone->images()->get();
        $smartphone->delete();
        foreach ($images as $image) {
            $image->deleteFile();
        }

        return back()->with('success_message', __('Product :name was successfully deleted!', ['name' => $smartphone->name]));
    }

    /**
     * Non-English descriptions from the form, e.g. description_de → ['de' => ...].
     *
     * @return array
     */
    private function descriptionTranslations(Request $request)
    {
        $translations = [];
        foreach (array_keys(config('app.locales')) as $locale) {
            if ($locale !== 'en' && filled($request->input("description_$locale"))) {
                $translations[$locale] = $request->input("description_$locale");
            }
        }

        return $translations;
    }

    /**
     * Sale price and dates from the form; the dates are entered in the shop's time zone.
     */
    private function saleFields(Request $request)
    {
        $date = fn ($value) => filled($value) ? Carbon::parse($value, config('demo.reset.timezone')) : null;

        return [
            'sale_price' => filled($request->sale_price) ? $request->sale_price : null,
            'sale_starts_at' => $date($request->sale_starts_at),
            'sale_ends_at' => $date($request->sale_ends_at),
        ];
    }

    /**
     * Validation rules shared by the create and edit forms.
     *
     * @return array
     */
    private function rules(Request $request)
    {
        // demo admins: fewer and smaller images per save
        $demo = $request->user()->isDemoAdmin();

        return [
            'name' => 'required|string|max:255',
            // the limits keep the largest possible order total within its decimal column
            'price' => 'required|numeric|min:0|max:100000',
            'quantity' => 'required|integer|min:0|max:10000',
            'sale_price' => 'nullable|numeric|min:0|lt:price',
            'sale_starts_at' => 'nullable|date',
            'sale_ends_at' => $request->filled('sale_starts_at') ? 'nullable|date|after:sale_starts_at' : 'nullable|date',
            'description' => 'nullable|string',
            'description_de' => 'nullable|string',
            'description_sk' => 'nullable|string',
            'ram' => 'nullable|integer|min:0',
            'operating_system' => 'nullable|string|max:255',
            'os_version' => 'nullable|integer|min:0',
            'display_size' => 'nullable|numeric|min:0',
            'resolution' => 'nullable|string|max:255',
            'height' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'thickness' => 'nullable|numeric|min:0',
            'color' => 'nullable|exists:colors,name_en',
            'brand' => 'nullable|exists:brands,name',
            // only real images, so nothing executable ends up in public/uploads
            'images' => $demo ? 'nullable|array|max:3' : 'nullable|array',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:'.($demo ? 2048 : 10240),
            'remove_images' => 'nullable|array',
            'remove_images.*' => 'integer',
        ];
    }
}
