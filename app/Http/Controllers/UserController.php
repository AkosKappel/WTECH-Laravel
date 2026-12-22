<?php

namespace App\Http\Controllers;

use App\Support\Address;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * The signed-in user's profile.
     *
     * @return Application|Factory|View
     */
    public function index()
    {
        return view('layout/user/profile');
    }

    /**
     * Save the profile.
     *
     * @return RedirectResponse
     */
    public function update(Request $request)
    {
        // demo admin accounts are shared-looking throwaway accounts: keep their e-mail and details fixed
        abort_if($request->user()->isDemoAdmin(), 403, __('The demo admin account cannot be changed.'));

        $request->validate(Address::rules(false) + [
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->whereNotNull('password')->ignore($request->user()->id)],
        ], Address::messages() + [
            'email.unique' => __('This e-mail is already used by another account.'),
        ]);

        $request->user()->update($request->all([...Address::FIELDS, 'email']));

        return redirect()->route('profile')->with('success_message', __('Changes saved.'));
    }
}
