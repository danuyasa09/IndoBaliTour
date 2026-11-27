@extends('layouts.admin')

@section('title', 'Keuangan Program')
@section('subtitle', 'Pilih kategori layanan untuk mengelola keuangan program, atau klik nama program untuk langsung melihat transaksinya')

@section('actions')
<a href="{{ route('admin.finance.programs.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50"><i class="fa-solid fa-layer-group"></i> Tambah Program</a>
<a href="{{ route('admin.finance.programs.index', ['record' => 1]) }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-red px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-red-700">
    <i class="fa-solid fa-plus text-xs"></i> Tambah Transaksi
</a>
@endsection

@section('content')
@php
    $categories = [
        ['type' => 'tour', 'title' => 'Paket Tour', 'description' => 'Paket wisata dan perjalanan', 'icon' => 'fa-map-location-dot', 'items' => $tourItems, 'url' => route('admin.finance.tours.index'), 'unit' => 'Paket Tour'],
        ['type' => 'activity', 'title' => 'Fun Activity', 'description' => 'Aktivitas, petualangan, dan watersport', 'icon' => 'fa-person-skiing-nordic', 'items' => $activityItems, 'url' => route('admin.finance.activities.index'), 'unit' => 'Aktivitas'],
        ['type' => 'transfer', 'title' => 'Transfer Service', 'description' => 'Antar-jemput bandara dan antar hotel', 'icon' => 'fa-plane-departure', 'items' => $transferItems, 'url' => route('admin.finance.transfers.index'), 'unit' => 'Rute'],
        ['type' => 'mobil', 'title' => 'Rental Mobil', 'description' => 'Sewa kendaraan dan armada wisata', 'icon' => 'fa-car', 'items' => $carItems, 'url' => route('admin.finance.cars.index'), 'unit' => 'Armada'],
    ];
@endphp

<div class="space-y-5">
    <nav aria-label="Navigasi keuangan" class="flex flex-wrap gap-2">
        <a href="{{ route('admin.finance.general') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50"><i class="fa-solid fa-arrow-left"></i> Keuangan Umum</a>
        <a href="{{ route('admin.finance.categories.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-red px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-red-700"><i class="fa-solid fa-tags"></i> Kelola Kategori Transaksi</a>
        <a href="{{ route('admin.finance.transactions') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50"><i class="fa-solid fa-clock-rotate-left"></i> Semua Transaksi</a>
        <a href="{{ route('admin.finance.receivables.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 shadow-sm hover:bg-gray-50"><i class="fa-solid fa-hand-holding-dollar"></i> Pending &amp; Piutang</a>
    </nav>

    @include('admin.finance.partials.cashbook-summary')

    <section aria-labelledby="program-category-heading" class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
        <div class="mb-5 flex items-start gap-3 border-b border-gray-100 pb-5">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-lg text-brand-red"><i class="fa-solid fa-layer-group"></i></div>
            <div>
                <h2 id="program-category-heading" class="text-base font-bold text-gray-900">Kategori Program Indo Bali Tour</h2>
                <p class="mt-1 text-xs leading-relaxed text-gray-500">Pilih kategori untuk melihat seluruh transaksi, atau klik nama program untuk langsung membuka rincian keuangannya.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @foreach($categories as $category)
                <article class="relative flex flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white transition-shadow hover:shadow-md">
                    <div class="h-1 bg-brand-red" aria-hidden="true"></div>
                    <div class="flex-1 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-red-50 text-brand-red"><i class="fa-solid {{ $category['icon'] }}"></i></div>
                                <h3 class="text-sm font-bold text-gray-900">{{ $category['title'] }}</h3>
                            </div>
                            <span class="shrink-0 rounded-full bg-red-50 px-2 py-1 text-[10px] font-semibold text-brand-red">{{ $category['items']->count() }} {{ $category['unit'] }}</span>
                        </div>
                        <p class="mt-3 text-xs text-gray-500">{{ $category['description'] }}</p>
                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @forelse($category['items']->take(5) as $item)
                                @php
                                    $programId = $category['type'] === 'transfer'
                                        ? 'transfer_' . $item->type . '_' . $item->id
                                        : $category['type'] . '_' . $item->id;
                                @endphp
                                <a href="{{ route('admin.finance.programs.index', ['type' => $category['type'], 'program' => $programId]) }}" title="Lihat transaksi {{ $item->title }}" class="max-w-full truncate rounded-lg border border-gray-200 bg-gray-50 px-2 py-1 text-[11px] font-medium text-gray-600 transition-colors hover:border-red-200 hover:bg-red-50 hover:text-brand-red focus-visible:outline-2 focus-visible:outline-brand-red">{{ $item->title }}</a>
                            @empty
                                <p class="py-2 text-xs italic text-gray-400">Belum ada program terdaftar.</p>
                            @endforelse
                            @if($category['items']->count() > 5)
                                <a href="{{ $category['url'] }}" class="rounded-lg border border-red-100 bg-red-50 px-2 py-1 text-[11px] font-semibold text-brand-red hover:bg-red-100">+{{ $category['items']->count() - 5 }} lainnya</a>
                            @endif
                        </div>
                    </div>
                    <a href="{{ $category['url'] }}" class="mx-5 flex items-center justify-between gap-2 border-t border-gray-100 py-4 text-xs font-bold text-brand-red transition-colors hover:text-red-700"><span>Buka Halaman Kategori</span><i class="fa-solid fa-arrow-right"></i></a>
                </article>
            @endforeach
        </div>
    </section>
</div>
@endsection
