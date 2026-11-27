@extends('layouts.admin')

@section('title', 'Kelola Akun')
@section('subtitle', 'Ubah username dan password akun admin serta finance')

@section('content')
<div class="bg-white border border-gray-100 rounded-2xl shadow-sm overflow-hidden">
    <div class="p-5 border-b border-gray-100">
        <h3 class="font-bold text-gray-900">Akun Admin & Finance</h3>
        <p class="mt-1 text-sm text-gray-500">Hanya superadmin yang dapat mengubah kredensial akun. Password lama tidak ditampilkan.</p>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                <tr><th class="px-5 py-3 text-left">Nama</th><th class="px-5 py-3 text-left">Username</th><th class="px-5 py-3 text-left">Hak Akses</th><th class="px-5 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                @forelse($users as $user)
                <tr>
                    <td class="px-5 py-4 font-medium text-gray-900">{{ $user->nama ?: '—' }}</td>
                    <td class="px-5 py-4 text-gray-600">{{ $user->username }}</td>
                    <td class="px-5 py-4"><span class="px-2.5 py-1 rounded-full bg-blue-50 text-blue-700 text-xs font-semibold">{{ ucfirst($user->accessRole()) }}</span></td>
                    <td class="px-5 py-4 text-right"><a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-brand-red text-white hover:bg-red-700 font-semibold"><i class="fa-solid fa-pen-to-square"></i> Edit Akun</a></td>
                </tr>
                @empty
                <tr><td colspan="4" class="px-5 py-10 text-center text-gray-500">Belum ada akun admin atau finance.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
