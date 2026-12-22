<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @php
        // link previews can't show SVG illustrations, so those phones get the default image
        $photo = $smartphone->images->first(fn ($image) => !$image->isIllustration());
    @endphp
    @include('layout.partials.head', [
        'title' => $smartphone->name . ' | SmartTech',
        'description' => \Illuminate\Support\Str::limit(formattedPrice($smartphone->current_price) . ' · ' . $smartphone->localized_description, 160),
        'image' => $photo?->url,
    ])
    <link href="{{ asset('css/quantity-selector.css') }}" rel="stylesheet" type="text/css">
    {{-- structured data for search results: price, availability and the breadcrumb trail --}}
    @php
        $structuredData = [
            array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $smartphone->name,
                'sku' => (string) $smartphone->id,
                'description' => $smartphone->localized_description,
                'image' => $smartphone->images->map->url->all(),
                'brand' => $smartphone->brand ? ['@type' => 'Brand', 'name' => $smartphone->brand->name] : null,
            'aggregateRating' => $smartphone->reviews->isEmpty() ? null : [
                '@type' => 'AggregateRating',
                'ratingValue' => round($smartphone->reviews->avg('rating'), 1),
                'reviewCount' => $smartphone->reviews->count(),
            ],
                'offers' => [
                    '@type' => 'Offer',
                    'url' => route('details', $smartphone),
                    'price' => number_format($smartphone->current_price, 2, '.', ''),
                    'priceCurrency' => 'EUR',
                    'availability' => 'https://schema.org/' . ($smartphone->quantity > 0 ? 'InStock' : 'OutOfStock'),
                ],
            ]),
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'SmartTech', 'item' => route('home')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => __('Smartphones'), 'item' => route('smartphones')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $smartphone->name],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">@json($structuredData)</script>
</head>

<body class="bg-gray-50">
    @include('layout.partials.header')

    <main class="min-h-screen py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Product Overview Section --}}
            <div class="grid lg:grid-cols-2 gap-12 mb-16">
                {{-- Image Gallery --}}
                <section class="space-y-4">
                    {{-- object-contain, so tall illustrations aren't cropped; those also get the backdrop the product cards use --}}
                    <div class="relative aspect-square rounded-2xl overflow-hidden shadow-lg border border-gray-200 {{ $smartphone->images->first()?->isIllustration() ? 'bg-linear-to-b from-gray-50 to-gray-200 p-8' : 'bg-white' }}">
                        @if($smartphone->images->first())
                            <img 
                                id="mainImage" 
                                src="{{ $smartphone->images->first()->url }}"
                                alt="{{ $smartphone->images->first()->name }}"
                                class="w-full h-full object-contain"
                            />
                        @else
                            <img 
                                src="{{ asset('images/no_img_available.jpg') }}"
                                alt="{{ __('No image available') }}"
                                class="w-full h-full object-cover"
                            />
                        @endif
                    </div>

                    @if($smartphone->images->count() > 1)
                        <div class="flex justify-center space-x-4">
                            <button 
                                id="prev-img-btn"
                                class="p-3 rounded-full bg-indigo-600 text-white hover:bg-indigo-700 transition-colors shadow-lg"
                                aria-label="{{ __('Previous image') }}"
                            >
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>
                            <button 
                                id="next-img-btn"
                                class="p-3 rounded-full bg-indigo-600 text-white hover:bg-indigo-700 transition-colors shadow-lg"
                                aria-label="{{ __('Next image') }}"
                            >
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>

                        <div class="hidden">
                            @foreach($smartphone->images as $image)
                                <img src="{{ $image->url }}" alt="{{ $image->name }}" class="productImage">
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Product Details --}}
                <section class="space-y-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900 mb-2">{{ $smartphone->name }}</h1>
                        @if ($smartphone->reviews->isNotEmpty())
                            <a href="#reviews" class="inline-flex items-center gap-2 mb-2 text-sm text-gray-600 hover:text-indigo-600">
                                @include('layout.partials.stars', ['rating' => $smartphone->reviews->avg('rating')])
                                {{ trans_choice(':count review|:count reviews', $smartphone->reviews->count(), ['count' => $smartphone->reviews->count()]) }}
                            </a>
                        @endif
                        <p id="product-price" data-price="{{ $smartphone->current_price }}" class="flex flex-wrap items-center gap-3">
                            @include('layout.partials.price', ['class' => 'text-2xl'])
                            @if ($smartphone->isOnSale())
                                <span class="px-2 py-0.5 rounded-full bg-red-600 text-sm font-bold text-white">−{{ $smartphone->discount_percent }} %</span>
                                @if ($smartphone->sale_ends_at)
                                    <span class="text-sm text-gray-500">{{ __('until :date', ['date' => $smartphone->sale_ends_at->timezone(config('demo.reset.timezone'))->format('j. n. Y')]) }}</span>
                                @endif
                            @endif
                        </p>
                    </div>

                    <form action="{{ route('cart.store') }}" method="POST" class="space-y-8">
                        @csrf
                        {{-- Hidden Fields --}}
                        {{-- only the ID is sent; name, price and stock are read from the database --}}
                        <input type="hidden" name="id" value="{{ $smartphone->id }}">

                        @if($smartphone->quantity > 0)
                            <div class="grid sm:grid-cols-2 gap-6">
                                {{-- Quantity Selector --}}
                                <div class="space-y-2">
                                    <label for="product-quantity" class="block text-sm font-medium text-gray-700">
                                        {{ __('Quantity') }}
                                    </label>
                                    <div class="flex rounded-lg shadow-xs w-40">
                                        <button 
                                            type="button" 
                                            data-action="decrement"
                                            aria-label="{{ __('Decrease quantity') }}"
                                            class="px-4 py-2 bg-gray-100 text-gray-600 hover:bg-gray-200 rounded-l-lg transition-colors"
                                        >−</button>
                                        <input 
                                            type="number"
                                            id="product-quantity"
                                            name="quantity"
                                            value="1"
                                            min="1"
                                            max="{{ $smartphone->quantity }}"
                                            class="w-20 text-center border-y border-gray-200 focus:ring-indigo-500 focus:border-indigo-500"
                                        />
                                        <button 
                                            type="button"
                                            data-action="increment"
                                            aria-label="{{ __('Increase quantity') }}"
                                            class="px-4 py-2 bg-gray-100 text-gray-600 hover:bg-gray-200 rounded-r-lg transition-colors"
                                        >+</button>
                                    </div>
                                </div>

                                {{-- Total Price --}}
                                <div class="space-y-2">
                                    <p class="block text-sm font-medium text-gray-700">
                                        {{ __('Total') }}
                                    </p>
                                    <div class="rounded-lg bg-gray-100 p-3">
                                        <span id="total-price" aria-live="polite" class="text-lg font-semibold text-gray-900">
                                            {{ formattedPrice($smartphone->current_price) }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            {{-- Add to Cart Button --}}
                            <button 
                                type="submit"
                                class="w-full flex items-center justify-center px-8 py-4 bg-indigo-600 text-white text-lg font-medium rounded-lg hover:bg-indigo-700 focus:outline-hidden focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors"
                            >
                                <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                {{ __('Add to Cart') }}
                            </button>
                        @else
                            {{-- Out of Stock Alert --}}
                            <div class="rounded-lg bg-red-50 p-4 border border-red-200">
                                <div class="flex">
                                    <svg class="h-5 w-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-red-800">{{ __('Out of Stock') }}</h3>
                                        <p class="mt-2 text-sm text-red-700">{{ __('This product is currently unavailable.') }}</p>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </form>

                    {{-- Wishlist and comparison --}}
                    @php $comparing = in_array($smartphone->id, session(\App\Http\Controllers\CompareController::SESSION_KEY, []), true); @endphp
                    <div class="flex flex-wrap gap-3">
                        @auth
                            @php $wished = auth()->user()->wishlist()->whereKey($smartphone->id)->exists(); @endphp
                            <form method="POST" action="{{ route('wishlist.toggle', $smartphone) }}">
                                @csrf
                                <button type="submit" aria-pressed="{{ $wished ? 'true' : 'false' }}"
                                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border text-sm font-medium transition-colors {{ $wished ? 'border-pink-200 bg-pink-50 text-pink-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                                    <x-icon name="heart" class="w-5 h-5 {{ $wished ? 'fill-current' : '' }}"/>{{ $wished ? __('On your wishlist') : __('Add to wishlist') }}
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                                <x-icon name="heart"/>{{ __('Add to wishlist') }}
                            </a>
                        @endauth
                        <form method="POST" action="{{ route('compare.toggle', $smartphone) }}">
                            @csrf
                            <button type="submit" aria-pressed="{{ $comparing ? 'true' : 'false' }}"
                                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border text-sm font-medium transition-colors {{ $comparing ? 'border-indigo-200 bg-indigo-50 text-indigo-700' : 'border-gray-300 bg-white text-gray-700 hover:bg-gray-50' }}">
                                <x-icon name="scale"/>{{ $comparing ? __('In comparison') : __('Compare') }}
                            </button>
                        </form>
                    </div>
                    @error('compare')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                </section>
            </div>

            {{-- Specifications and Description --}}
            <div class="grid lg:grid-cols-2 gap-12">
                {{-- Specifications --}}
                <section class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200">
                    <div class="px-6 py-5 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-900">{{ __('Specifications') }}</h2>
                    </div>
                    <dl class="divide-y divide-gray-200">
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('Brand') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{$smartphone->brand ? $smartphone->brand->name : __('Unknown manufacturer')}}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('Color') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{ $smartphone->color ? __($smartphone->color->name_en) : '' }}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('RAM Memory') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{ $smartphone->ram ? formattedRam($smartphone->ram) : '' }}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('Operating System') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{$smartphone->operating_system}}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('OS Version') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{$smartphone->os_version}}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('Display Size') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{ $smartphone->display_size ? localizedNumber($smartphone->display_size) . ' "' : '' }}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('Display Resolution') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{$smartphone->resolution}}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('Height') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{ $smartphone->height ? localizedNumber($smartphone->height) . ' mm' : '' }}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('Width') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{ $smartphone->width ? localizedNumber($smartphone->width) . ' mm' : '' }}</dd>
                        </div>
                        <div class="px-6 py-4 grid grid-cols-3 gap-4">
                            <dt class="text-sm font-medium text-gray-500">{{ __('Depth') }}</dt>
                            <dd class="text-sm text-gray-900 col-span-2">{{ $smartphone->thickness ? localizedNumber($smartphone->thickness) . ' mm' : '' }}</dd>
                        </div>
                    </dl>
                </section>

                {{-- Description --}}
                <section class="bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200">
                    <div class="px-6 py-5 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-900">{{ __('Product Description') }}</h2>
                    </div>
                    <div class="p-6">
                        <p class="text-gray-700 leading-relaxed">{{ $smartphone->localized_description }}</p>
                    </div>
                </section>
            </div>

            @if ($similar->isNotEmpty())
                <section class="mt-12" aria-labelledby="similar-phones">
                    <h2 id="similar-phones" class="text-xl font-semibold text-gray-900 mb-4">{{ __('Similar phones') }}</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                        @foreach ($similar as $phone)
                            @include('layout.partials.product-card', ['smartphone' => $phone, 'level' => 3])
                        @endforeach
                    </div>
                </section>
            @endif

            @include('layout.products.partials.reviews')
        </div>
    </main>

    @include('layout.partials.footer')
    <script src="{{ asset('js/details.js') }}?v={{ filemtime(public_path('js/details.js')) }}"></script>
</body>
</html>
