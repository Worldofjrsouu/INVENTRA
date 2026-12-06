<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    /**
     * Display the staff account information.
     */
    public function index()
    {
        $user = auth()->user();

        return view('staff.account.index', compact('user'));
    }

    /**
     * Update the staff member's own profile.
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'position' => ['nullable', 'string', 'max:100'],
        ]);

        $user->update($validated);

        return redirect()
            ->route('staff.account.index')
            ->with('success', 'Your account information has been updated successfully.');
    }

    /**
     * Update the staff member's password.
     */
    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => [
                'required',
                'confirmed',
                \Illuminate\Validation\Rules\Password::min(8),
            ],
        ]);

        $user = auth()->user();

        if (!\Illuminate\Support\Facades\Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        $user->update([
            'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('staff.account.index')
            ->with('success', 'Your password has been changed successfully.');
    }
}
