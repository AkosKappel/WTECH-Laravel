<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layout.partials.head', ['title' => __('Order') . ' ' . $order->number . ' | SmartTech', 'robots' => 'noindex'])
</head>

<body class="font-sans bg-gray-50 flex flex-col min-h-screen">
    @include('layout.partials.header')

    <main class="grow max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="max-w-3xl mx-auto space-y-8">
            <div>
                @if (auth()->id() === $order->user_id)
                    <a href="{{ route('orders') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← {{ __('My orders') }}</a>
                @else
                    <a href="{{ route('admin.orders') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">← {{ __('Orders') }}</a>
                @endif
                <h1 class="mt-2 text-3xl font-bold text-gray-900 flex flex-wrap items-center gap-3">{{ __('Order') }} {{ $order->number }} @include('layout.order.partials.status')</h1>
                <p class="mt-1 text-gray-600">{{ $order->created_at->timezone(config('demo.reset.timezone'))->format('j. n. Y, H:i') }}</p>
            </div>

            @error('status')<p class="rounded-lg bg-red-50 p-4 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror

            @can('isAdmin')
                @if ($order->nextStatuses())
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="bg-white shadow-xs rounded-lg p-6 flex flex-wrap items-end gap-3">
                        @csrf
                        @method('PATCH')
                        <label class="grow">
                            <span class="block text-sm font-medium text-gray-700 mb-1">{{ __('New status') }}</span>
                            <select name="status" class="w-full py-2 pl-3 pr-8 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500">
                                @foreach ($order->nextStatuses() as $status)
                                    <option value="{{ $status }}">{{ \App\Models\Order::statusLabel($status) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-indigo-600 text-sm font-medium text-white hover:bg-indigo-700"><x-icon name="check"/>{{ __('Update status') }}</button>
                        <p class="w-full text-sm text-gray-500">{{ __('The customer is notified. A status can\'t be taken back, and cancelling returns the phones to stock.') }}</p>
                    </form>
                @endif
            @endcan

            @include('layout.order.partials.summary')

            <div class="flex flex-wrap gap-3">
                @include('layout.order.partials.invoice-link')
                @if (auth()->id() === $order->user_id && $order->isCancellableByCustomer())
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" onsubmit="return window.confirm(this.dataset.confirm)"
                          data-confirm="{{ __('Cancel order :number? This can\'t be undone.', ['number' => $order->number]) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-red-200 bg-white text-sm font-medium text-red-700 hover:bg-red-50"><x-icon name="x"/>{{ __('Cancel order') }}</button>
                    </form>
                @endif
            </div>
        </div>
    </main>

    @include('layout.partials.footer')
</body>
</html>
