<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffManagementController extends Controller
{
    /**
     * Display a listing of staff members.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');

        $staffQuery = User::where('role', 'staff')
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('position', 'like', "%{$search}%");
                });
            })
            ->latest();

        $staffMembers = $staffQuery->paginate(10)->withQueryString();

        $stats = [
            'total'    => User::where('role', 'staff')->count(),
            'active'   => User::where('role', 'staff')->where(function ($q) {
                $q->where('status', 'active')->orWhereNull('status');
            })->count(),
            'inactive' => User::where('role', 'staff')->where('status', 'inactive')->count(),
        ];

        return view('admin.staff.index', compact('staffMembers', 'stats', 'search'));
    }

    /**
     * Show the form for creating a new staff member.
     */
    public function create()
    {
        return view('admin.staff.create');
    }

    /**
     * Store a newly created staff member in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'position' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'status'   => ['nullable', 'in:active,inactive'],
        ]);

        User::create([
            'name'     => $validated['name'],
            'email'    => $validated['email'],
            'position' => $validated['position'] ?? null,
            'password' => Hash::make($validated['password']),
            'role'     => 'staff',
            'status'   => $validated['status'] ?? 'active',
        ]);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', 'Staff account created successfully.');
    }

    /**
     * Show the form for editing the specified staff member.
     */
    public function edit(User $staff)
    {
        // Enforce RBAC: Only staff accounts can be managed here
        if ($staff->role !== 'staff') {
            abort(404);
        }

        return view('admin.staff.edit', compact('staff'));
    }

    /**
     * Update the specified staff member in storage.
     */
    public function update(Request $request, User $staff)
    {
        if ($staff->role !== 'staff') {
            abort(404);
        }

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($staff->id),
            ],
            'position' => ['nullable', 'string', 'max:100'],
            'status'   => ['required', 'in:active,inactive'],
        ]);

        $staff->update($validated);

        return redirect()
            ->route('admin.staff.index')
            ->with('success', "Staff information for {$staff->name} updated successfully.");
    }

    /**
     * Toggle active/inactive status of the specified staff member.
     */
    public function toggleStatus(User $staff)
    {
        if ($staff->role !== 'staff') {
            abort(404);
        }

        $currentStatus = $staff->status ?? 'active';
        $newStatus = ($currentStatus === 'active') ? 'inactive' : 'active';

        $staff->update(['status' => $newStatus]);

        $actionWord = ($newStatus === 'active') ? 'activated' : 'deactivated';

        return redirect()
            ->route('admin.staff.index')
            ->with('success', "Staff account for {$staff->name} has been {$actionWord}.");
    }

    /**
     * Reset the specified staff member's password securely (never exposed in plaintext).
     */
    public function resetPassword(Request $request, User $staff)
    {
        if ($staff->role !== 'staff') {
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
}
