{{-- Printable invoice. Has its own small head without the theme script, so it prints dark on white in dark mode too. --}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="robots" content="noindex"/>
    <title>{{ __('Invoice') }} {{ $order->number }} | SmartTech</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48"/>
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet"/>
</head>

<body class="font-sans bg-gray-50 print:bg-white text-gray-900">
    <main class="max-w-3xl mx-auto my-8 print:my-0 p-6 sm:p-10 print:p-0 bg-white shadow-xs print:shadow-none rounded-lg">
        <div class="mb-8 flex justify-end print:hidden">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-indigo-600 text-sm font-medium text-white hover:bg-indigo-700"><x-icon name="printer"/>{{ __('Print or save as PDF') }}</button>
        </div>

        <header class="flex flex-wrap items-start justify-between gap-6">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="" class="h-10 w-10 object-contain"/>
                <span class="text-xl font-bold">SmartTech</span>
            </div>
            <div class="sm:text-right">
                <h1 class="text-2xl font-bold">{{ __('Invoice') }} {{ $order->number }}</h1>
                <p class="mt-1 text-sm text-gray-600">{{ __('Date') }}: {{ $order->created_at->timezone(config('demo.reset.timezone'))->format('j. n. Y') }}</p>
            </div>
        </header>

        <p class="mt-6 rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-900">{{ __('Sample invoice from a demo shop. Nothing was sold or charged, and it is not a tax document.') }}</p>

        <div class="mt-8 grid grid-cols-2 gap-6 text-sm">
            <section>
                <h2 class="font-semibold text-gray-500">{{ __('Customer') }}</h2>
                <address class="mt-2 not-italic leading-relaxed">
                    {{ $order->contact->first_name }} {{ $order->contact->last_name }}<br>
                    {{ $order->contact->street }} {{ $order->contact->descriptive_number }}<br>
                    {{ $order->contact->city }}, {{ $order->contact->country }}<br>
                    {{ $order->contact->email }}
                </address>
            </section>
            <section>
                <h2 class="font-semibold text-gray-500">{{ __('Delivery') }}</h2>
                <p class="mt-2">{{ __($order->delivery_method) }}</p>
                <h2 class="mt-4 font-semibold text-gray-500">{{ __('Payment') }}</h2>
                <p class="mt-2">{{ __($order->payment_method) }}</p>
            </section>
        </div>

        <table class="mt-8 w-full text-sm">
            <thead class="border-b border-gray-300 text-left text-gray-500">
                <tr>
                    <th scope="col" class="py-2 pr-2 sm:pr-4 font-medium">{{ __('Product') }}</th>
                    <th scope="col" class="py-2 px-2 sm:px-4 font-medium text-right">{{ __('Quantity') }}</th>
                    <th scope="col" class="py-2 px-2 sm:px-4 font-medium text-right">{{ __('Unit price') }}</th>
                    <th scope="col" class="py-2 pl-2 sm:pl-4 font-medium text-right">{{ __('Total') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                @foreach ($order->smartphones as $smartphone)
                    @php $unitPrice = $smartphone->pivot->price ?? $smartphone->price; @endphp
                    <tr class="break-inside-avoid">
                        <td class="py-3 pr-2 sm:pr-4">{{ $smartphone->name }}</td>
                        <td class="py-3 px-2 sm:px-4 text-right">{{ $smartphone->pivot->count }}</td>
                        <td class="py-3 px-2 sm:px-4 text-right whitespace-nowrap">{{ formattedPrice($unitPrice) }}</td>
                        <td class="py-3 pl-2 sm:pl-4 text-right whitespace-nowrap">{{ formattedPrice($unitPrice * $smartphone->pivot->count) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <dl class="mt-4 ml-auto max-w-xs space-y-1 border-t border-gray-300 pt-4 text-sm break-inside-avoid">
            @if ($order->discount > 0)
                <div class="flex justify-between gap-4"><dt>{{ __('Subtotal') }}</dt><dd>{{ formattedPrice($order->subtotal) }}</dd></div>
                <div class="flex justify-between gap-4"><dt>{{ __('Discount') }} ({{ $order->discount_code }})</dt><dd>−{{ formattedPrice($order->discount) }}</dd></div>
            @endif
            <div class="flex justify-between gap-4"><dt>{{ __('Shipping') }}</dt><dd>{{ __('Free') }}</dd></div>
            <div class="flex justify-between gap-4 text-lg font-bold"><dt>{{ __('Total') }}</dt><dd>{{ formattedPrice($order->total_price) }}</dd></div>
        </dl>
    </main>
</body>
</html>
