<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $items = Item::with('category')
            ->when($request->filled('q'), function ($query) use ($request) {
                $q = $request->string('q');
                $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('code', 'like', "%{$q}%"));
            })
            ->when($request->filled('category'), fn ($query) => $query->where('category_id', $request->integer('category')))
            ->when($request->boolean('low'), fn ($query) => $query->lowStock())
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function show(Item $item): View
    {
        return view('items.show', [
            'item' => $item->load('category'),
            'transactions' => $item->transactions()->with('user')->latest('date')->latest('id')->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('items.form', [
            'item' => new Item,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $initialStock = (int) ($request->validate([
            'initial_stock' => ['nullable', 'integer', 'min:0'],
        ], [], ['initial_stock' => 'stok awal'])['initial_stock'] ?? 0);

        $item = DB::transaction(function () use ($data, $initialStock, $request) {
            $item = Item::create($data);

            // Stok awal tetap dicatat sebagai transaksi masuk supaya ada riwayatnya.
            if ($initialStock > 0) {
                $item->recordTransaction(StockTransaction::IN, $initialStock, $request->user(), note: 'Stok awal');
            }

            return $item;
        });

        return redirect()->route('items.show', $item)->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(Item $item): View
    {
        return view('items.form', [
            'item' => $item,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $item->update($this->validated($request, $item));

        return redirect()->route('items.show', $item)->with('success', 'Data barang berhasil diperbarui.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        if ($item->transactions()->exists()) {
            return back()->with('error', "Barang {$item->name} sudah punya riwayat transaksi, tidak bisa dihapus.");
        }

        $item->delete();

        return redirect()->route('items.index')->with('success', 'Barang berhasil dihapus.');
    }

    private function validated(Request $request, ?Item $item = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('items')->ignore($item)],
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:categories,id'],
            'unit' => ['required', 'string', 'max:20'],
            'min_stock' => ['required', 'integer', 'min:0'],
            'location' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'code' => 'kode barang',
            'name' => 'nama barang',
            'category_id' => 'kategori',
            'unit' => 'satuan',
            'min_stock' => 'stok minimum',
            'location' => 'lokasi',
            'description' => 'keterangan',
        ]);
    }
}
