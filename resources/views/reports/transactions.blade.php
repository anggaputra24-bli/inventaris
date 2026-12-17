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
        <td width="32%"><span class="label">Jumlah transaksi</span><span class="angka">{{ number_format($transactions->count(), 0, ',', '.') }}</span></td>
        <td width="2%"></td>
        <td width="32%"><span class="label">Total barang masuk</span><span class="angka">+{{ number_format($totalMasuk, 0, ',', '.') }}</span></td>
        <td width="2%"></td>
        <td width="32%"><span class="label">Total barang keluar</span><span class="angka">&minus;{{ number_format($totalKeluar, 0, ',', '.') }}</span></td>
    </tr></table>

    <table class="data">
        <thead>
            <tr>
                <th width="10%">Tanggal</th><th width="24%">Kode / Nama Barang</th>
                <th width="9%" class="tengah">Jenis</th><th width="10%" class="kanan">Jumlah</th>
                <th width="17%">Dicatat Oleh</th><th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $trx)
                <tr>
                    <td>{{ $trx->date->translatedFormat('d M Y') }}</td>
                    <td>{{ $trx->item->name }}<br><span class="kode">{{ $trx->item->code }}</span></td>
                    <td class="tengah {{ $trx->type === 'in' ? 'masuk' : 'keluar' }}">{{ $trx->typeLabel() }}</td>
                    <td class="kanan {{ $trx->type === 'in' ? 'masuk' : 'keluar' }}">
                        {{ $trx->type === 'in' ? '+' : '−' }}{{ $trx->quantity }} {{ $trx->item->unit }}
                    </td>
                    <td>{{ $trx->user->name }}</td>
                    <td>{{ $trx->note ?: '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="kosong">Tidak ada transaksi yang cocok dengan filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="kaki">{{ config('app.name') }} — {{ $judul }}</div>
    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_text(760, 565, "{PAGE_NUM} / {PAGE_COUNT}", null, 7, [0.58, 0.64, 0.72]);
        }
    </script>
</body>
</html>
