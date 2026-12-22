<?php

namespace App\Http\Controllers;

use App\Facades\Cart;
use App\Models\DiscountCode;
use App\Models\Smartphone;
use App\Support\Cart as CartService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return View
     */
    public function index(Request $request)
    {
        Cart::refresh();
        Cart::markTotalShown();

        // an empty cart suggests a few popular phones instead of leaving the page bare
        $suggestions = Cart::count() > 0 ? collect() : Smartphone::bestSelling()->withAvg('reviews', 'rating')->withCount('reviews')
            ->take(20)->get()->unique('model_name')->take(4);

        return view('layout/cart/cart', [
            'repriced' => $request->session()->pull(CartService::REPRICED_KEY, false),
            'suggestions' => $suggestions,
            'onSale' => $suggestions->isEmpty() ? 0 : Smartphone::whereRaw(Smartphone::onSaleSql())->where('quantity', '>', 0)->count(),
            'wishlistCount' => $request->user()?->wishlist()->count() ?? 0,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return Application|RedirectResponse|Redirector
     */
    public function store(Request $request)
    {
        $request->validate([
            'id' => 'required|integer|exists:smartphones,id',
            'quantity' => 'required|integer|min:1',
        ]);

        // name, price and stock are taken from the database, never from the form
        $smartphone = Smartphone::findOrFail($request->id);
        $quantity = min($request->quantity, $smartphone->quantity - Cart::quantityOf($smartphone->id));

        if ($quantity < 1) {
            return redirect()->route('cart')->withErrors(['quantity' => __('No more :name in stock.', ['name' => $smartphone->name])]);
        }

        Cart::add($smartphone, $quantity);

        return redirect()->route('cart')->with('success_message', __('Product was added to cart!'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return Application|RedirectResponse|Response|Redirector
     */
    public function update(Request $request, $rowId)
    {
        $request->validate(['product_quantity' => 'required|integer|min:0']);

        Cart::refresh();
        $item = Cart::get($rowId);
        if ($item !== null) {
            Cart::update($rowId, min($request->product_quantity, $item->maxQuantity));
        }

        // cart.js updates the page in place from this instead of reloading it
        if ($request->expectsJson()) {
            $item = Cart::get($rowId);
            abort_if($item === null, 404);
            // the page shows old unit prices: any error makes cart.js reload it, with a notice
            abort_if($request->session()->has(CartService::REPRICED_KEY), 409);
            Cart::markTotalShown();

            return response()->json([
                'qty' => $item->qty,
                'itemTotal' => formattedPrice($item->total()),
                'subtotal' => formattedPrice(Cart::total()),
                'discount' => '−'.formattedPrice(Cart::discount()),
                'total' => formattedPrice(Cart::grandTotal()),
                'count' => Cart::count(),
            ]);
        }

        return redirect()->route('cart');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return RedirectResponse
     */
    public function destroy($id)
    {
        Cart::remove($id);

        return back()->with('success_message', __('Product was removed from cart!'));
    }

    /**
     * Apply a discount code entered in the cart.
     */
    public function applyCode(Request $request)
    {
        $request->validate(['code' => 'required|string|max:40']);

        Cart::refresh();
        $code = DiscountCode::findByCode($request->code);
        $problem = $code ? Cart::problemWith($code) : __('This code does not exist.');
        if ($problem !== null) {
            return back()->withErrors(['code' => $problem])->withInput();
        }

        Cart::applyDiscountCode($code);

        return back()->with('success_message', __('Code :code applied.', ['code' => $code->code]));
    }

    public function removeCode()
    {
        Cart::removeDiscountCode();

        return back();
    }
}
