<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class StaffManagementController extends Controller
{
    private const MANAGED_ROLES = ['admin', 'staff', 'procurement'];

    /**
     * Display centralized User Account Management listing all Admin, Staff, and Procurement accounts.
     */
    public function index(Request $request)
    {
        $search       = trim((string) $request->query('search', ''));
        $roleFilter   = trim((string) $request->query('role', 'all')) ?: 'all';
        $statusFilter = trim((string) $request->query('status', 'all')) ?: 'all';

        $usersQuery = User::whereIn('role', self::MANAGED_ROLES)
            ->when(in_array($roleFilter, self::MANAGED_ROLES, true), fn ($q) => $q->where('role', $roleFilter))
            ->when($statusFilter === 'active', function ($q) {
                $q->where(function ($sub) {
                    $sub->where('status', 'active')->orWhereNull('status');
                });
            })
            ->when($statusFilter === 'inactive', fn ($q) => $q->where('status', 'inactive'))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 WHEN role = 'procurement' THEN 1 ELSE 2 END")
            ->latest();

        $staffMembers = $usersQuery->paginate(12)->withQueryString();

        $stats = [
            'total'       => User::whereIn('role', self::MANAGED_ROLES)->count(),
            'active'      => User::whereIn('role', self::MANAGED_ROLES)->where(function ($q) {
                $q->where('status', 'active')->orWhereNull('status');
            })->count(),
            'inactive'    => User::whereIn('role', self::MANAGED_ROLES)->where('status', 'inactive')->count(),
            'admins'      => User::where('role', 'admin')->count(),
            'staff'       => User::where('role', 'staff')->count(),
            'procurement' => User::where('role', 'procurement')->count(),
        ];

        return view('admin.staff.index', compact(
            'staffMembers',
            'stats',
            'search',
            'roleFilter',
            'statusFilter'
        ));
    }

    /**
     * Show the unified Create Account form for Admin, Inventory Staff, and Procurement Officer.
     */
    public function create()
    {
        return view('admin.staff.create');
    }

    /**
     * Store a newly created user account (Admin, Inventory Staff, or Procurement Officer).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'           => ['nullable', 'string', 'max:255'],
            'first_name'     => ['required_without:name', 'nullable', 'string', 'max:100'],
            'middle_name'    => ['nullable', 'string', 'max:100'],
            'last_name'      => ['required_without:name', 'nullable', 'string', 'max:100'],
            'name_suffix'    => ['nullable', 'string', 'in:Jr.,Sr.,II,III,IV'],
            'email'          => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role'           => ['nullable', Rule::in(self::MANAGED_ROLES)],
            'password'       => ['required', 'confirmed', Password::min(8)],
            'status'         => ['nullable', 'in:active,inactive'],
            'admin_password' => ['nullable', 'string'],
        ]);

        $assignedRole = $validated['role'] ?? 'staff';

        // Additional security verification when creating a privileged Admin account
        if ($assignedRole === 'admin') {
            $adminPassword = (string) ($validated['admin_password'] ?? '');
            if ($adminPassword === '' || !Hash::check($adminPassword, Auth::user()->password)) {
                throw ValidationException::withMessages([
                    'admin_password' => 'Please enter your current Admin password to authorize creating an Administrator account.',
                ]);
            }
        }

        $nameParts = $this->resolveStructuredName($validated);

        $created = User::create([
            'name'        => $nameParts['name'],
            'first_name'  => $nameParts['first_name'],
            'middle_name' => $nameParts['middle_name'],
            'last_name'   => $nameParts['last_name'],
            'name_suffix' => $nameParts['name_suffix'],
            'email'       => $validated['email'],
            'password'    => Hash::make($validated['password']),
            'role'        => $assignedRole,
            'status'      => $validated['status'] ?? 'active',
        ]);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', "{$created->roleLabel()} account for {$created->name} created successfully.");
    }

    /**
     * Show the unified Edit Account form.
     */
    public function edit(User $staff)
    {
        if (!in_array($staff->role, self::MANAGED_ROLES, true)) {
            abort(404);
        }

        return view('admin.staff.edit', compact('staff'));
    }

    /**
     * Update an existing user account while enforcing last-active-Admin and promotion safeguards.
     */
    public function update(Request $request, User $staff)
    {
        if (!in_array($staff->role, self::MANAGED_ROLES, true)) {
            abort(404);
        }

        $validated = $request->validate([
            'name'           => ['nullable', 'string', 'max:255'],
            'first_name'     => ['required_without:name', 'nullable', 'string', 'max:100'],
            'middle_name'    => ['nullable', 'string', 'max:100'],
            'last_name'      => ['required_without:name', 'nullable', 'string', 'max:100'],
            'name_suffix'    => ['nullable', 'string', 'in:Jr.,Sr.,II,III,IV'],
            'email'          => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff->id),
            ],
            'role'           => ['nullable', Rule::in(self::MANAGED_ROLES)],
            'status'         => ['required', 'in:active,inactive'],
            'admin_password' => ['nullable', 'string'],
        ]);

        $newRole   = $validated['role'] ?? $staff->role;
        $newStatus = $validated['status'];

        // Require current Admin password when promoting a non-Admin account to Admin
        if ($staff->role !== 'admin' && $newRole === 'admin') {
            $adminPassword = (string) ($validated['admin_password'] ?? '');
            if ($adminPassword === '' || !Hash::check($adminPassword, Auth::user()->password)) {
                throw ValidationException::withMessages([
                    'admin_password' => 'Please enter your current Admin password to promote this account to Administrator.',
                ]);
            }
        }

        $nameParts = $this->resolveStructuredName($validated, $staff);

        DB::transaction(function () use ($staff, $validated, $newRole, $newStatus, $nameParts) {
            if ($staff->role === 'admin' && ($newRole !== 'admin' || $newStatus === 'inactive')) {
                $otherActiveAdminExists = User::where('role', 'admin')
                    ->where('id', '!=', $staff->id)
                    ->where(function ($q) {
                        $q->where('status', 'active')->orWhereNull('status');
                    })
                    ->lockForUpdate()
                    ->exists();

                if (!$otherActiveAdminExists) {
                    throw ValidationException::withMessages([
                        'status' => 'Cannot demote or deactivate the last active Administrator. At least one active Admin must remain.',
                    ]);
                }
            }

            $staff->update([
                'name'        => $nameParts['name'],
                'first_name'  => $nameParts['first_name'],
                'middle_name' => $nameParts['middle_name'],
                'last_name'   => $nameParts['last_name'],
                'name_suffix' => $nameParts['name_suffix'],
                'email'       => $validated['email'],
                'role'        => $newRole,
                'status'      => $newStatus,
            ]);
        });

        return redirect()
            ->route('admin.staff.index')
            ->with('success', "Account information for {$staff->fresh()->name} updated successfully.");
    }

    /**
     * Toggle active/inactive status of any managed account with last-active-Admin protection.
     */
    public function toggleStatus(User $staff)
    {
        if (!in_array($staff->role, self::MANAGED_ROLES, true)) {
            abort(404);
        }

        $currentStatus = $staff->status ?? 'active';
        $newStatus     = ($currentStatus === 'active') ? 'inactive' : 'active';

        DB::transaction(function () use ($staff, $newStatus) {
            if ($staff->role === 'admin' && $newStatus === 'inactive') {
                $otherActiveAdminExists = User::where('role', 'admin')
                    ->where('id', '!=', $staff->id)
                    ->where(function ($q) {
                        $q->where('status', 'active')->orWhereNull('status');
                    })
                    ->lockForUpdate()
                    ->exists();

                if (!$otherActiveAdminExists) {
                    throw ValidationException::withMessages([
                        'status' => 'Cannot deactivate the last active Administrator. At least one active Admin must remain.',
                    ]);
                }
            }

            $staff->update(['status' => $newStatus]);
        });

        $actionWord = ($newStatus === 'active') ? 'activated' : 'deactivated';

        return redirect()
            ->route('admin.staff.index')
            ->with('success', "Account for {$staff->name} has been {$actionWord}.");
    }

    /**
     * Reset the specified user's password securely (never exposed in plaintext).
     */
    public function resetPassword(Request $request, User $staff)
    {
        if (!in_array($staff->role, self::MANAGED_ROLES, true)) {
            abort(404);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $staff->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', "Password for {$staff->name} has been securely reset.");
    }

    /**
     * Compose full name from structured name inputs while preserving legacy single-name compatibility.
     *
     * @return array{name: string, first_name: ?string, middle_name: ?string, last_name: ?string, name_suffix: ?string}
     */
    private function resolveStructuredName(array $validated, ?User $existing = null): array
    {
        $firstName  = trim((string) ($validated['first_name'] ?? ''));
        $middleName = trim((string) ($validated['middle_name'] ?? ''));
        $lastName   = trim((string) ($validated['last_name'] ?? ''));
        $nameSuffix = trim((string) ($validated['name_suffix'] ?? ''));

        $computed = trim(implode(' ', array_filter([
            $firstName,
            $middleName,
            $lastName,
            $nameSuffix,
        ], fn ($part) => $part !== '')));

        if ($computed !== '') {
            return [
                'name'        => $computed,
                'first_name'  => $firstName !== '' ? $firstName : null,
                'middle_name' => $middleName !== '' ? $middleName : null,
                'last_name'   => $lastName !== '' ? $lastName : null,
                'name_suffix' => $nameSuffix !== '' ? $nameSuffix : null,
            ];
        }

        $fallbackName = trim((string) ($validated['name'] ?? ($existing?->name ?? '')));

        return [
            'name'        => $fallbackName,
            'first_name'  => $existing?->first_name,
            'middle_name' => $existing?->middle_name,
            'last_name'   => $existing?->last_name,
            'name_suffix' => $existing?->name_suffix,
        ];
    }
}
