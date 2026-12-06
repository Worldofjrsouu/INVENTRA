<?php

namespace App\Http\Controllers;

use App\Models\AdminAuthorizationCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminAuthorizationCodeController extends Controller
{
    /**
     * Generate a single-use 15-minute Admin registration authorization code.
     */
    public function store()
    {
        if (! Schema::hasTable('admin_authorization_codes')) {
            return redirect()->route('dashboard')
                ->with('error', 'Authorization codes table is not migrated yet. Please run pending migrations first.');
        }

        $plainCode = 'ADM-' . strtoupper(Str::random(4)) . '-' . strtoupper(Str::random(4));

        AdminAuthorizationCode::create([
            'code_hash'   => AdminAuthorizationCode::hashCode($plainCode),
            'code_prefix' => substr($plainCode, 0, 9) . '****',
            'created_by'  => Auth::id(),
            'expires_at'  => now()->addMinutes(15),
        ]);

        return redirect()->route('dashboard')
            ->with('generated_admin_code', $plainCode)
            ->with('success', 'Single-use Admin authorization code generated (valid for 15 minutes).');
    }

    /**
     * Revoke an unused Admin authorization code.
     */
    public function revoke(AdminAuthorizationCode $authorizationCode)
    {
        if ($authorizationCode->used_at !== null) {
            return redirect()->route('dashboard')
                ->with('error', 'Cannot revoke a code that has already been used.');
        }

        if ($authorizationCode->revoked_at === null) {
            $authorizationCode->update(['revoked_at' => now()]);
        }

        return redirect()->route('dashboard')
            ->with('success', "Authorization code {$authorizationCode->code_prefix} has been revoked.");
    }
}
