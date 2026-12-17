<x-app-layout>
    <x-slot name="title">Dashboard</x-slot>
    <x-slot name="header">
        <x-page-header title="Dashboard" icon="plus" :icon-href="route('transactions.create')">
            <a href="{{ route('transactions.create', ['type' => 'in']) }}" class="btn-soft !text-emerald-700 !bg-emerald-50 hover:!bg-emerald-100"><x-icon name="in" class="h-4 w-4" /> Barang masuk</a>
            <a href="{{ route('transactions.create', ['type' => 'out']) }}" class="btn-soft !text-orange-700 !bg-orange-50 hover:!bg-orange-100"><x-icon name="out" class="h-4 w-4" /> Barang keluar</a>
            <a href="{{ route('items.index') }}" class="icon-btn" title="Semua barang"><x-icon name="grid" /></a>
        </x-page-header>
    </x-slot>

    {{-- ===== Akses cepat ===== --}}
    <div class="flex items-center justify-between" data-reveal>
        <h2 class="section-title">Akses Cepat</h2>
        <a href="{{ route('items.index') }}" class="text-slate-700 transition hover:translate-x-0.5 hover:text-brand-600" title="Lihat semua barang"><x-icon name="chevron-right" class="h-5 w-5" /></a>
    </div>

    {{-- Stagger: kartu akses cepat muncul berurutan, bukan serentak. --}}
    <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4" data-stagger="80">
        @foreach ($quickCategories as $i => $category)
            @php $active = $i === 0; @endphp
            <x-folder-card :href="route('items.index', ['category' => $category->id])" :active="$active">
                <span @class(['text-[10px] font-semibold uppercase tracking-[0.14em]', 'text-white/70' => $active, 'text-slate-400' => ! $active])>Isi kategori</span>
                <div class="mt-2 flex -space-x-2">
                    @foreach ($category->items as $item)
                        <x-avatar :name="$item->name" size="md" @class(['ring-brand-600' => $active, 'ring-slate-100' => ! $active]) />
                    @endforeach
                    @if ($category->items_count > 4)
                        <span @class(['inline-flex h-9 w-9 items-center justify-center rounded-full text-[11px] font-semibold ring-2', 'bg-white/20 ring-brand-600' => $active, 'bg-white text-slate-500 ring-slate-100' => ! $active])>+{{ $category->items_count - 4 }}</span>
                    @endif
                </div>
                <div class="mt-auto pt-4">
                    <span @class(['text-[10px] font-semibold uppercase tracking-[0.14em]', 'text-white/70' => $active, 'text-slate-400' => ! $active])>Kategori · {{ $category->items_count }} barang</span>
                    <div @class(['text-sm font-semibold', 'text-white' => $active, 'text-brand-600' => ! $active])>{{ $category->name }}</div>
                </div>
            </x-folder-card>
        @endforeach

        {{-- Kartu ringkasan stok menipis, mirip kartu dokumen di referensi --}}
        <a href="{{ route('items.index', ['low' => 1]) }}" class="card-lift group mt-3 flex min-h-[8.5rem] flex-col rounded-2xl bg-slate-100 p-5 transition-colors hover:bg-brand-50">
            <div class="flex items-start justify-between gap-3">
                <div class="flex gap-3 border-l-2 border-brand-600 pl-3">
                    <x-icon name="warning" class="h-5 w-5 shrink-0 text-brand-600" />
                    <div class="text-sm font-semibold leading-snug text-brand-600">
                        <span data-countup="{{ $lowStockItems->count() }}">{{ $lowStockItems->count() }}</span> barang<br>stok menipis
                    </div>
                </div>
                @if ($lowStockItems->isNotEmpty())
                    <x-avatar :name="$lowStockItems->first()->name" size="md" class="ring-slate-100" />
                @endif
            </div>
            <div class="mt-auto pt-4">
                <span class="eyebrow !text-[10px]">Transaksi terakhir</span>
                <div class="text-sm font-medium text-slate-500">{{ $lastTransaction?->created_at->translatedFormat('d M Y · H:i') ?? '-' }}</div>
            </div>
        </a>
    </div>

    {{-- ===== Grafik pergerakan stok ===== --}}
    <div class="mt-12">
        <x-stock-chart :movement="$movement" />
    </div>

    {{-- ===== Barang stok menipis ===== --}}
    @if ($lowStockItems->isNotEmpty())
        <h2 class="section-title mt-12" data-reveal>Perlu Diisi Ulang</h2>
        <div class="relative mt-4 overflow-x-auto" data-loading-target>
            <table class="data-table">
                <thead><tr><th>Nama barang</th><th>Kategori</th><th>Lokasi</th><th class="!text-right">Stok</th><th class="!text-right">Minimum</th><th></th></tr></thead>
                <tbody data-stagger="35">
                    @foreach ($lowStockItems as $item)
                        <tr>
                            <td>
                                <a href="{{ route('items.show', $item) }}" class="flex items-center gap-3 font-medium text-slate-700 hover:text-brand-600">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-red-50 text-red-500"><x-icon name="cube" class="h-4 w-4" /></span>
                                    {{ $item->name }}
                                </a>
                            </td>
                            <td>{{ $item->category->name }}</td>
                            <td>{{ $item->location ?: '-' }}</td>
                            <td class="text-right font-semibold !text-red-600">{{ $item->stock }} {{ $item->unit }}</td>
                            <td class="text-right">{{ $item->min_stock }} {{ $item->unit }}</td>
                            <td class="text-right">
                                <a href="{{ route('transactions.create', ['type' => 'in', 'item' => $item->id]) }}" class="text-xs font-medium text-brand-600 transition hover:underline">Isi stok</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    {{-- ===== Transaksi terbaru ===== --}}
    <div class="mt-12 flex items-center justify-between" data-reveal>
        <h2 class="section-title">Transaksi Terbaru</h2>
        <a href="{{ route('transactions.index') }}" class="text-sm font-medium text-brand-600 transition hover:underline">Lihat semua</a>
    </div>
    <div class="relative mt-4 overflow-x-auto" data-loading-target>
        <table class="data-table">
            <thead><tr><th>Nama barang</th><th>Dicatat oleh</th><th>Tanggal</th><th>Jenis</th><th class="!text-right">Jumlah</th></tr></thead>
            <tbody data-stagger="35">
                @forelse ($recentTransactions as $trx)
                    <tr>
                        <td>
                            <a href="{{ route('items.show', $trx->item) }}" class="flex items-center gap-3 font-medium text-slate-700 hover:text-brand-600">
                                <span @class(['flex h-7 w-7 items-center justify-center rounded-lg', 'bg-emerald-50 text-emerald-600' => $trx->type === 'in', 'bg-orange-50 text-orange-600' => $trx->type === 'out'])>
                                    <x-icon :name="$trx->type" class="h-4 w-4" />
                                </span>
                                {{ $trx->item->name }}
                            </a>
                        </td>
                        <td><span class="flex items-center gap-2"><x-avatar :name="$trx->user->name" size="sm" /> {{ $trx->user->name }}</span></td>
                        <td class="whitespace-nowrap">{{ $trx->date->translatedFormat('d M Y') }}</td>
                        <td><x-trx-badge :type="$trx->type" /></td>
                        <td class="text-right whitespace-nowrap font-medium">{{ $trx->type === 'in' ? '+' : '−' }}{{ $trx->quantity }} {{ $trx->item->unit }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-10 text-center text-slate-400">Belum ada transaksi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
