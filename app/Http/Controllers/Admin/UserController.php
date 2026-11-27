<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private function authorizeSuperadmin(Request $request): void
    {
        abort_unless($request->user()?->accessRole() === 'superadmin', 403);
    }

    private function authorizeTarget(User $user): void
    {
        abort_unless(in_array($user->accessRole(), ['admin', 'finance'], true), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeSuperadmin($request);
        $users = User::orderBy('username')->get()
            ->filter(fn (User $user) => in_array($user->accessRole(), ['admin', 'finance'], true));

        return view('admin.users.index', compact('users'));
    }

    public function edit(Request $request, User $user)
    {
        $this->authorizeSuperadmin($request);
        $this->authorizeTarget($user);

        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->authorizeSuperadmin($request);
        $this->authorizeTarget($user);

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50', 'regex:/\A[a-zA-Z0-9_.-]+\z/', Rule::unique('users', 'username')->ignore($user->getKey(), $user->getKeyName())],
            'password' => ['nullable', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.',
            'username.unique' => 'Username sudah digunakan akun lain.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user->username = $validated['username'];
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $user->save();

        return redirect()->route('admin.users.index')->with('success', 'Akun berhasil diperbarui.');
    }
}
