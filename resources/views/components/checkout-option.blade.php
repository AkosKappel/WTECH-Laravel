{{-- One radio option of a checkout step; the slot is shown to the right of the name (a price or logos) --}}
@props(['name', 'value', 'checked' => false, 'description' => null])
<label class="relative flex items-center p-4 cursor-pointer hover:bg-gray-100 transition-colors">
    <input type="radio" name="{{ $name }}" value="{{ $value }}" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300" @checked($checked)/>
    <div class="ml-4 grow">
        <div class="flex items-center justify-between">
            <p class="text-sm font-medium text-gray-900">{{ __($value) }}</p>
            {{ $slot }}
        </div>
        @if ($description)
            <p class="text-sm text-gray-500 mt-1">{{ __($description) }}</p>
        @endif
    </div>
</label>
