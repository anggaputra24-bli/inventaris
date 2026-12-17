<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\StockTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StockTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::in([StockTransaction::IN, StockTransaction::OUT])],
            'item' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        // Filternya tinggal di StockTransaction::scopeFilter supaya dipakai
        // persis sama oleh fitur export (lihat ReportController).
        $transactions = StockTransaction::with(['item', 'user'])
            ->filter($filters)
            ->latest('date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('transactions.index', [
            'transactions' => $transactions,
            'items' => Item::orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        /*
         * Mode koreksi.
         *
         * Riwayat transaksi sengaja tidak bisa diedit atau dihapus supaya jejak
         * auditnya utuh. Konsekuensinya, salah input dibetulkan dengan mencatat
         * transaksi kebalikannya - dan sebelumnya staf harus menyusun sendiri
         * lawan transaksinya. Tombol "Koreksi" hanya menyiapkan formulir itu.
         *
         * Yang dikirim lewat URL cuma ID transaksi aslinya. Arah, jumlah, dan
         * keterangan diturunkan di server dari transaksi itu, jadi tidak ada yang
         * bisa diubah-ubah lewat query string.
         */
        $dikoreksi = $request->filled('koreksi')
            ? StockTransaction::with('item')->find($request->integer('koreksi'))
            : null;

        if ($dikoreksi) {
            $type = $dikoreksi->type === StockTransaction::IN ? StockTransaction::OUT : StockTransaction::IN;
            $selectedItem = $dikoreksi->item_id;
        } else {
            $type = $request->query('type') === StockTransaction::OUT ? StockTransaction::OUT : StockTransaction::IN;
            $selectedItem = $request->integer('item') ?: null;
        }

        return view('transactions.form', [
            'type' => $type,
            'items' => Item::orderBy('name')->get(['id', 'code', 'name', 'stock', 'unit']),
            'selectedItem' => $selectedItem,
            'dikoreksi' => $dikoreksi,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in([StockTransaction::IN, StockTransaction::OUT])],
            'item_id' => ['required', 'exists:items,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [], [
            'type' => 'jenis transaksi',
            'item_id' => 'barang',
            'quantity' => 'jumlah',
            'date' => 'tanggal',
            'note' => 'keterangan',
        ]);

        $item = Item::findOrFail($data['item_id']);

        // Kalau stok tidak cukup, recordTransaction melempar ValidationException
        // dan user dikembalikan ke form dengan pesan error di field "jumlah".
        $item->recordTransaction($data['type'], (int) $data['quantity'], $request->user(), $data['date'], $data['note'] ?? null);

        $label = $data['type'] === StockTransaction::IN ? 'masuk' : 'keluar';

        return redirect()->route('items.show', $item)
            ->with('success', "Barang {$label} berhasil dicatat: {$data['quantity']} {$item->unit} {$item->name}. Stok sekarang {$item->stock} {$item->unit}.");
    }
}
