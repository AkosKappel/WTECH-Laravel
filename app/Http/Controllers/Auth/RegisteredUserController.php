<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     *
     * @return View
     */
    public function create()
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @return RedirectResponse
     *
     * @throws ValidationException
     */
    public function store(Request $request)
    {
        // a guest order with this e-mail stays separate: nobody has proven the address is theirs
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->whereNotNull('password')],
            'password' => ['required', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect('/');
    }

    public function redirectAfterOrder(Request $request)
    {
        // account creation after an order now happens on the order confirmation page
        return redirect()->route('order.complete');
    }

    public function storeAfterOrder(Request $request)
    {
        // set by OrderController@paymentStore for the guest who just ordered
        $user = User::find($request->session()->get('finishRegisterUserId'));
        if (is_null($user) || ! is_null($user->password)) {
            abort(403);
        }

        $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        if (User::where('email', $user->email)->whereNotNull('password')->exists()) {
            throw ValidationException::withMessages(['password' => __('This e-mail is already used by another account.')]);
        }

        $request->session()->forget('finishRegisterUserId');
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('order.complete')
            ->with('success_message', __('Your account was created and you are now logged in.'));
    }
}
