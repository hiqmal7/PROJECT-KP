<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Daftar semua akun (Owner, Kasir, Pramuniaga).
     */
    public function index(Request $request): View
    {
        $search = $this->scalarQuery($request, 'q');

        $users = User::query()
            ->when($search, fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%');
            }))
            ->orderBy('is_active', 'desc')
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('users.create', ['roles' => Role::cases()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create($request->validated());

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => Role::cases(),
        ]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        // Owner tidak boleh mengubah role akunnya sendiri agar tidak
        // terkunci keluar dari hak akses owner (misal: sisa 1 owner).
        if ($user->is($this->currentUser()) && $data['role'] !== $user->role->value) {
            return redirect()
                ->route('users.edit', $user)
                ->with('error', 'Anda tidak dapat mengubah role akun sendiri.');
        }

        // Password hanya diperbarui bila diisi (reset password manual oleh owner).
        if (empty($data['password'])) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun berhasil diperbarui.');
    }

    /**
     * Nonaktifkan akun (soft): akun yang punya riwayat transaksi tidak
     * boleh dihapus permanen agar data keuangan tetap valid.
     */
    public function destroy(User $user): RedirectResponse
    {
        if ($user->is($this->currentUser())) {
            return redirect()
                ->route('users.index')
                ->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => false]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun '.$user->name.' dinonaktifkan.');
    }

    public function activate(User $user): RedirectResponse
    {
        $user->update(['is_active' => true]);

        return redirect()
            ->route('users.index')
            ->with('success', 'Akun '.$user->name.' diaktifkan kembali.');
    }

    private function currentUser(): ?User
    {
        return auth()->user();
    }
}
