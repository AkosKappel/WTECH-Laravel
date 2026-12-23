{{-- Checkout heading with the numbered steps: $current (1 to 3); small screens show only the current step --}}
@php $steps = [1 => __('Address'), 2 => __('Shipping'), 3 => __('Payment')]; @endphp
<div class="mb-12">
    <h1 class="text-3xl font-bold text-gray-900 mb-8">{{ __('Your Order') }}</h1>
    <div class="flex items-center justify-start space-x-4 sm:hidden">
        <span class="h-8 w-8 rounded-full bg-indigo-600 text-white flex items-center justify-center font-semibold">{{ $current }}</span>
        <span class="ml-2 font-semibold text-indigo-600">{{ $steps[$current] }}</span>
    </div>
    <div class="flex items-center justify-start space-x-4 hidden sm:flex">
        @foreach ($steps as $number => $label)
            <div class="flex items-center" @if ($number === $current) aria-current="step" @endif>
                <span class="h-8 w-8 rounded-full {{ $number === $current ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-600' }} flex items-center justify-center font-semibold">{{ $number }}</span>
                <span class="ml-2 {{ $number === $current ? 'font-semibold text-indigo-600' : 'text-gray-600' }}">{{ $label }}</span>
            </div>
            @unless ($loop->last)
                <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                </svg>
            @endunless
        @endforeach
    </div>
</div>
