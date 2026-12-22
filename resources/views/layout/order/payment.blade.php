<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layout.partials.head', ['title' => __('Payment Method') ])
</head>

<body class="font-sans bg-gray-50">
    @include('layout.partials.header')

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="max-w-5xl mx-auto mb-16">
            @include('layout.order.partials.steps', ['current' => 3])

            {{-- Payment Options Form --}}
            <form action="{{ route('payment.store') }}" method="POST" class="bg-white shadow-xs rounded-lg overflow-hidden">
                @csrf
                <div class="bg-white rounded-lg shadow-sm divide-y divide-gray-200">
                    @foreach (\App\Models\Order::PAYMENT_METHODS as $method => $description)
                        <x-checkout-option name="payment" :value="$method" :description="$description" :checked="session('payment') === $method">
                            @includeIf('layout.order.logos.' . Str::slug($method))
                        </x-checkout-option>
                    @endforeach
                </div>

                @include('layout.order.partials.errors')

                {{-- Create Account --}}
                @if(Session::get('showCreateAccount'))
                    <label class="flex items-center px-8 py-4 border-t border-gray-200 cursor-pointer">
                        <input type="checkbox" name="create_account" value="1" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded-sm"/>
                        <span class="ml-3 text-sm text-gray-700">{{ __('Create an account with these details after placing the order') }}</span>
                    </label>
                @endif

                @include('layout.order.partials.buttons', [
                    'back' => route('delivery'), 'backLabel' => __('Back to Shipping'), 'nextLabel' => __('Confirm order'),
                ])
            </form>
        </div>
    </main>

    @include('layout.partials.footer')
</body>
</html>
