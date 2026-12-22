<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\MatchOldPassword;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * @param  User  $user
     * @return RedirectResponse
     */
    public function update(Request $request)
    {
        abort_if($request->user()->isDemoAdmin(), 403, __('The demo admin account cannot be changed.'));

        $request->validate([
            'oldPassword' => ['required', new MatchOldPassword],
            'newPassword' => ['required', Rules\Password::defaults()],
        ]);

        User::find(Auth()->user()->id)->update(['password' => Hash::make($request->newPassword)]);

        return redirect()->route('profile');
    }
}
