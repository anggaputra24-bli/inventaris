<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', [
            'users' => User::withCount('stockTransactions')->orderBy('role')->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User(['role' => 'staf'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        User::create($data);

        return redirect()->route('users.index')
            ->with('success', "Akun {$data['name']} ({$data['email']}) berhasil dibuat. Berikan email & password-nya ke yang bersangkutan.");
    }

    public function edit(User $user): View
    {
        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        // Admin tidak boleh menurunkan role dirinya sendiri, supaya tidak terkunci dari menu admin.
        if ($user->is($request->user())) {
            $data['role'] = 'admin';
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'Kamu tidak bisa menghapus akunmu sendiri.');
        }

        if ($user->stockTransactions()->exists()) {
            return back()->with('error', "Akun {$user->name} sudah pernah mencatat transaksi, jadi tidak bisa dihapus (riwayat harus tetap utuh). Ganti saja password-nya supaya tidak bisa login lagi.");
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', "Akun {$user->name} berhasil dihapus.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in(['admin', 'staf'])],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], [], [
            'name' => 'nama',
            'email' => 'email',
            'role' => 'peran',
            'password' => 'password',
        ]);
    }
}
