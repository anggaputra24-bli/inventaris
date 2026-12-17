<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>{{ $judul }}</title>@include('reports._style')</head>
<body>
    <div class="kop">
        <div class="nama-app">{{ config('app.name') }}</div>
        <div class="judul">{{ $judul }}</div>
        <div class="meta">
            {{ implode(' · ', $keterangan) }}<br>
            Dicetak {{ $dicetakPada->translatedFormat('d F Y, H:i') }} WIB oleh {{ $dicetakOleh }}
        </div>
    </div>

    <table class="ringkasan" width="100%"><tr>
        <td width="33%"><span class="label">Jenis barang</span><span class="angka">{{ number_format($items->count(), 0, ',', '.') }}</span></td>
        <td width="4%"></td>
        <td width="30%"><span class="label">Total stok</span><span class="angka">{{ number_format($totalStok, 0, ',', '.') }}</span></td>
        <td width="4%"></td>
        <td width="29%"><span class="label">Stok menipis</span><span class="angka">{{ number_format($jumlahMenipis, 0, ',', '.') }}</span></td>
    </tr></table>

    <table class="data">
        <thead>
            <tr>
                <th width="18%">Kode / Nama</th><th width="14%">Kategori</th><th width="15%">Lokasi</th>
                <th width="11%" class="kanan">Stok</th><th width="11%" class="kanan">Minimum</th>
                <th width="10%" class="tengah">Status</th><th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                @php $menipis = $item->stock <= $item->min_stock; @endphp
                <tr>
                    <td>{{ $item->name }}<br><span class="kode">{{ $item->code }}</span></td>
                    <td>{{ $item->category->name }}</td>
                    <td>{{ $item->location ?: '-' }}</td>
                    <td class="kanan @if ($menipis) menipis @endif">{{ $item->stock }} {{ $item->unit }}</td>
                    <td class="kanan">{{ $item->min_stock }} {{ $item->unit }}</td>
                    <td class="tengah @if ($menipis) menipis @endif">{{ $menipis ? 'Menipis' : 'Aman' }}</td>
                    <td>{{ $item->description ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="kosong">Tidak ada barang yang cocok dengan filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="kaki">
        {{ config('app.name') }} — {{ $judul }}
        <span class="kanan-bawah">Halaman <span class="pagenum"></span></span>
    </div>
    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_text(530, 812, "{PAGE_NUM} / {PAGE_COUNT}", null, 7, [0.58, 0.64, 0.72]);
        }
    </script>
</body>
</html>
