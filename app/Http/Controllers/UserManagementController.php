<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $role = trim((string) $request->query('role', ''));

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('outlet_name', 'like', "%{$search}%");
            }))
            ->when(in_array($role, User::roles(), true), fn ($query) => $query->where('role', $role))
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $totalUsers = User::count();
        $purchasingCount = User::where('role', User::ROLE_PURCHASING)->count();
        $outletCount = User::where('role', User::ROLE_OUTLET)->count();

        return view('users.index', compact(
            'users',
            'search',
            'role',
            'totalUsers',
            'purchasingCount',
            'outletCount',
        ));
    }

    public function create(): View
    {
        return view('users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(User::roles())],
            'outlet_name' => ['nullable', 'required_if:role,outlet', 'string', 'max:120'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'outlet_name' => $this->normalizeOutletName($validated['role'], $validated['outlet_name'] ?? null),
            'password' => $validated['password'],
        ]);

        return redirect()->route('users.index')->with('status', 'Akun pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(User::roles())],
            'outlet_name' => ['nullable', 'required_if:role,outlet', 'string', 'max:120'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        if ($user->is($request->user()) && $validated['role'] !== User::ROLE_PURCHASING) {
            return back()
                ->withInput()
                ->with('error', 'Anda tidak dapat mengubah peran akun sendiri dari Purchasing ke Outlet.');
        }

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'outlet_name' => $this->normalizeOutletName($validated['role'], $validated['outlet_name'] ?? null),
        ];

        if ($request->filled('password')) {
            $attributes['password'] = $validated['password'];
        }

        $user->update($attributes);

        return redirect()->route('users.index')->with('status', 'Data akun pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return redirect()->route('users.index')->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        $user->delete();

        return redirect()->route('users.index')->with('status', 'Akun pengguna berhasil dihapus.');
    }

    private function normalizeOutletName(string $role, ?string $outletName): ?string
    {
        if ($role !== User::ROLE_OUTLET) {
            return null;
        }

        $trimmed = trim((string) $outletName);

        return $trimmed !== '' ? $trimmed : null;
    }
}
