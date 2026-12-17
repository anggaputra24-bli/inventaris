<x-app-layout>
    <x-slot name="title">Transaksi</x-slot>
    <x-slot name="header">
        <x-page-header title="Riwayat Transaksi" icon="plus" :icon-href="route('transactions.create')">
            <a href="{{ route('transactions.create', ['type' => 'in']) }}" class="btn-in"><x-icon name="in" class="h-4 w-4" /> Barang masuk</a>
            <a href="{{ route('transactions.create', ['type' => 'out']) }}" class="btn-out"><x-icon name="out" class="h-4 w-4" /> Barang keluar</a>
            <x-export-menu :route="route('reports.transactions')" :params="request()->only('type', 'item', 'from', 'to')" />
        </x-page-header>
    </x-slot>

    <form method="GET" class="flex flex-wrap items-end gap-3" data-stagger="55" data-loading-form>
        <div class="min-w-[220px] grow">
            <span class="eyebrow">Barang</span>
            <select name="item" class="field mt-1.5">
                <option value="">Semua barang</option>
                @foreach ($items as $item)
                    <option value="{{ $item->id }}" @selected(request('item') == $item->id)>{{ $item->code }} · {{ $item->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <span class="eyebrow">Jenis</span>
            <select name="type" class="field mt-1.5 pr-10">
                <option value="">Semua</option>
                <option value="in" @selected(request('type') === 'in')>Masuk</option>
                <option value="out" @selected(request('type') === 'out')>Keluar</option>
            </select>
        </div>
        <div>
            <span class="eyebrow">Dari tanggal</span>
            <input type="date" name="from" value="{{ request('from') }}" class="field mt-1.5">
        </div>
        <div>
            <span class="eyebrow">Sampai tanggal</span>
            <input type="date" name="to" value="{{ request('to') }}" class="field mt-1.5">
        </div>
        <button class="btn-primary">Terapkan</button>
        @if (request()->hasAny(['item', 'type', 'from', 'to']))
            <a href="{{ route('transactions.index') }}" class="btn-ghost">Reset</a>
        @endif
    </form>

    <h2 class="section-title mt-10" data-reveal>Semua Transaksi <span class="text-slate-400">(<span data-countup="{{ $transactions->total() }}">{{ $transactions->total() }}</span>)</span></h2>
    <div class="relative mt-4 overflow-x-auto" data-loading-target>
        <table class="data-table">
            <thead><tr><th>Nama barang</th><th>Dicatat oleh</th><th>Tanggal</th><th>Jenis</th><th class="!text-right">Jumlah</th><th>Keterangan</th><th></th></tr></thead>
            <tbody data-stagger="30">
                @forelse ($transactions as $trx)
                    <tr>
                        <td>
                            <a href="{{ route('items.show', $trx->item) }}" class="group flex items-center gap-3">
                                <span @class(['flex h-8 w-8 shrink-0 items-center justify-center rounded-lg', 'bg-emerald-50 text-emerald-600' => $trx->type === 'in', 'bg-orange-50 text-orange-600' => $trx->type === 'out'])>
                                    <x-icon :name="$trx->type" class="h-4 w-4" />
                                </span>
                                <span>
                                    <span class="block font-medium text-slate-700 transition-colors group-hover:text-brand-600">{{ $trx->item->name }}</span>
                                    <span class="block font-mono text-[11px] text-slate-400">{{ $trx->item->code }}</span>
                                </span>
                            </a>
                        </td>
                        <td><span class="flex items-center gap-2 whitespace-nowrap"><x-avatar :name="$trx->user->name" size="sm" /> {{ $trx->user->name }}</span></td>
                        <td class="whitespace-nowrap">{{ $trx->date->translatedFormat('d M Y') }}</td>
                        <td><x-trx-badge :type="$trx->type" /></td>
                        <td class="whitespace-nowrap text-right font-medium">{{ $trx->type === 'in' ? '+' : '−' }}{{ $trx->quantity }} {{ $trx->item->unit }}</td>
                        <td class="!whitespace-normal min-w-[12rem] text-slate-400">{{ $trx->note ?: '-' }}</td>
                        <td class="text-right">
                            {{-- Riwayat tidak bisa diedit/dihapus. Koreksi = mencatat lawannya. --}}
                            <a href="{{ route('transactions.create', ['koreksi' => $trx->id]) }}"
                               class="inline-flex rounded-lg p-1.5 text-slate-400 transition hover:scale-110 hover:bg-white hover:text-brand-600"
                               title="Koreksi: catat transaksi kebalikannya">
                                <x-icon name="undo" class="h-4 w-4" />
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-slate-400">Tidak ada transaksi yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6" data-reveal>{{ $transactions->links() }}</div>
</x-app-layout>
