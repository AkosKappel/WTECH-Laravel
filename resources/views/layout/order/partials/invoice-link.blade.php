{{-- Opens the printable invoice; a cancelled order has none --}}
@if ($order->status !== \App\Models\Order::CANCELLED)
    <a href="{{ route('orders.invoice', $order) }}" target="_blank" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50"><x-icon name="printer"/>{{ __('Invoice') }}</a>
@endif
