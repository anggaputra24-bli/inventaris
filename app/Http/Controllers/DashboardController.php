<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockTransaction;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'totalItems' => Item::count(),
            'totalStock' => (int) Item::sum('stock'),
            'quickCategories' => Category::withCount('items')
                ->with(['items' => fn ($q) => $q->orderBy('name')->limit(4)])
                ->orderByDesc('items_count')
                ->limit(3)
                ->get(),
            'lowStockItems' => Item::lowStock()->with('category')->orderBy('stock')->get(),
            'lastTransaction' => StockTransaction::latest('created_at')->first(),
            'recentTransactions' => StockTransaction::with(['item', 'user'])->latest('date')->latest('id')->limit(8)->get(),
        ]);
    }
}
