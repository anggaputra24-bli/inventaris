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

        $transactions = StockTransaction::with(['item', 'user'])
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['item'] ?? null, fn ($q, $item) => $q->where('item_id', $item))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('date', '<=', $to))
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
        $type = $request->query('type') === StockTransaction::OUT ? StockTransaction::OUT : StockTransaction::IN;

        return view('transactions.form', [
            'type' => $type,
            'items' => Item::orderBy('name')->get(['id', 'code', 'name', 'stock', 'unit']),
            'selectedItem' => $request->integer('item') ?: null,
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
