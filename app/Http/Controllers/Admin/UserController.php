<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['q', 'role', 'status']);
        $hasActiveColumn = User::hasActiveColumn();

        $users = User::query()
            ->when($filters['q'] ?? null, function ($query, string $term): void {
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->when($filters['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when($hasActiveColumn && ($filters['status'] ?? null) === 'aktif', fn ($query) => $query->where('is_active', true))
            ->when($hasActiveColumn && ($filters['status'] ?? null) === 'nonaktif', fn ($query) => $query->where('is_active', false))
            ->when(! $hasActiveColumn && ($filters['status'] ?? null) === 'nonaktif', fn ($query) => $query->whereRaw('1 = 0'))
            ->orderByRaw("CASE role WHEN 'admin' THEN 0 WHEN 'penghuni' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $totalUsers = User::count();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => $filters,
            'roles' => User::ROLES,
            'hasActiveColumn' => $hasActiveColumn,
            'stats' => [
                'total' => $totalUsers,
                'aktif' => $hasActiveColumn ? User::where('is_active', true)->count() : $totalUsers,
                'nonaktif' => $hasActiveColumn ? User::where('is_active', false)->count() : 0,
                'admin' => User::where('role', User::ROLE_ADMIN)->count(),
                'penghuni' => User::where('role', User::ROLE_PENGHUNI)->count(),
                'tamu' => User::where('role', User::ROLE_TAMU)->count(),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.users.form', [
            'user' => new User(['role' => User::ROLE_PENGHUNI, 'is_active' => true]),
            'roles' => User::ROLES,
            'hasActiveColumn' => User::hasActiveColumn(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'role' => $data['role'],
            'password' => $data['password'],
            'email_verified_at' => now(),
        ];

        if (User::hasActiveColumn()) {
            $payload['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        }

        $user = User::create($payload);

        return redirect()->route('admin.users.index')
            ->with('success', 'Pengguna '.$user->name.' berhasil ditambahkan dengan peran '.$user->roleLabel().'.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', [
            'user' => $user,
            'roles' => User::ROLES,
            'hasActiveColumn' => User::hasActiveColumn(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $hasActiveColumn = User::hasActiveColumn();
        $nextActive = $hasActiveColumn
            ? ($request->has('is_active') ? $request->boolean('is_active') : $user->isActive())
            : true;

        if ($error = $this->guardAdminSafety($request->user(), $user, $data['role'], $nextActive)) {
            return back()->withInput()->with('error', $error);
        }

        $updates = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'role' => $data['role'],
        ];

        if ($hasActiveColumn) {
            $updates['is_active'] = $nextActive;
        }

        if (filled($data['password'] ?? null)) {
            $updates['password'] = $data['password'];
        }

        $user->update($updates);

        return redirect()->route('admin.users.index')
            ->with('success', 'Data pengguna '.$user->name.' berhasil diperbarui.');
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'in:'.implode(',', array_keys(User::ROLES))],
        ]);

        if ($error = $this->guardAdminSafety($request->user(), $user, $data['role'], $user->isActive())) {
            return back()->with('error', $error);
        }

        $user->update(['role' => $data['role']]);

        return back()->with('success', 'Peran '.$user->name.' diubah menjadi '.$user->roleLabel().'.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if (! User::hasActiveColumn()) {
            return back()->with('error', 'Fitur aktif/nonaktif akun belum siap karena migrasi kolom is_active belum dijalankan di database. Jalankan php artisan migrate terlebih dahulu.');
        }

        $nextActive = ! $user->isActive();

        if ($error = $this->guardAdminSafety($request->user(), $user, $user->role, $nextActive)) {
            return back()->with('error', $error);
        }

        $user->update(['is_active' => $nextActive]);

        $pesan = $nextActive
            ? 'Akun '.$user->name.' diaktifkan kembali.'
            : 'Akun '.$user->name.' dinonaktifkan dan tidak dapat masuk lagi.';

        return back()->with('success', $pesan);
    }

    /**
     * Cegah admin mengubah peran sendiri, menonaktifkan diri sendiri, atau menghapus admin aktif terakhir.
     */
    private function guardAdminSafety(User $actor, User $target, string $nextRole, bool $nextActive): ?string
    {
        if ($target->id === $actor->id) {
            if ($nextRole !== User::ROLE_ADMIN) {
                return 'Anda tidak dapat menurunkan peran akun Anda sendiri.';
            }
            if (! $nextActive) {
                return 'Anda tidak dapat menonaktifkan akun yang sedang dipakai masuk.';
            }
        }

        $wasActiveAdmin = $target->isAdmin() && $target->isActive();
        $remainsActiveAdmin = $nextRole === User::ROLE_ADMIN && $nextActive;

        if ($wasActiveAdmin && ! $remainsActiveAdmin) {
            $otherActiveAdmins = User::where('role', User::ROLE_ADMIN)
                ->when(User::hasActiveColumn(), fn ($query) => $query->where('is_active', true))
                ->where('id', '!=', $target->id)
                ->exists();

            if (! $otherActiveAdmins) {
                return 'Minimal harus ada satu akun admin yang aktif agar panel pengelola tetap dapat diakses.';
            }
        }

        return null;
    }
}
