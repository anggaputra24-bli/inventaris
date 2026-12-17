<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data contoh untuk development.
     *
     * Akun login yang dibuat (password berbeda untuk tiap akun):
     *   admin@inventaris.test / admingudang  -> role admin
     *   staf@inventaris.test  / stafgudang   -> role staf
     *
     * Kalau password di bawah diubah, perbarui juga tabel akun di
     * DOKUMENTASI.md bagian 2.4.
     */
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Admin Gudang',
            'email' => 'admin@inventaris.test',
            'password' => 'admingudang',
            'role' => 'admin',
        ]);

        $staf = User::create([
            'name' => 'Staf Gudang',
            'email' => 'staf@inventaris.test',
            'password' => 'stafgudang',
            'role' => 'staf',
        ]);

        $categories = collect(['ATK', 'Elektronik', 'Kebersihan', 'Furnitur'])
            ->mapWithKeys(fn ($name) => [$name => Category::create(['name' => $name])]);

        $items = [
            ['BRG-001', 'Kertas HVS A4 80gsm', 'ATK', 'rim', 10, 'Rak A1', 40],
            ['BRG-002', 'Pulpen Hitam', 'ATK', 'box', 5, 'Rak A2', 12],
            ['BRG-003', 'Tinta Printer Hitam', 'ATK', 'botol', 4, 'Rak A3', 3],
            ['BRG-004', 'Mouse Wireless', 'Elektronik', 'pcs', 3, 'Lemari B1', 8],
            ['BRG-005', 'Kabel HDMI 2m', 'Elektronik', 'pcs', 2, 'Lemari B1', 5],
            ['BRG-006', 'Sabun Cuci Tangan', 'Kebersihan', 'botol', 6, 'Rak C1', 4],
            ['BRG-007', 'Tisu Gulung', 'Kebersihan', 'pack', 10, 'Rak C2', 25],
            ['BRG-008', 'Kursi Lipat', 'Furnitur', 'unit', 2, 'Gudang Belakang', 10],
        ];

        foreach ($items as [$code, $name, $cat, $unit, $min, $loc, $initial]) {
            $item = Item::create([
                'code' => $code,
                'name' => $name,
                'category_id' => $categories[$cat]->id,
                'unit' => $unit,
                'min_stock' => $min,
                'location' => $loc,
            ]);

            // Stok awal dicatat sebagai transaksi masuk, bukan diisi langsung.
            $item->recordTransaction(StockTransaction::IN, $initial, $admin, now()->subDays(14)->toDateString(), 'Stok awal');
        }

        // Beberapa transaksi keluar contoh.
        Item::where('code', 'BRG-001')->first()->recordTransaction(StockTransaction::OUT, 6, $staf, now()->subDays(3)->toDateString(), 'Kebutuhan divisi keuangan');
        Item::where('code', 'BRG-007')->first()->recordTransaction(StockTransaction::OUT, 18, $staf, now()->subDay()->toDateString(), 'Pengisian toilet lantai 2');
        Item::where('code', 'BRG-004')->first()->recordTransaction(StockTransaction::OUT, 2, $staf, now()->toDateString(), 'Karyawan baru');
    }
}
