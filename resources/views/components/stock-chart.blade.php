@props(['movement'])

@php
    /**
     * Grafik pergerakan stok: barang masuk vs keluar per hari, 14 hari terakhir.
     *
     * Bentuk: grouped column. Satu sumbu Y saja (keduanya mengukur hal yang sama,
     * yaitu jumlah barang), jadi tidak ada sumbu ganda yang bisa mengarang korelasi.
     *
     * Warna: emerald untuk masuk, orange untuk keluar - sama persis dengan yang
     * sudah dipakai badge dan tombol di seluruh aplikasi, jadi pembaca tidak perlu
     * belajar kode warna baru. Pasangan ini lolos validasi colorblind
     * (deutan dE 11.5, normal dE 28.4), tetapi kontrasnya terhadap latar putih di
     * bawah 3:1 - karena itu di bawah grafik ada "table view" berisi angka
     * lengkap, supaya nilainya tidak pernah hanya bergantung pada warna.
     */
    $puncak = collect($movement)->flatMap(fn ($d) => [$d['masuk'], $d['keluar']])->max() ?: 0;
    $adaData = $puncak > 0;

    /*
     * Sumbu Y: jarak antar-tick harus bilangan bulat yang "enak" (1/2/5/10 x 10^n)
     * supaya labelnya bukan 7,5 atau 22,5. Jumlah tick dibiarkan 4 ATAU 5, lalu
     * dipilih yang paling pas: dengan 4 tick saja, puncak 47 akan memaksa batas
     * 80 dan separuh bidang grafik terbuang percuma.
     */
    $langkah = 1; $jumlahTick = 4;
    if ($puncak > 0) {
        $terbaik = null;
        foreach ([4, 5] as $n) {
            $magnitudo = max(1, 10 ** floor(log10(max($puncak / $n, 1))));
            foreach ([1, 2, 5, 10] as $faktor) {
                $kandidat = (int) ($faktor * $magnitudo);
                if ($kandidat * $n >= $puncak && ($terbaik === null || $kandidat * $n < $terbaik[0])) {
                    $terbaik = [$kandidat * $n, $kandidat, $n];
                }
            }
        }
        [$abaikan, $langkah, $jumlahTick] = $terbaik;
    }
    $batas = $langkah * $jumlahTick;
    $ticks = range(0, $jumlahTick);

    // Geometri dalam satuan viewBox; SVG-nya sendiri menskala mengikuti lebar induk.
    $vbW = 840; $vbH = 232;
    $kiri = 44; $kanan = 10; $atas = 14; $tinggiPlot = 170;
    $dasar = $atas + $tinggiPlot;
    $lebarPlot = $vbW - $kiri - $kanan;
    $jumlahSlot = max(count($movement), 1);
    $slot = $lebarPlot / $jumlahSlot;
    $lebarBatang = min(24, max(6, ($slot - 14) / 2));   // <=24px, sisakan udara
    $jarak = 2;                                          // surface gap antar batang
    $offset = ($slot - ($lebarBatang * 2 + $jarak)) / 2;

    // Batang: ujung data membulat 4px, siku di baseline.
    $batang = function (float $x, float $nilai) use ($dasar, $tinggiPlot, $batas, $lebarBatang) {
        if ($nilai <= 0) return null;
        $h = max(2, $nilai / $batas * $tinggiPlot);
        $y = $dasar - $h;
        $r = min(4, $h / 2, $lebarBatang / 2);
        $x2 = $x + $lebarBatang;
        return "M{$x},{$dasar} L{$x}," . ($y + $r) . " Q{$x},{$y} " . ($x + $r) . ",{$y}"
             . " L" . ($x2 - $r) . ",{$y} Q{$x2},{$y} {$x2}," . ($y + $r) . " L{$x2},{$dasar} Z";
    };

@endphp

<div class="panel p-5 sm:p-6" data-reveal>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="section-title">Pergerakan Stok</h2>
            <p class="mt-1 text-xs text-slate-400">Jumlah barang masuk dan keluar, 14 hari terakhir</p>
        </div>

        {{-- Legenda: wajib untuk 2 seri, supaya identitas tidak hanya lewat warna. --}}
        <div class="flex items-center gap-4 text-xs text-slate-500">
            <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Masuk</span>
            <span class="flex items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-orange-500"></span>Keluar</span>
        </div>
    </div>

    @if (! $adaData)
        <p class="py-12 text-center text-sm text-slate-400">Belum ada transaksi dalam 14 hari terakhir.</p>
    @else
        <div class="relative mt-5" x-data="{ aktif: null }">
            <svg viewBox="0 0 {{ $vbW }} {{ $vbH }}" class="w-full" role="img"
                 aria-label="Grafik batang barang masuk dan keluar per hari selama 14 hari terakhir. Angka lengkapnya ada di tabel di bawah grafik.">
                {{-- Gridline: hairline solid, satu langkah dari warna permukaan --}}
                @foreach ($ticks as $t)
                    @php $y = $dasar - ($t / $jumlahTick) * $tinggiPlot; @endphp
                    <line x1="{{ $kiri }}" y1="{{ $y }}" x2="{{ $vbW - $kanan }}" y2="{{ $y }}"
                          stroke="#e2e8f0" stroke-width="1" />
                    <text x="{{ $kiri - 8 }}" y="{{ $y + 3.5 }}" text-anchor="end"
                          font-size="10" fill="#94a3b8" style="font-variant-numeric: tabular-nums">{{ $t * $langkah }}</text>
                @endforeach

                @foreach ($movement as $i => $hari)
                    @php
                        $xSlot = $kiri + $i * $slot;
                        $xMasuk = $xSlot + $offset;
                        $xKeluar = $xMasuk + $lebarBatang + $jarak;
                        $pMasuk = $batang($xMasuk, $hari['masuk']);
                        $pKeluar = $batang($xKeluar, $hari['keluar']);
                    @endphp

                    @if ($pMasuk)<path d="{{ $pMasuk }}" fill="#10b981" :opacity="aktif === null || aktif === {{ $i }} ? 1 : 0.35" style="transition: opacity 180ms" />@endif
                    @if ($pKeluar)<path d="{{ $pKeluar }}" fill="#f97316" :opacity="aktif === null || aktif === {{ $i }} ? 1 : 0.35" style="transition: opacity 180ms" />@endif

                    {{-- Label sumbu X selang-seling, dihitung dari kanan supaya hari
                         terakhir pasti berlabel tanpa menempel ke label sebelumnya. --}}
                    @if ((count($movement) - 1 - $i) % 2 === 0)
                        <text x="{{ $xSlot + $slot / 2 }}" y="{{ $dasar + 18 }}" text-anchor="middle"
                              font-size="10" fill="#94a3b8">{{ $hari['tanggal']->translatedFormat('d M') }}</text>
                    @endif
                @endforeach

                {{-- Garis dasar --}}
                <line x1="{{ $kiri }}" y1="{{ $dasar }}" x2="{{ $vbW - $kanan }}" y2="{{ $dasar }}" stroke="#cbd5e1" stroke-width="1" />
            </svg>

            {{-- Lapisan hover berbasis HTML: satu kolom per hari, selebar slot penuh
                 supaya target sentuhnya lega (jauh di atas 24px), bukan sebesar batangnya. --}}
            <div class="absolute flex" aria-hidden="true"
                 style="left: {{ $kiri / $vbW * 100 }}%; right: {{ $kanan / $vbW * 100 }}%; top: 0; height: {{ $dasar / $vbH * 100 }}%;">
                @foreach ($movement as $i => $hari)
                    <div class="group relative flex-1" @mouseenter="aktif = {{ $i }}" @mouseleave="aktif = null">
                        <div x-show="aktif === {{ $i }}" x-cloak
                             x-transition:enter="transition ease-out duration-[180ms]"
                             x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                             class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-2 w-max -translate-x-1/2 rounded-xl bg-slate-800 px-3 py-2 text-xs text-white shadow-lg">
                            <div class="font-medium">{{ $hari['tanggal']->translatedFormat('d M Y') }}</div>
                            <div class="mt-1 flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-emerald-400"></span>Masuk <span class="ms-auto ps-3 font-semibold">{{ $hari['masuk'] }}</span></div>
                            <div class="flex items-center gap-2"><span class="h-2 w-2 rounded-full bg-orange-400"></span>Keluar <span class="ms-auto ps-3 font-semibold">{{ $hari['keluar'] }}</span></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Table view: angka lengkap tanpa bergantung warna sama sekali.
             Ini juga yang memenuhi syarat "relief" karena kontras warna seri
             terhadap latar putih di bawah 3:1. --}}
        <details class="group mt-5">
            <summary class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-medium text-slate-500 transition hover:text-brand-600">
                <x-icon name="chevron-right" class="h-3.5 w-3.5 transition group-open:rotate-90" />
                Lihat angkanya
            </summary>
            <div class="mt-3 overflow-x-auto">
                <table class="data-table">
                    <thead><tr><th>Tanggal</th><th class="!text-right">Masuk</th><th class="!text-right">Keluar</th><th class="!text-right">Selisih</th></tr></thead>
                    <tbody>
                        @foreach ($movement as $hari)
                            @if ($hari['masuk'] || $hari['keluar'])
                                @php $selisih = $hari['masuk'] - $hari['keluar']; @endphp
                                <tr>
                                    <td>{{ $hari['tanggal']->translatedFormat('d M Y') }}</td>
                                    <td class="text-right">{{ $hari['masuk'] }}</td>
                                    <td class="text-right">{{ $hari['keluar'] }}</td>
                                    <td class="text-right font-medium {{ $selisih < 0 ? 'text-orange-600' : ($selisih > 0 ? 'text-emerald-600' : '') }}">
                                        {{ $selisih > 0 ? '+' : ($selisih < 0 ? '−' : '') }}{{ abs($selisih) }}
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
    @endif
</div>
