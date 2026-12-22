<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Smartphone;
use App\Notifications\OrderStatusChanged;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * All orders for admins, with a few shop figures on top.
     */
    public function index()
    {
        $stats = [
            'orders' => Order::count(),
            'revenue' => (float) Order::notCancelled()->sum('total_price'),
            'customers' => Order::distinct('user_id')->count('user_id'),
        ];
        $topProducts = Smartphone::query()
            ->withSum(['orders as units_sold' => fn ($orders) => $orders->notCancelled()], 'order_smartphone.count')
            ->whereHas('orders', fn ($orders) => $orders->notCancelled())
            ->orderByDesc('units_sold')
            ->take(5)
            ->get();
        $lowStock = Smartphone::query()->where('quantity', '<=', 3)->orderBy('quantity')->orderBy('name')->take(5)->get();

        return view('layout.admin.orders', [
            'orders' => Order::with('user')->withCount('smartphones')->latest()->paginate(15),
            'stats' => $stats,
            'topProducts' => $topProducts,
            'lowStock' => $lowStock,
        ]);
    }

    /**
     * Change an order's status and tell the customer.
     */
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);
        if (! $order->changeStatus($request->status)) {
            return back()->withErrors(['status' => __('Order :number can\'t change from ":from" to ":to".', [
                'number' => $order->number,
                'from' => Order::statusLabel($order->status),
                'to' => Order::statusLabel($request->status),
            ])]);
        }
        $order->user->notify(new OrderStatusChanged($order));

        return back()->with('success_message', __('Order :number is now ":status".', ['number' => $order->number, 'status' => Order::statusLabel($order->status)]));
    }
}
