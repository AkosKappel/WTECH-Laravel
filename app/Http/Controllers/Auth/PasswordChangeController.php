<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    /**
     * Display the password change link request view.
     *
     * @return View
     */
    public function create()
    {
        return view('layout.user.passwordChange');
    }

    /**
     * Update the specified resource in storage.
     *
     * @return RedirectResponse
     */
    public function update(Request $request)
    {
        abort_if($request->user()->isDemoAdmin(), 403, __('The demo admin account cannot be changed.'));

        $request->validate([
            'oldPassword' => ['required', 'current_password'],
            'newPassword' => ['required', Rules\Password::defaults()],
        ], [
            'oldPassword.current_password' => __('The :attribute is incorrect.'),
        ]);

        $request->user()->update(['password' => Hash::make($request->newPassword)]);
        // AuthenticateSession signs the other devices out; this one keeps its "remember me" cookie
        Auth::logoutOtherDevices($request->newPassword);

        return redirect()->route('profile');
    }
}
