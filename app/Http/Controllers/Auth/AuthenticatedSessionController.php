<?php

namespace App\Http\Controllers\Auth;

use App\Facades\Cart;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     *
     * @return View
     */
    public function create()
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     *
     * @return RedirectResponse
     */
    public function store(LoginRequest $request)
    {
        // the Login event merges in the cart saved at the last logout (RestoreSavedCart)
        $request->authenticate();

        // the visitor keeps the session's data (cart, comparison, the page they were sent here from) under a new ID
        $request->session()->regenerate();
        // only guests are offered an account at the end of the checkout
        $request->session()->forget('showCreateAccount');

        return redirect()->intended('/');
    }

    /**
     * Destroy an authenticated session.
     *
     * @return RedirectResponse
     */
    public function destroy(Request $request)
    {
        Cart::store(Auth::user()->email);

        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
