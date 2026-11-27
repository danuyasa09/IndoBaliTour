@extends('layouts.admin')

@section('title', 'Edit Akun')
@section('subtitle', 'Perbarui username dan password akun admin atau finance')

@section('content')
<div class="max-w-2xl bg-white border border-gray-100 rounded-2xl p-5 sm:p-6 shadow-sm">
    <div class="pb-5 border-b border-gray-100">
        <h3 class="font-bold text-gray-900">{{ $user->nama ?: $user->username }}</h3>
        <p class="mt-1 text-sm text-gray-500">Hak akses: {{ ucfirst($user->accessRole()) }}. Perubahan ini tidak mengubah hak akses akun.</p>
    </div>
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="mt-5 space-y-5">
        @csrf
        @method('PUT')
        <div>
            <label for="username" class="block text-sm font-semibold text-gray-700 mb-1">Username <span class="text-red-500">*</span></label>
            <input type="text" name="username" id="username" value="{{ old('username', $user->username) }}" required maxlength="50" pattern="[a-zA-Z0-9_.\-]+" autocomplete="off" spellcheck="false" class="w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">
            <p class="mt-1 text-xs text-gray-500">Gunakan huruf, angka, titik, garis bawah, atau tanda hubung tanpa spasi.</p>
            @error('username')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-semibold text-gray-700 mb-1">Password Baru</label>
            <input type="password" name="password" id="password" minlength="8" maxlength="128" autocomplete="new-password" class="w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">
            <p class="mt-1 text-xs text-gray-500">Minimal 8 karakter. Kosongkan jika password tidak ingin diubah.</p>
            @error('password')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-gray-700 mb-1">Konfirmasi Password Baru</label>
            <input type="password" name="password_confirmation" id="password_confirmation" minlength="8" maxlength="128" autocomplete="new-password" class="w-full rounded-xl border-gray-300 text-sm focus:border-brand-red focus:ring-brand-red">
        </div>
        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
            <a href="{{ route('admin.users.index') }}" class="px-4 py-2 rounded-xl border border-gray-200 text-sm font-semibold text-gray-600 hover:bg-gray-50">Batal</a>
            <button type="submit" class="px-4 py-2 rounded-xl bg-brand-red hover:bg-red-700 text-white text-sm font-semibold">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
