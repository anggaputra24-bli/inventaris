<x-app-layout>
    <x-slot name="title">{{ $item->name }}</x-slot>
    <x-slot name="header">
        <x-page-header :title="$item->name">
            <a href="{{ route('transactions.create', ['type' => 'in', 'item' => $item->id]) }}" class="btn-in"><x-icon name="in" class="h-4 w-4" /> Barang masuk</a>
            <a href="{{ route('transactions.create', ['type' => 'out', 'item' => $item->id]) }}" class="btn-out"><x-icon name="out" class="h-4 w-4" /> Barang keluar</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('items.edit', $item) }}" class="icon-btn" title="Edit barang"><x-icon name="pencil" /></a>
                <form method="POST" action="{{ route('items.destroy', $item) }}" onsubmit="return confirm('Hapus barang {{ $item->name }}?')">
                    @csrf @method('DELETE')
                    <button class="icon-btn hover:!bg-red-50 hover:!text-red-600" title="Hapus barang"><x-icon name="trash" /></button>
                </form>
            @endif
        </x-page-header>
    </x-slot>

    @php $low = $item->stock <= $item->min_stock; @endphp

    <div class="grid grid-cols-1 gap-8 xl:grid-cols-3">
        <div class="anim-fade-up">
            <div class="relative pt-3">
                <span class="absolute left-0 top-0 h-6 w-[45%] rounded-t-2xl bg-brand-600 [clip-path:polygon(0_0,82%_0,100%_100%,0_100%)]"></span>
                <div class="relative rounded-2xl rounded-tl-none bg-brand-600 p-6 text-white shadow-xl shadow-brand-600/30">
                    <span class="text-[10px] font-semibold uppercase tracking-[0.14em] text-white/70">Stok saat ini</span>
                    <div class="mt-1 text-5xl font-semibold"><span data-countup="{{ $item->stock }}">{{ $item->stock }}</span> <span class="text-lg font-normal text-white/80">{{ $item->unit }}</span></div>
                    @if ($low)
                        <div class="anim-fade-scale anim-delay-3 mt-3 inline-flex items-center gap-2 rounded-full bg-amber-300 px-3 py-1 text-xs font-medium text-amber-900">
                            <x-icon name="warning" class="h-4 w-4" /> Di bawah batas minimum
                        </div>
                    @endif
                    @php $stockPct = min(100, $item->min_stock ? round($item->stock / ($item->min_stock * 3) * 100) : 100); @endphp
                    <div class="mt-6 h-1.5 overflow-hidden rounded-full bg-white/25">
                        <div class="bar-fill h-1.5 rounded-full {{ $low ? 'bg-amber-300' : 'bg-white' }}" style="width: {{ $stockPct }}%" data-bar="{{ $stockPct }}"></div>
                    </div>
                    <div class="mt-1.5 text-[11px] text-white/70">Minimum {{ $item->min_stock }} {{ $item->unit }}</div>
                </div>
            </div>

            <dl class="mt-6 space-y-4 rounded-2xl bg-slate-50 p-6 text-sm" data-stagger="60">
                <div class="flex justify-between gap-4"><dt class="eyebrow">Kode</dt><dd class="font-mono text-slate-700">{{ $item->code }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="eyebrow">Kategori</dt><dd class="font-medium text-brand-600">{{ $item->category->name }}</dd></div>
                <div class="flex justify-between gap-4"><dt class="eyebrow">Lokasi</dt><dd class="text-slate-700">{{ $item->location ?: '-' }}</dd></div>
                @if ($item->description)
                    <div><dt class="eyebrow">Keterangan</dt><dd class="mt-1 text-slate-600">{{ $item->description }}</dd></div>
                @endif
            </dl>
        </div>

        <div class="xl:col-span-2">
            <div class="flex items-center justify-between" data-reveal>
                <h2 class="section-title">Riwayat Transaksi</h2>
                <a href="{{ route('transactions.index', ['item' => $item->id]) }}" class="text-sm font-medium text-brand-600 transition hover:underline">Lihat semua</a>
            </div>
            <div class="relative mt-4 overflow-x-auto" data-loading-target>
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th>Jenis</th><th class="!text-right">Jumlah</th><th>Oleh</th><th>Keterangan</th><th></th></tr></thead>
                    <tbody data-stagger="30">
                        @forelse ($transactions as $trx)
                            <tr>
                                <td class="whitespace-nowrap">{{ $trx->date->translatedFormat('d M Y') }}</td>
                                <td><x-trx-badge :type="$trx->type" /></td>
                                <td class="text-right font-medium">{{ $trx->type === 'in' ? '+' : '−' }}{{ $trx->quantity }}</td>
                                <td><span class="flex items-center gap-2"><x-avatar :name="$trx->user->name" size="sm" /> {{ $trx->user->name }}</span></td>
                                <td class="!whitespace-normal min-w-[12rem] text-slate-400">{{ $trx->note ?: '-' }}</td>
                                <td class="text-right">
                                    <a href="{{ route('transactions.create', ['koreksi' => $trx->id]) }}"
                                       class="inline-flex rounded-lg p-1.5 text-slate-400 transition hover:scale-110 hover:bg-white hover:text-brand-600"
                                       title="Koreksi: catat transaksi kebalikannya">
                                        <x-icon name="undo" class="h-4 w-4" />
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-10 text-center text-slate-400">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-6" data-reveal>{{ $transactions->links() }}</div>
        </div>
    </div>
</x-app-layout>
