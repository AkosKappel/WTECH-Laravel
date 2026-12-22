<?php

namespace App\Http\Controllers;

use App\Exceptions\OutOfStockException;
use App\Exceptions\TotalChangedException;
use App\Facades\Cart;
use App\Models\Order;
use App\Support\Address;
use App\Support\PlaceOrder;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View
     */
    public function addressIndex()
    {
        return view('layout/order/address');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View|Response
     */
    public function deliveryIndex()
    {
        return view('layout/order/delivery');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View|Response
     */
    public function paymentIndex()
    {
        return view('layout/order/payment');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Application|RedirectResponse|Redirector
     */
    public function addressStore(Request $request)
    {
        if (Auth::check()) {
            $emailValidation = ['required', 'email', 'max:255', Rule::unique('users')->whereNotNull('password')->ignore(Auth::id())];
        } else {
            // a guest may reuse the e-mail of an earlier guest order, but not of a registered account
            $emailValidation = ['required', 'email', 'max:255', Rule::unique('users')->whereNotNull('password')];
        }
        $request->session()->put('showCreateAccount', ! Auth::check());

        $request->validate(Address::rules(true) + ['email' => $emailValidation], Address::messages() + [
            'email.unique' => Auth::check()
                ? __('This e-mail is already used by another account.')
                : __('An account with this e-mail already exists. Please log in to order with it.'),
        ]);

        $details = $request->all([...Address::FIELDS, 'email']);
        if (Auth::check()) {
            $request->user()->update($details);
        } else {
            $request->session()->put($details);
        }

        return redirect()->route('delivery');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Application|RedirectResponse|Response|Redirector
     */
    public function deliveryStore(Request $request)
    {
        $request->validate(['transport' => ['required', Rule::in(array_keys(Order::DELIVERY_METHODS))]]);
        $request->session()->put('delivery', $request->transport);

        return redirect()->route('payment');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Application|RedirectResponse|Response|Redirector
     */
    public function paymentStore(Request $request, PlaceOrder $placeOrder)
    {
        $request->validate(['payment' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))]]);

        // the earlier checkout steps must be completed first
        if (Cart::count() == 0) {
            // the form was sent twice: the browser shows the answer to the second one
            if ($request->session()->has('lastOrderId')) {
                return redirect()->route('order.complete');
            }

            return redirect()->route('cart')->withErrors(['cart' => __('Your cart is empty.')]);
        }
        if (! Auth::check() && ! $request->session()->has('email')) {
            return redirect()->route('address');
        }
        if (! $request->session()->has('delivery')) {
            return redirect()->route('delivery');
        }

        try {
            $order = $placeOrder(
                $request->user(),
                $request->session()->only([...Address::FIELDS, 'email']),
                $request->session()->get('delivery'),
                $request->payment,
            );
        } catch (OutOfStockException|TotalChangedException $e) {
            return redirect()->route('cart')->withErrors(['cart' => $e->getMessage()]);
        }

        Cart::destroy();
        $request->session()->forget(['showCreateAccount', 'finishRegisterUserId']);

        // the confirmation page is tied to this session, so nobody can open other orders by ID
        $request->session()->put('lastOrderId', $order->id);

        // only the password-less guest who just ordered may set a password afterwards
        if (! Auth::check() && $request->create_account && is_null($order->user->password)) {
            $request->session()->put('finishRegisterUserId', $order->user_id);
        }

        return redirect()->route('order.complete');
    }

    /**
     * Show the confirmation of the order placed in this session.
     *
     * @return Application|Factory|View|RedirectResponse
     */
    public function complete(Request $request)
    {
        $order = Order::with(['smartphones', 'user'])->find($request->session()->get('lastOrderId'));
        if (is_null($order)) {
            return redirect()->route('home');
        }

        return view('layout/order/complete', [
            'order' => $order,
            'canCreateAccount' => $request->session()->get('finishRegisterUserId') === $order->user_id
                && is_null($order->user->password),
        ]);
    }

    /**
     * The signed-in customer's orders, newest first.
     */
    public function history(Request $request)
    {
        $orders = $request->user()->orders()->with('smartphones.images')->latest()->paginate(10);

        return view('layout.user.orders', ['orders' => $orders]);
    }

    /**
     * One order, for its customer or an admin. Anyone else gets a 404, so order numbers can't be probed.
     */
    public function show(Request $request, Order $order)
    {
        $user = $request->user();
        abort_unless($order->user_id === $user->id || $user->can('isAdmin'), 404);

        return view('layout.user.order', ['order' => $order->load(['smartphones.images', 'user'])]);
    }

    /**
     * Customers cancel their own order while nothing has been sent.
     */
    public function cancel(Request $request, Order $order)
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        if (! $order->changeStatus(Order::CANCELLED, Order::CUSTOMER_CANCELLABLE)) {
            return back()->withErrors(['status' => __('Order :number can no longer be cancelled.', ['number' => $order->number])]);
        }

        return back()->with('success_message', __('Order :number was cancelled.', ['number' => $order->number]));
    }

    /**
     * Printable invoice for the order's customer, an admin, or the guest who just placed the order.
     */
    public function invoice(Request $request, Order $order)
    {
        $user = $request->user();
        $allowed = $order->user_id === $user?->id || $user?->can('isAdmin') || $request->session()->get('lastOrderId') === $order->id;
        abort_unless($allowed && $order->status !== Order::CANCELLED, 404);

        return view('layout.order.invoice', ['order' => $order->load(['smartphones', 'user'])]);
    }
}
