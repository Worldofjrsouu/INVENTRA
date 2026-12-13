<?php

namespace App\Http\Controllers;

use App\Models\AdminAuthorizationCode;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // LOGIN
    public function showLogin()
    {
        $hasAdmin = Schema::hasTable('users') && User::where('role', 'admin')->exists();

        return view('auth.login', compact('hasAdmin'));
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            $request->session()->regenerate();

            $user = Auth::user();

            if (($user->status ?? 'active') === 'inactive') {
                Auth::logout();
                return redirect('/login')
                    ->withErrors(['email' => 'Your account has been deactivated. Please contact an administrator.']);
            }

            if ($user->role === 'admin') {
                return redirect('/admin/dashboard');
            }

            if ($user->role === 'staff') {
                return redirect('/staff/dashboard');
            }

            if ($user->role === 'procurement') {
                return redirect('/procurement/dashboard');
            }

            Auth::logout();

            return redirect('/login')
                ->withErrors(['email' => 'Invalid user role.']);
        }

        return back()
            ->withErrors(['email' => 'Invalid email or password.'])
            ->onlyInput('email');
    }

    // REGISTER
    public function showRegister()
    {
        $hasAdmin = Schema::hasTable('users') && User::where('role', 'admin')->exists();

        return view('auth.register', compact('hasAdmin'));
    }

    // LOCAL-ONLY FIRST ADMIN SETUP PREVIEW (NON-FUNCTIONAL DEMONSTRATION VIEW)
    public function previewFirstAdmin()
    {
        abort_unless(app()->environment('local'), 404);

        return view('auth.register', [
            'hasAdmin'  => false,
            'isPreview' => true,
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'account_type'             => 'required|in:admin,staff,procurement',
            'name'                     => 'nullable|string|max:255',
            'first_name'               => 'required_without:name|string|max:100',
            'middle_name'              => 'nullable|string|max:100',
            'last_name'                => 'required_without:name|string|max:100',
            'name_suffix'              => 'nullable|string|in:Jr.,Sr.,II,III,IV',
            'email'                    => 'required|email|unique:users,email',
            'password'                 => 'required|min:8|confirmed',
            'admin_authorization_code' => 'nullable|string|max:64',
        ]);

        // Server-side role mapping (never trust an arbitrary `role` field from the request)
        $assignedRole = match ($validated['account_type']) {
            'admin'       => 'admin',
            'procurement' => 'procurement',
            default       => 'staff',
        };

        $firstName = trim((string) ($validated['first_name'] ?? ''));
        $middleName = trim((string) ($validated['middle_name'] ?? ''));
        $lastName = trim((string) ($validated['last_name'] ?? ''));
        $nameSuffix = trim((string) ($validated['name_suffix'] ?? ''));

        $computedName = trim(implode(' ', array_filter([
            $firstName,
            $middleName,
            $lastName,
            $nameSuffix,
        ], fn ($part) => $part !== '')));

        $validated['name'] = $computedName !== '' ? $computedName : trim((string) ($validated['name'] ?? ''));
        $validated['first_name'] = $firstName !== '' ? $firstName : null;
        $validated['middle_name'] = $middleName !== '' ? $middleName : null;
        $validated['last_name'] = $lastName !== '' ? $lastName : null;
        $validated['name_suffix'] = $nameSuffix !== '' ? $nameSuffix : null;

        // Public Staff & Procurement registrations always start as inactive and require Admin activation.
        if ($assignedRole === 'staff' || $assignedRole === 'procurement') {
            User::create([
                'name'        => $validated['name'],
                'first_name'  => $validated['first_name'],
                'middle_name' => $validated['middle_name'],
                'last_name'   => $validated['last_name'],
                'name_suffix' => $validated['name_suffix'],
                'email'       => $validated['email'],
                'password'    => Hash::make($validated['password']),
                'role'        => $assignedRole,
                'status'      => 'inactive',
            ]);

            $roleLabel = $assignedRole === 'procurement' ? 'Procurement Officer' : 'Inventory Staff';

            return redirect('/login')->with(
                'success',
                "Your {$roleLabel} account has been registered and is pending Administrator activation. You may sign in once an Admin activates your account."
            );
        }

        $isFirstAdmin = false;

        DB::transaction(function () use ($validated, &$isFirstAdmin) {
            $adminExists = User::where('role', 'admin')->lockForUpdate()->exists();

            if (! $adminExists) {
                $isFirstAdmin = true;

                User::create([
                    'name'        => $validated['name'],
                    'first_name'  => $validated['first_name'],
                    'middle_name' => $validated['middle_name'],
                    'last_name'   => $validated['last_name'],
                    'name_suffix' => $validated['name_suffix'],
                    'email'       => $validated['email'],
                    'password'    => Hash::make($validated['password']),
                    'role'        => 'admin',
                    'status'      => 'active',
                ]);

                return;
            }

            $rawCode = trim((string) ($validated['admin_authorization_code'] ?? ''));
            if ($rawCode === '') {
                throw ValidationException::withMessages([
                    'admin_authorization_code' => 'An Admin Registration Authorization Code is required to register an Administrator account.',
                ]);
            }

            if (! Schema::hasTable('admin_authorization_codes')) {
                throw ValidationException::withMessages([
                    'admin_authorization_code' => 'Admin authorization is not configured yet. Please contact an administrator.',
                ]);
            }

            $codeHash = AdminAuthorizationCode::hashCode($rawCode);

            /** @var AdminAuthorizationCode|null $authCode */
            $authCode = AdminAuthorizationCode::where('code_hash', $codeHash)
                ->lockForUpdate()
                ->first();

            if (! $authCode) {
                throw ValidationException::withMessages([
                    'admin_authorization_code' => 'Invalid Admin authorization code.',
                ]);
            }

            if ($authCode->used_at !== null) {
                throw ValidationException::withMessages([
                    'admin_authorization_code' => 'This Admin authorization code has already been used.',
                ]);
            }

            if ($authCode->revoked_at !== null) {
                throw ValidationException::withMessages([
                    'admin_authorization_code' => 'This Admin authorization code has been revoked.',
                ]);
            }

            if ($authCode->expires_at === null || $authCode->expires_at->isPast()) {
                throw ValidationException::withMessages([
                    'admin_authorization_code' => 'This Admin authorization code has expired. Please request a new code from an Administrator.',
                ]);
            }

            $admin = User::create([
                'name'        => $validated['name'],
                'first_name'  => $validated['first_name'],
                'middle_name' => $validated['middle_name'],
                'last_name'   => $validated['last_name'],
                'name_suffix' => $validated['name_suffix'],
                'email'       => $validated['email'],
                'password'    => Hash::make($validated['password']),
                'role'        => 'admin',
                'status'      => 'active',
            ]);

            $authCode->update([
                'used_at' => now(),
                'used_by' => $admin->id,
            ]);
        });

        $message = $isFirstAdmin
            ? 'Initial Administrator account created successfully. You may now sign in.'
            : 'Administrator account registered successfully. You may now sign in.';

        return redirect('/login')->with('success', $message);
    }

    // FORGOT PASSWORD
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $status = Password::sendResetLink(
            $request->only('email')
        );

        return back()->with(
            'status',
            __($status)
        );
    }

    // SHOW RESET PASSWORD FORM
    public function showResetForm(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->email,
        ]);
    }

    // RESET PASSWORD
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:8|confirmed',
        ]);

        $status = Password::reset(
            $request->only(
                'email',
                'password',
                'password_confirmation',
                'token'
            ),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();
            }
        );

        if ($status == Password::PASSWORD_RESET) {
            return redirect('/login')->with(
                'success',
                'Your password has been reset successfully!'
            );
        }

        return back()
            ->withErrors(['email' => __($status)])
            ->withInput($request->only('email'));
    }

    // LOGOUT
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
