<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SetLocale;
use App\Models\Brand;
use App\Models\Smartphone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return View
     */
    public function index(Request $request)
    {
        // one card per model, not one per storage variant
        $bestSelling = Smartphone::bestSelling()->withAvg('reviews', 'rating')->withCount('reviews')->take(30)->get()->unique('model_name')->take(8);
        $topBrands = Brand::inRandomOrder()->take(6)->get();

        return view('layout/app', [
            'smartphones' => $bestSelling,
            'brands' => $topBrands,
        ]);
    }

    /**
     * Hide the demo notice for a year. Fallback for browsers without JavaScript;
     * with JavaScript the cookie is set directly in the browser.
     *
     * @return RedirectResponse
     */
    public function dismissDemoNotice(Request $request)
    {
        return back()->withCookie(cookie('demo_notice_dismissed', '1', 60 * 24 * 365));
    }

    /**
     * Remember the visitor's language for a year and go to the same page in that language.
     *
     * @param  string  $locale
     * @return RedirectResponse
     */
    public function switchLocale(Request $request, $locale)
    {
        abort_unless(array_key_exists($locale, config('app.locales')), 404);

        // url()->previous() is this site's page the switch was used on (or the homepage)
        return redirect(localizedUrl($locale, url()->previous(route('home'))))
            ->withCookie(cookie(SetLocale::COOKIE, $locale, 60 * 24 * 365));
    }

    /**
     * Pages for search engines: the shop's fixed pages, every brand and every product.
     */
    public function sitemap()
    {
        $pages = collect(['home', 'smartphones', 'about', 'contact', 'shipping', 'payment-methods', 'returns', 'terms', 'privacy'])
            ->map(fn ($name) => ['loc' => route($name), 'lastmod' => null]);
        $brands = Brand::has('smartphones')->orderBy('name')->get()
            ->map(fn ($brand) => ['loc' => route('smartphones.brand', Str::slug($brand->name)), 'lastmod' => null]);
        $products = Smartphone::query()->orderBy('id')->get(['id', 'name', 'updated_at'])
            ->map(fn ($smartphone) => ['loc' => route('details', $smartphone), 'lastmod' => $smartphone->updated_at]);

        return response()->view('sitemap', ['urls' => $pages->concat($brands)->concat($products)])
            ->header('Content-Type', 'application/xml');
    }

    /**
     * Unknown URLs. Missing files (images, scripts) get a plain 404 instead of the full page.
     */
    public function notFound(Request $request)
    {
        if (preg_match('/\.(png|jpe?g|gif|svg|webp|ico|css|js|map|json|xml|txt|woff2?|ttf|eot|php)$/i', $request->path())) {
            return response('Not Found', 404)->header('Content-Type', 'text/plain');
        }

        abort(404);
    }

    /**
     * Throws on purpose, so admins can check the 500 page and its diagnostics.
     */
    public function errorTest()
    {
        throw new \RuntimeException('Test error triggered from the admin zone. Nothing is broken.');
    }
}
