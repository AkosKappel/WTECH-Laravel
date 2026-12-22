<?php

namespace App\Support;

use App\Models\Brand;
use App\Models\Color;
use App\Models\Smartphone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Catalog search, filters and sorting, read from clean query parameters such as
 * ?q=pixel&brand=apple,google&color=green&price=100-500&sort=price-asc.
 * A single brand is part of the path instead: /smartphones/brand/apple?color=green.
 *
 * Parameters (always in this order, defaults left out):
 *   q        search text, typo-tolerant
 *   brand    brand slugs, comma-separated
 *   color    colour names, comma-separated
 *   price    "min-max", either side optional ("100-", "-500")
 *   ram      4 (≤ 4 GB), 6, 8, 12 (≥ 12 GB)
 *   display  compact (< 6.2"), standard, large (> 6.6")
 *   os       android, ios, other
 *   stock    "in" = in stock only
 *   sale     "on" = on sale only
 *   sort     relevance (default when searching), newest (default), recommended, price-asc, price-desc, discount, name
 *   page     > 1
 */
class CatalogFilters
{
    const RAM = ['4', '6', '8', '12'];

    const DISPLAY = ['compact', 'standard', 'large'];

    const OS = ['android', 'ios', 'other'];

    const SORTS = ['relevance', 'newest', 'recommended', 'price-asc', 'price-desc', 'discount', 'name'];

    /** Price ranges offered as quick picks, in the format of the price parameter; both ends count. */
    const PRICE_BANDS = ['-200', '200-400', '400-700', '700-1000', '1000-'];

    /** Minimum trigram word similarity for a fuzzy match; "pixl" → "Pixel" scores ~0.5, unrelated phones ~0.2. */
    const FUZZY_THRESHOLD = 0.4;

    public $q = '';

    public $brands = [];

    public $colors = [];

    public $priceMin = null;

    public $priceMax = null;

    public $ram = [];

    public $display = [];

    public $os = [];

    public $inStock = false;

    public $onSale = false;

    public $sort = null;

    public $page = 1;

    /** Whether the request used the old parameter format (?Apple=Apple&min-price=…). */
    public $legacy = false;

    private $brandIds;   // slug => id

    private $brandNames; // slug => name

    private $colorIds;   // name_en => id

    public function __construct()
    {
        $brands = Brand::orderBy('name')->get(['id', 'name']);
        $this->brandIds = $brands->mapWithKeys(function ($brand) {
            return [Str::slug($brand->name) => $brand->id];
        })->all();
        $this->brandNames = $brands->mapWithKeys(function ($brand) {
            return [Str::slug($brand->name) => $brand->name];
        })->all();
        $this->colorIds = Color::orderBy('id')->pluck('id', 'name_en')->all();
    }

    /**
     * Read filters from the request: the clean format, the plain form submit
     * (brand[]=apple, price_min=…), and the old format, for redirects.
     *
     * @return static
     */
    public static function fromRequest(Request $request)
    {
        $filters = new static;
        $input = $request->query();

        $filters->q = self::searchText($input['q'] ?? null);
        $filters->brands = $filters->pick([...$filters->values($request->route('brand') ?? []), ...$filters->values($input['brand'] ?? [])], array_keys($filters->brandIds));
        $filters->colors = $filters->pick($filters->values($input['color'] ?? []), array_keys($filters->colorIds));
        $filters->ram = $filters->pick($filters->values($input['ram'] ?? []), self::RAM);
        $filters->display = $filters->pick($filters->values($input['display'] ?? []), self::DISPLAY);
        $filters->os = $filters->pick($filters->values($input['os'] ?? []), self::OS);
        $filters->inStock = ($input['stock'] ?? '') === 'in';
        $filters->onSale = ($input['sale'] ?? '') === 'on';
        $filters->sort = in_array($input['sort'] ?? null, self::SORTS, true) ? $input['sort'] : null;
        $filters->page = Paginator::resolveCurrentPage();

        if (isset($input['price'])) {
            [$filters->priceMin, $filters->priceMax] = self::parsePrice($input['price']);
        }
        // separate fields from the filter form without JavaScript
        foreach (['price_min' => 'priceMin', 'price_max' => 'priceMax'] as $field => $property) {
            if (isset($input[$field]) && is_numeric($input[$field])) {
                $filters->$property = (float) $input[$field];
            }
        }

        $filters->readLegacy($input);
        $filters->normalise();

        return $filters;
    }

    /**
     * Search text from a query parameter; anything that isn't text (?q[]=…) is no search, and
     * bytes that aren't UTF-8 are replaced, because Postgres refuses them.
     */
    public static function searchText($value): string
    {
        return is_string($value) ? trim(Str::limit(mb_scrub($value), 100, '')) : '';
    }

    /**
     * "100-500", "100-" or "-500" → [min, max], null for an open side.
     */
    private static function parsePrice($price)
    {
        if (! is_string($price) || ! preg_match('/^\s*(\d*(?:\.\d+)?)\s*-\s*(\d*(?:\.\d+)?)\s*$/', $price, $m)) {
            return [null, null];
        }

        return [$m[1] !== '' ? (float) $m[1] : null, $m[2] !== '' ? (float) $m[2] : null];
    }

    /**
     * Old URLs: ?search=…&min-price=…&max-price=…&Apple=Apple&green=green&sort=asc
     */
    private function readLegacy(array $input)
    {
        if (isset($input['search'])) {
            $this->q = $this->q !== '' ? $this->q : self::searchText($input['search']);
            $this->legacy = true;
        }
        foreach (['min-price' => 'priceMin', 'max-price' => 'priceMax'] as $key => $property) {
            if (array_key_exists($key, $input)) {
                $this->legacy = true;
                if (is_numeric($input[$key])) {
                    $this->$property = (float) $input[$key];
                }
            }
        }
        foreach ($this->brandNames as $slug => $name) {
            if (array_key_exists($name, $input)) {
                $this->brands[] = $slug;
                $this->legacy = true;
            }
        }
        foreach (array_keys($this->colorIds) as $color) {
            if (array_key_exists($color, $input)) {
                $this->colors[] = $color;
                $this->legacy = true;
            }
        }
        if (in_array($input['sort'] ?? null, ['asc', 'desc'], true)) {
            $this->sort = 'price-'.$input['sort'];
            $this->legacy = true;
        }
    }

    private function normalise()
    {
        $this->brands = $this->ordered(array_unique($this->brands), array_keys($this->brandIds));
        $this->colors = $this->ordered(array_unique($this->colors), array_keys($this->colorIds));
        $this->ram = $this->ordered($this->ram, self::RAM);
        $this->display = $this->ordered($this->display, self::DISPLAY);
        $this->os = $this->ordered($this->os, self::OS);

        if ($this->priceMin !== null && $this->priceMin <= 0) {
            $this->priceMin = null;
        }
        if ($this->priceMin !== null && $this->priceMax !== null && $this->priceMin > $this->priceMax) {
            [$this->priceMin, $this->priceMax] = [$this->priceMax, $this->priceMin];
        }
        if ($this->sort === $this->defaultSort()) {
            $this->sort = null;
        }
        if ($this->sort === 'relevance' && $this->q === '') {
            $this->sort = null;
        }
    }

    public function defaultSort()
    {
        return $this->q !== '' ? 'relevance' : 'newest';
    }

    public function sort()
    {
        return $this->sort ?? $this->defaultSort();
    }

    /**
     * Query parameters in canonical order, without defaults.
     *
     * @param  array  $overrides  e.g. ['brand' => null] to build a "remove this filter" link
     * @param  bool  $withPage
     * @return array
     */
    public function params(array $overrides = [], $withPage = false)
    {
        $params = [
            'q' => $this->q !== '' ? $this->q : null,
            'brand' => $this->brands ?: null,
            'color' => $this->colors ?: null,
            'price' => $this->priceMin !== null || $this->priceMax !== null
                ? $this->number($this->priceMin).'-'.$this->number($this->priceMax) : null,
            'ram' => $this->ram ?: null,
            'display' => $this->display ?: null,
            'os' => $this->os ?: null,
            'stock' => $this->inStock ? 'in' : null,
            'sale' => $this->onSale ? 'on' : null,
            'sort' => $this->sort,
            'page' => $withPage && $this->page > 1 ? $this->page : null,
        ];

        return array_filter(array_replace($params, $overrides), function ($value) {
            return $value !== null && $value !== [];
        });
    }

    /**
     * Query string with readable commas, e.g. brand=apple,google&price=100-500.
     */
    public static function queryString(array $params)
    {
        return implode('&', array_map(function ($key, $value) {
            $value = is_array($value) ? implode(',', array_map('rawurlencode', $value)) : rawurlencode((string) $value);

            return $key.'='.$value;
        }, array_keys($params), $params));
    }

    public function url(array $overrides = [], $withPage = false)
    {
        [$brand, $params] = self::splitBrand($this->params($overrides, $withPage));
        $query = self::queryString($params);

        return ($brand === null ? route('smartphones') : route('smartphones.brand', $brand)).($query !== '' ? '?'.$query : '');
    }

    /**
     * Whether the request's URL is exactly the one for these filters.
     */
    public function matchesUrl(Request $request)
    {
        [$brand, $params] = self::splitBrand($this->params([], true));

        return $request->route('brand') === $brand && (string) $request->server('QUERY_STRING') === self::queryString($params);
    }

    /**
     * A single brand goes into the path; the rest stays in the query string.
     *
     * @return array{0: ?string, 1: array}
     */
    private static function splitBrand(array $params)
    {
        if (count($params['brand'] ?? []) !== 1) {
            return [null, $params];
        }

        return [$params['brand'][0], Arr::except($params, 'brand')];
    }

    /**
     * Search engines may list the plain catalog and one page per brand; searches and other
     * filter combinations are endless near-duplicates.
     */
    public function isIndexable()
    {
        return self::splitBrand($this->params())[1] === [];
    }

    public function heading()
    {
        if ($this->q !== '') {
            return __('Results for “:query”', ['query' => $this->q]);
        }

        return count($this->brands) === 1 ? __(':brand smartphones', ['brand' => $this->brandNames[$this->brands[0]]]) : __('Smartphones');
    }

    /**
     * Link that toggles one value of a multi-value filter.
     */
    public function toggleUrl($filter, $value)
    {
        $current = $this->{$this->property($filter)};
        $next = in_array($value, $current, true) ? array_values(array_diff($current, [$value])) : array_merge($current, [$value]);

        return $this->url([$filter => $next ?: null]);
    }

    public function hasActiveFilters()
    {
        return count($this->params()) > (isset($this->params()['sort']) ? 1 : 0);
    }

    /**
     * Active filters as chips: label, URL that removes it, and the type and
     * value, so the chip can show a colour dot, brand logo or icon.
     *
     * @return array
     */
    public function chips()
    {
        $chips = [];
        if ($this->q !== '') {
            $chips[] = $this->chip('q', $this->q, '“'.$this->q.'”', $this->clearUrl('q'));
        }
        foreach ($this->brands as $slug) {
            $chips[] = $this->chip('brand', $slug, $this->brandNames[$slug], $this->toggleUrl('brand', $slug));
        }
        foreach ($this->colors as $color) {
            $chips[] = $this->chip('color', $color, Str::ucfirst(__($color)), $this->toggleUrl('color', $color));
        }
        if ($this->priceMin !== null || $this->priceMax !== null) {
            $chips[] = $this->chip('price', null, $this->priceLabel(), $this->clearUrl('price'));
        }
        foreach (['ram', 'display', 'os'] as $filter) {
            foreach ($this->$filter as $value) {
                $chips[] = $this->chip($filter, $value, $this->optionLabel($filter, $value), $this->toggleUrl($filter, $value));
            }
        }
        if ($this->inStock) {
            $chips[] = $this->chip('stock', 'in', __('In stock'), $this->clearUrl('stock'));
        }
        if ($this->onSale) {
            $chips[] = $this->chip('sale', 'on', __('On sale'), $this->clearUrl('sale'));
        }

        return $chips;
    }

    private function chip($type, $value, $label, $url)
    {
        return ['type' => $type, 'value' => $value, 'label' => $label, 'url' => $url];
    }

    /**
     * Link that removes one whole filter (all brands, the price range, …).
     *
     * @param  string  $filter  q, brand, color, price, ram, display, os or stock
     * @return string
     */
    public function clearUrl($filter)
    {
        $overrides = [$filter => null];
        if ($filter === 'q' && $this->sort === 'relevance') {
            $overrides['sort'] = null;
        }

        return $this->url($overrides);
    }

    /**
     * Labels of the values set for one filter, for the summary of a collapsed section.
     *
     * @param  string  $filter
     * @return array
     */
    public function selectedLabels($filter)
    {
        switch ($filter) {
            case 'price':
                return $this->priceMin !== null || $this->priceMax !== null ? [$this->priceLabel()] : [];
            case 'brand':
                return array_map(function ($slug) {
                    return $this->brandNames[$slug];
                }, $this->brands);
            case 'color':
                return array_map(function ($color) {
                    return Str::ucfirst(__($color));
                }, $this->colors);
            default:
                return array_map(function ($value) use ($filter) {
                    return $this->optionLabel($filter, $value);
                }, $this->{$this->property($filter)});
        }
    }

    public function optionLabel($filter, $value)
    {
        return [
            'ram' => [self::class, 'ramLabel'],
            'display' => [self::class, 'displayLabel'],
            'os' => [self::class, 'osLabel'],
        ][$filter]($value);
    }

    /**
     * A corrected search for a search without results, e.g. "samsnug galxy" → "samsung galaxy":
     * each unknown word is replaced by the closest word from the phone names, if it is close enough.
     * The names are read in full, which is fine for a catalog of this size.
     */
    public function didYouMean()
    {
        if (mb_strlen($this->q) < 3) {
            return null;
        }

        $vocabulary = Smartphone::query()->pluck('name')
            ->flatMap(fn ($name) => preg_split('/[^\pL\pN]+/u', mb_strtolower($name), -1, PREG_SPLIT_NO_EMPTY))
            ->filter(fn ($word) => mb_strlen($word) >= 3)
            ->unique();

        $words = preg_split('/\s+/u', mb_strtolower($this->q), -1, PREG_SPLIT_NO_EMPTY);
        $corrected = array_map(function ($word) use ($vocabulary) {
            if (mb_strlen($word) < 3 || $vocabulary->contains($word)) {
                return $word;
            }
            $closest = $vocabulary->sortBy(fn ($candidate) => levenshtein($word, $candidate))->first();

            // An empty catalog has no closest word.
            if ($closest === null) {
                return $word;
            }

            return levenshtein($word, $closest) <= max(1, intdiv(mb_strlen($word), 3)) ? $closest : $word;
        }, $words);

        return $corrected !== $words ? implode(' ', $corrected) : null;
    }

    public function pageTitle()
    {
        return ($this->q !== '' ? __('Search: :query', ['query' => $this->q]) : $this->heading()).' | SmartTech';
    }

    /**
     * Logo of a brand by slug, or null when there's no logo file.
     */
    public static function brandLogoUrl($slug)
    {
        $file = 'images/brands/'.$slug.'.svg';

        return file_exists(public_path($file)) ? asset($file) : null;
    }

    /**
     * Apply the search and filters to a query.
     *
     * @param  string|null  $except  filter to leave out, used for the per-option counts
     * @return Builder
     */
    public function apply(Builder $query, $except = null)
    {
        if ($this->q !== '') {
            $this->applySearch($query);
        }
        if ($this->brands && $except !== 'brand') {
            $query->whereIn('smartphones.brand_id', array_map(function ($slug) {
                return $this->brandIds[$slug];
            }, $this->brands));
        }
        if ($this->colors && $except !== 'color') {
            $query->whereIn('smartphones.color_id', array_map(function ($color) {
                return $this->colorIds[$color];
            }, $this->colors));
        }
        if ($except !== 'price') {
            if ($this->priceMin !== null) {
                $query->whereRaw(Smartphone::currentPriceSql().' >= ?', [$this->priceMin]);
            }
            if ($this->priceMax !== null) {
                $query->whereRaw(Smartphone::currentPriceSql().' <= ?', [$this->priceMax]);
            }
        }
        foreach (['ram' => 'ramBucketSql', 'display' => 'displayBucketSql', 'os' => 'osBucketSql'] as $filter => $bucketSql) {
            if ($this->$filter && $except !== $filter) {
                $placeholders = implode(',', array_fill(0, count($this->$filter), '?'));
                $query->whereRaw('('.self::$bucketSql().") in ($placeholders)", $this->$filter);
            }
        }
        if ($this->onSale && $except !== 'sale') {
            $query->whereRaw(Smartphone::onSaleSql());
        }
        if ($this->inStock && $except !== 'stock') {
            $query->where('smartphones.quantity', '>', 0);
        }

        return $query;
    }

    private function applySearch(Builder $query)
    {
        $like = '%'.addcslashes(mb_strtolower($this->q), '%_\\').'%';

        $query->where(function ($where) use ($like) {
            if (mb_strlen($this->q) >= 3) {
                $where->whereRaw(self::similaritySql().' >= ?', [$this->q, self::FUZZY_THRESHOLD]);
            }
            $where->orWhereRaw('lower(unaccent(smartphones.name)) like unaccent(?)', [$like])
                ->orWhereRaw("lower(unaccent(concat_ws(' ', smartphones.operating_system, smartphones.description,
                    smartphones.description_translations->>'de', smartphones.description_translations->>'sk'))) like unaccent(?)", [$like]);
        });
    }

    /**
     * Word similarity between the search text and "Brand Model".
     */
    private static function similaritySql()
    {
        return "word_similarity(lower(unaccent(?)), lower(unaccent(concat_ws(' ',
            (select brands.name from brands where brands.id = smartphones.brand_id), smartphones.name))))";
    }

    public function applySort(Builder $query)
    {
        switch ($this->sort()) {
            case 'relevance':
                $like = '%'.addcslashes(mb_strtolower($this->q), '%_\\').'%';
                // names containing the text first, then by similarity
                $query->orderByRaw('(lower(unaccent(smartphones.name)) like unaccent(?)) desc', [$like])
                    ->orderByRaw(self::similaritySql().' desc', [$this->q]);
                break;
            case 'recommended':
                // in stock first, then by recent sales and by reviews
                $query->withUnitsSold()
                    ->orderByRaw('(smartphones.quantity > 0) desc')
                    ->orderByRaw('units_sold desc nulls last')
                    ->orderByRaw('(select avg(reviews.rating) from reviews where reviews.smartphone_id = smartphones.id) desc nulls last');
                break;
            case 'price-asc':
                $query->orderByRaw(Smartphone::currentPriceSql());
                break;
            case 'price-desc':
                $query->orderByRaw(Smartphone::currentPriceSql().' desc');
                break;
            case 'discount':
                // biggest saving in percent first; phones without a sale last
                $query->orderByRaw('case when '.Smartphone::onSaleSql().' then smartphones.sale_price / smartphones.price else 1 end');
                break;
            case 'name':
                $query->orderBy('smartphones.name');
                break;
        }

        return $query->orderByDesc('smartphones.id');
    }

    /**
     * Number of matching phones per option of each filter, with all other filters applied.
     *
     * @return array
     */
    public function facets()
    {
        $count = function ($except, $groupSql) {
            return $this->apply(Smartphone::query(), $except)
                ->selectRaw("$groupSql as bucket, count(*) as total")
                ->groupBy(DB::raw($groupSql))
                ->pluck('total', 'bucket')
                ->all();
        };

        $brands = $count('brand', 'smartphones.brand_id');
        $colors = $count('color', 'smartphones.color_id');

        return [
            'brand' => array_map(function ($id) use ($brands) {
                return $brands[$id] ?? 0;
            }, $this->brandIds),
            'color' => array_map(function ($id) use ($colors) {
                return $colors[$id] ?? 0;
            }, $this->colorIds),
            'ram' => $count('ram', self::ramBucketSql()),
            'display' => $count('display', self::displayBucketSql()),
            'os' => $count('os', self::osBucketSql()),
            'stock' => $this->apply(Smartphone::query(), 'stock')->where('smartphones.quantity', '>', 0)->count(),
            'sale' => $this->apply(Smartphone::query(), 'sale')->whereRaw(Smartphone::onSaleSql())->count(),
        ];
    }

    /**
     * Lowest and highest price in the catalog, for the price slider.
     */
    public static function priceBounds()
    {
        // rounded to tens, so the slider's 10 € steps land on round prices
        $price = Smartphone::currentPriceSql();
        $row = Smartphone::selectRaw("floor(min($price) / 10) * 10 as min, ceil(max($price) / 10) * 10 as max")->first();

        return [(int) ($row->min ?? 0), (int) ($row->max ?? 0)];
    }

    /**
     * The quick price picks: label, number of phones, whether it is the current range, and the URL
     * that sets it (or clears it when it is the current one).
     *
     * @return array
     */
    public function priceBands()
    {
        $price = Smartphone::currentPriceSql();
        $current = $this->params()['price'] ?? null;

        return array_map(function ($band) use ($price, $current) {
            [$min, $max] = self::parsePrice($band);
            $query = $this->apply(Smartphone::query(), 'price');

            return [
                'value' => $band,
                'label' => self::rangeLabel($min, $max, 0),
                'count' => $query->when($min !== null, fn ($query) => $query->whereRaw("$price >= ?", [$min]))
                    ->when($max !== null, fn ($query) => $query->whereRaw("$price <= ?", [$max]))->count(),
                'selected' => $band === $current,
                'url' => $this->url(['price' => $band === $current ? null : $band]),
            ];
        }, self::PRICE_BANDS);
    }

    public function brandOptions()
    {
        return $this->brandNames;
    }

    public function colorOptions()
    {
        return array_keys($this->colorIds);
    }

    private static function ramBucketSql()
    {
        return "case when smartphones.ram >= 12288 then '12' when smartphones.ram >= 8192 then '8'
            when smartphones.ram >= 6144 then '6' else '4' end";
    }

    private static function displayBucketSql()
    {
        return "case when smartphones.display_size < 6.2 then 'compact' when smartphones.display_size <= 6.6 then 'standard'
            else 'large' end";
    }

    private static function osBucketSql()
    {
        return "case lower(smartphones.operating_system) when 'android' then 'android' when 'ios' then 'ios' else 'other' end";
    }

    public static function ramLabel($ram)
    {
        return ['4' => '≤ 4 GB', '6' => '6 GB', '8' => '8 GB', '12' => '12 GB+'][$ram] ?? $ram;
    }

    public static function displayLabel($display)
    {
        return [
            'compact' => __('Compact (under 6.2")'),
            'standard' => __('Standard (6.2–6.6")'),
            'large' => __('Large (over 6.6")'),
        ][$display] ?? $display;
    }

    public static function osLabel($os)
    {
        return ['android' => 'Android', 'ios' => 'iOS', 'other' => __('Other')][$os] ?? $os;
    }

    public static function sortLabel($sort)
    {
        return [
            'relevance' => __('Best match'),
            'newest' => __('Newest'),
            'recommended' => __('Recommended'),
            'price-asc' => __('Price: low to high'),
            'price-desc' => __('Price: high to low'),
            'discount' => __('Biggest discount'),
            'name' => __('Name: A–Z'),
        ][$sort] ?? $sort;
    }

    public function priceLabel()
    {
        return self::rangeLabel($this->priceMin, $this->priceMax);
    }

    private static function rangeLabel($min, $max, int $decimals = 2)
    {
        if ($min !== null && $max !== null) {
            return formattedPrice($min, $decimals).' – '.formattedPrice($max, $decimals);
        }

        return $min !== null
            ? __('from :price', ['price' => formattedPrice($min, $decimals)])
            : __('up to :price', ['price' => formattedPrice($max, $decimals)]);
    }

    /**
     * Comma-separated string or array → list of strings.
     */
    private function values($value)
    {
        $values = is_array($value) ? $value : explode(',', (string) $value);

        return array_values(array_filter(array_map(function ($item) {
            return mb_strtolower(trim($item));
        }, array_filter($values, 'is_string')), 'strlen'));
    }

    private function pick(array $values, array $allowed)
    {
        return array_values(array_intersect($values, $allowed));
    }

    private function ordered(array $values, array $order)
    {
        return array_values(array_intersect($order, $values));
    }

    private function property($filter)
    {
        return ['brand' => 'brands', 'color' => 'colors'][$filter] ?? $filter;
    }

    private function number($value)
    {
        return $value === null ? '' : rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
