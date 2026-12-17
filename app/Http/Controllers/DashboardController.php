<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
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
            'movement' => $this->dailyMovement(),
        ]);
    }

    /**
     * Total barang masuk & keluar per hari untuk 14 hari terakhir.
     *
     * Hari tanpa transaksi tetap dikembalikan dengan nilai 0, supaya sumbu
     * waktunya utuh. Kalau hari kosong dilewati, jarak antarbatang jadi bohong:
     * dua batang bersebelahan bisa saja terpisah seminggu.
     *
     * @return array<int, array{tanggal: Carbon, masuk: int, keluar: int}>
     */
    private function dailyMovement(int $days = 14): array
    {
        $mulai = Carbon::today()->subDays($days - 1);

        $rows = StockTransaction::query()
            ->selectRaw('date, type, SUM(quantity) as total')
            ->whereDate('date', '>=', $mulai->toDateString())
            ->groupBy('date', 'type')
            ->get()
            ->groupBy(fn ($r) => Carbon::parse($r->date)->toDateString());

        return collect(range(0, $days - 1))
            ->map(function (int $i) use ($mulai, $rows) {
                $tanggal = $mulai->copy()->addDays($i);
                $hari = $rows->get($tanggal->toDateString(), collect());

                return [
                    'tanggal' => $tanggal,
                    'masuk' => (int) $hari->firstWhere('type', StockTransaction::IN)?->total,
                    'keluar' => (int) $hari->firstWhere('type', StockTransaction::OUT)?->total,
                ];
            })
            ->all();
    }
}
