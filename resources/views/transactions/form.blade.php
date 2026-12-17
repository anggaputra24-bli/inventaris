@php
    $isIn = $type === 'in';
    $stockMap = $items->mapWithKeys(fn ($i) => [$i->id => ['stock' => $i->stock, 'unit' => $i->unit]]);
    $dikoreksi = $dikoreksi ?? null;

    // Keterangan koreksi disusun di server, bukan diketik ulang oleh staf,
    // supaya rujukan ke transaksi aslinya selalu konsisten dan bisa ditelusuri.
    $catatanKoreksi = $dikoreksi
        ? "Koreksi transaksi #{$dikoreksi->id} ({$dikoreksi->typeLabel()} {$dikoreksi->quantity} {$dikoreksi->item->unit}, {$dikoreksi->date->translatedFormat('d M Y')})"
        : null;
@endphp

<x-app-layout>
    <x-slot name="title">{{ $dikoreksi ? 'Koreksi Transaksi' : 'Catat Transaksi' }}</x-slot>
    <x-slot name="header">
        <x-page-header :title="$dikoreksi ? 'Koreksi Transaksi' : 'Catat Transaksi'" />
    </x-slot>

    <div class="max-w-2xl">
        @if ($dikoreksi)
            <div class="anim-fade-up rounded-2xl border border-amber-200 bg-amber-50 p-4">
                <div class="flex items-start gap-3">
                    <x-icon name="undo" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                    <div class="text-sm">
                        <p class="font-semibold text-amber-900">Membatalkan transaksi #{{ $dikoreksi->id }}</p>
                        <p class="mt-1 text-amber-800">
                            {{ $dikoreksi->typeLabel() }} <span class="font-medium">{{ $dikoreksi->quantity }} {{ $dikoreksi->item->unit }}</span>
                            {{ $dikoreksi->item->name }} pada {{ $dikoreksi->date->translatedFormat('d M Y') }}.
                        </p>
                        <p class="mt-2 text-xs text-amber-700">
                            Riwayat tidak pernah dihapus. Yang dicatat adalah transaksi
                            <span class="font-semibold">{{ $isIn ? 'masuk' : 'keluar' }}</span> sebagai lawannya,
                            sehingga stok kembali seperti semula dan kedua catatan tetap terlihat.
                        </p>
                    </div>
                </div>
            </div>
        @else
        <div class="anim-fade-up grid grid-cols-2 gap-2 rounded-2xl bg-slate-100 p-1.5 text-sm font-medium">
            <a href="{{ route('transactions.create', ['type' => 'in', 'item' => old('item_id', $selectedItem)]) }}"
               @class(['flex items-center justify-center gap-2 rounded-xl py-2.5 transition', 'bg-emerald-500 text-white shadow' => $isIn, 'text-slate-500 hover:bg-white/70 hover:text-slate-700' => ! $isIn])>
                <x-icon name="in" class="h-4 w-4" /> Barang Masuk
            </a>
            <a href="{{ route('transactions.create', ['type' => 'out', 'item' => old('item_id', $selectedItem)]) }}"
               @class(['flex items-center justify-center gap-2 rounded-xl py-2.5 transition', 'bg-orange-500 text-white shadow' => ! $isIn, 'text-slate-500 hover:bg-white/70 hover:text-slate-700' => $isIn])>
                <x-icon name="out" class="h-4 w-4" /> Barang Keluar
            </a>
        </div>
        @endif

        <form method="POST" action="{{ route('transactions.store') }}" class="mt-8 space-y-5"
              x-data="{ stocks: @js($stockMap), itemId: '{{ old('item_id', $selectedItem) }}', qty: '{{ old('quantity', $dikoreksi?->quantity) }}' }"
              data-stagger="60">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">

            <div>
                <x-input-label for="item_id" value="Barang" />
                <select id="item_id" name="item_id" x-model="itemId" class="field" required autofocus>
                    <option value="">Pilih barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected(old('item_id', $selectedItem) == $item->id)>{{ $item->code }} · {{ $item->name }}</option>
                    @endforeach
                </select>
                <div class="mt-2 inline-flex items-center gap-2 rounded-full bg-brand-50 px-3 py-1 text-xs text-brand-700" x-show="stocks[itemId]" x-cloak
                     x-transition:enter="transition ease-out duration-[260ms]"
                     x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                     x-transition:leave="transition ease-in duration-[180ms]"
                     x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
                    <x-icon name="cube" class="h-3.5 w-3.5" /> Stok saat ini: <span class="font-semibold" x-text="stocks[itemId]?.stock + ' ' + stocks[itemId]?.unit"></span>
                </div>
                <x-input-error :messages="$errors->get('item_id')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="quantity" value="Jumlah" />
                    <x-text-input id="quantity" name="quantity" type="number" min="1" x-model="qty" required />
                    @unless ($isIn)
                        <p class="mt-2 text-sm text-red-600" x-show="stocks[itemId] && Number(qty) > stocks[itemId].stock" x-cloak
                           x-transition:enter="transition ease-out duration-[260ms]"
                           x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                           x-transition:leave="transition ease-in duration-[180ms]"
                           x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">Melebihi stok yang tersedia.</p>
                    @endunless
                    <x-input-error :messages="$errors->get('quantity')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="date" value="Tanggal" />
                    <x-text-input id="date" name="date" type="date" max="{{ now()->toDateString() }}" :value="old('date', now()->toDateString())" required />
                    <x-input-error :messages="$errors->get('date')" class="mt-2" />
                </div>
            </div>

            <div>
                {{-- Di mode koreksi petunjuk "mis. pembelian dari supplier" jadi
                     menyesatkan, karena keterangannya sudah terisi rujukan koreksi. --}}
                <x-input-label for="note" :value="$dikoreksi
                    ? 'Keterangan koreksi'
                    : ($isIn ? 'Keterangan (mis. pembelian dari supplier, no. faktur)' : 'Keterangan (mis. dipakai divisi apa, untuk siapa)')" />
                <x-text-input id="note" name="note" :value="old('note', $catatanKoreksi)" />
                <x-input-error :messages="$errors->get('note')" class="mt-2" />
            </div>

            <div class="flex items-center gap-3 border-t border-slate-100 pt-6">
                <button type="submit" class="{{ $isIn ? 'btn-in' : 'btn-out' }}">
                    {{ $dikoreksi ? 'Simpan koreksi' : 'Simpan barang '.($isIn ? 'masuk' : 'keluar') }}
                </button>
                <a href="{{ url()->previous() }}" class="btn-ghost">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
