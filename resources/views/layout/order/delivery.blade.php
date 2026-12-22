<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layout.partials.head', ['title' => __('Delivery Method') ])
</head>

<body class="font-sans bg-gray-50">
    @include('layout.partials.header')

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="max-w-5xl mx-auto mb-16">
            @include('layout.order.partials.steps', ['current' => 2])

            {{-- Delivery Options Form --}}
            <form action="{{ route('delivery.store') }}" method="POST" class="bg-white shadow-xs rounded-lg overflow-hidden">
                @csrf
                <div class="bg-white rounded-lg shadow-sm divide-y divide-gray-200">
                    @foreach (\App\Models\Order::DELIVERY_METHODS as $method => $description)
                        <x-checkout-option name="transport" :value="$method" :description="$description" :checked="session('delivery') === $method">
                            <span class="text-sm font-semibold text-gray-900">{{ formattedPrice(0) }}</span>
                        </x-checkout-option>
                    @endforeach
                </div>

                @include('layout.order.partials.errors')

                @include('layout.order.partials.buttons', [
                    'back' => route('address'), 'backLabel' => __('Back to Address'), 'nextLabel' => __('Continue to Payment'),
                ])
            </form>
        </div>
    </main>

    @include('layout.partials.footer')
</body>
</html>
