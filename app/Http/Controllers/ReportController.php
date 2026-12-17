<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export daftar barang & riwayat transaksi ke CSV (Excel) dan PDF.
 *
 * Filter yang dipakai sama persis dengan yang ada di halaman daftar — keduanya
 * lewat scopeFilter di model — jadi "export" selalu berarti "apa yang sedang
 * saya lihat", bukan hasil query lain yang kebetulan mirip.
 *
 * Catatan format: yang dihasilkan CSV, bukan .xlsx. PhpSpreadsheet butuh
 * ekstensi PHP `zip` yang di lingkungan ini tidak aktif. CSV dibuka langsung
 * oleh Excel, tidak menambah dependency, dan di-stream sehingga aman untuk
 * data besar. BOM UTF-8 disisipkan supaya huruf beraksen tidak rusak di Excel.
 */
class ReportController extends Controller
{
    private const BOM = "\xEF\xBB\xBF";

    /* ---------------------------------------------------------------- *
     *  Barang
     * ---------------------------------------------------------------- */

    public function items(Request $request): Response|StreamedResponse
    {
        $format = $this->format($request);
        $filters = $request->only('q', 'category', 'low');

        $items = Item::with('category')->filter($filters)->orderBy('code')->get();

        $judul = 'Daftar Barang';
        $keterangan = $this->keteranganFilterBarang($request);
        $nama = $this->namaBerkas('daftar-barang', $format);

        if ($format === 'csv') {
            return $this->csv($nama, [
                'Kode', 'Nama Barang', 'Kategori', 'Satuan', 'Stok', 'Stok Minimum', 'Status', 'Lokasi', 'Keterangan',
            ], $items->map(fn (Item $i) => [
                $i->code,
                $i->name,
                $i->category->name,
                $i->unit,
                $i->stock,
                $i->min_stock,
                $i->stock <= $i->min_stock ? 'Menipis' : 'Aman',
                $i->location ?: '-',
                $i->description ?: '-',
            ]));
        }

        return Pdf::loadView('reports.items', [
            'items' => $items,
            'judul' => $judul,
            'keterangan' => $keterangan,
            'dicetakOleh' => $request->user()->name,
            'dicetakPada' => Carbon::now(),
            'totalStok' => (int) $items->sum('stock'),
            'jumlahMenipis' => $items->filter(fn (Item $i) => $i->stock <= $i->min_stock)->count(),
        ])->setPaper('a4', 'portrait')->download($nama);
    }

    /* ---------------------------------------------------------------- *
     *  Transaksi
     * ---------------------------------------------------------------- */

    public function transactions(Request $request): Response|StreamedResponse
    {
        $format = $this->format($request);

        $filters = $request->validate([
            'type' => ['nullable', Rule::in([StockTransaction::IN, StockTransaction::OUT])],
            'item' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $transactions = StockTransaction::with(['item', 'user'])
            ->filter($filters)
            ->latest('date')
            ->latest('id')
            ->get();

        $nama = $this->namaBerkas('riwayat-transaksi', $format);

        if ($format === 'csv') {
            return $this->csv($nama, [
                'Tanggal', 'Kode Barang', 'Nama Barang', 'Jenis', 'Jumlah', 'Satuan', 'Dicatat Oleh', 'Keterangan',
            ], $transactions->map(fn (StockTransaction $t) => [
                $t->date->format('Y-m-d'),
                $t->item->code,
                $t->item->name,
                $t->typeLabel(),
                ($t->type === StockTransaction::IN ? '' : '-').$t->quantity,
                $t->item->unit,
                $t->user->name,
                $t->note ?: '-',
            ]));
        }

        return Pdf::loadView('reports.transactions', [
            'transactions' => $transactions,
            'judul' => 'Riwayat Transaksi',
            'keterangan' => $this->keteranganFilterTransaksi($request),
            'dicetakOleh' => $request->user()->name,
            'dicetakPada' => Carbon::now(),
            'totalMasuk' => (int) $transactions->where('type', StockTransaction::IN)->sum('quantity'),
            'totalKeluar' => (int) $transactions->where('type', StockTransaction::OUT)->sum('quantity'),
        ])->setPaper('a4', 'landscape')->download($nama);
    }

    /* ---------------------------------------------------------------- *
     *  Pembantu
     * ---------------------------------------------------------------- */

    private function format(Request $request): string
    {
        $request->validate(['format' => ['nullable', Rule::in(['csv', 'pdf'])]]);

        return $request->input('format', 'csv');
    }

    private function namaBerkas(string $dasar, string $format): string
    {
        return $dasar.'-'.Carbon::now()->format('Ymd-Hi').'.'.$format;
    }

    /**
     * CSV di-stream baris per baris, bukan dirakit di memori, supaya export
     * ribuan baris tidak menghabiskan memori PHP.
     */
    private function csv(string $nama, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');

            // Tanpa BOM, Excel di Windows membaca UTF-8 sebagai ANSI dan
            // huruf beraksen jadi rusak.
            fwrite($out, self::BOM);

            // Excel versi Indonesia memakai titik koma sebagai pemisah kolom.
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }

            fclose($out);
        }, $nama, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function keteranganFilterBarang(Request $request): array
    {
        $out = [];

        if (filled($request->input('q'))) {
            $out[] = 'Pencarian: "'.$request->input('q').'"';
        }

        if (filled($request->input('category'))) {
            $out[] = 'Kategori: '.(\App\Models\Category::find($request->integer('category'))?->name ?? '-');
        }

        if ($request->boolean('low')) {
            $out[] = 'Hanya barang berstok menipis';
        }

        return $out ?: ['Semua barang'];
    }

    private function keteranganFilterTransaksi(Request $request): array
    {
        $out = [];

        if (filled($request->input('type'))) {
            $out[] = 'Jenis: '.($request->input('type') === StockTransaction::IN ? 'Barang masuk' : 'Barang keluar');
        }

        if (filled($request->input('item'))) {
            $out[] = 'Barang: '.(Item::find($request->integer('item'))?->name ?? '-');
        }

        if (filled($request->input('from')) || filled($request->input('to'))) {
            $out[] = 'Periode: '
                .(filled($request->input('from')) ? Carbon::parse($request->input('from'))->translatedFormat('d M Y') : 'awal')
                .' s/d '
                .(filled($request->input('to')) ? Carbon::parse($request->input('to'))->translatedFormat('d M Y') : 'sekarang');
        }

        return $out ?: ['Semua transaksi'];
    }
}
