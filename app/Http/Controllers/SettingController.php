<?php

namespace App\Http\Controllers;

use App\Models\GymSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function index()
    {
        $settings = GymSetting::first();

        if (!$settings) {
            $settings = GymSetting::create([
                'gym_name' => 'Gym Supplement Inventory',
            ]);
        }

        $user = Auth::user();

        return view('settings.index', compact('settings', 'user'));
    }

    public function updateGym(Request $request)
    {
        $validated = $request->validate([
            'gym_name'              => 'required|string|max:255',
            'contact_email'         => 'nullable|email|max:255',
            'contact_number'        => 'nullable|string|max:30',
            'address'               => 'nullable|string|max:1000',
            'expiration_alert_days' => [
                'nullable',
                'integer',
                'min:' . GymSetting::MIN_EXPIRATION_ALERT_DAYS,
                'max:' . GymSetting::MAX_EXPIRATION_ALERT_DAYS,
            ],
        ]);

        $validated['updated_by'] = Auth::id();

        $settings = GymSetting::first();

        if (!Schema::hasColumn('gym_settings', 'expiration_alert_days')) {
            unset($validated['expiration_alert_days']);
        } elseif (!isset($validated['expiration_alert_days']) || $validated['expiration_alert_days'] === null) {
            $validated['expiration_alert_days'] = $settings?->expiration_alert_days ?? GymSetting::DEFAULT_EXPIRATION_ALERT_DAYS;
        }

        if (!$settings) {
            GymSetting::create($validated);
        } else {
            $settings->update($validated);
        }

        return redirect()
            ->route('settings.index')
            ->with('success', 'Gym profile settings updated successfully!');
    }

    public function updateAccount(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . Auth::id(),
        ]);

        $user = Auth::user();

        $user->update($validated);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Account settings updated successfully!');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => 'required|string',
            'password' => [
                'required',
                'confirmed',
                Password::min(8),
            ],
        ]);

        $user = Auth::user();

        if (!Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors([
                'current_password' => 'Your current password is incorrect.',
            ]);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Password changed successfully!');
    }

    public function destroyAccount(Request $request)
    {
        $validated = $request->validate([
            'delete_password' => ['required', 'string'],
            'confirm_delete'  => ['accepted'],
        ], [
            'confirm_delete.accepted' => 'You must confirm that you understand this action is permanent.',
        ]);

        /** @var User $user */
        $user = Auth::user();

        if (! Hash::check($validated['delete_password'], $user->password)) {
            return back()->withErrors([
                'delete_password' => 'Your current password is incorrect.',
            ]);
        }

        DB::transaction(function () use ($user) {
            $otherActiveAdminExists = User::where('role', 'admin')
                ->where('id', '!=', $user->id)
                ->where(function ($q) {
                    $q->where('status', 'active')->orWhereNull('status');
                })
                ->lockForUpdate()
                ->exists();

            if (! $otherActiveAdminExists) {
                throw ValidationException::withMessages([
                    'delete_account' => 'Cannot delete your account because you are the last active Administrator. At least one other active Administrator must remain.',
                ]);
            }

            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }

            $user->delete();
        });

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')
            ->with('success', 'Your administrator account has been permanently deleted.');
    }
}
