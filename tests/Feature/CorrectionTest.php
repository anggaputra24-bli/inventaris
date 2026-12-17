<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Koreksi transaksi.
 *
 * Aturan yang dijaga: riwayat tidak pernah diubah atau dihapus. Koreksi berarti
 * mencatat transaksi kebalikannya, sehingga stok kembali seperti semula dan
 * kedua catatan tetap terlihat.
 */
class CorrectionTest extends TestCase
{
    use RefreshDatabase;

    private function barang(int $stokAwal = 20): array
    {
        $admin = User::create([
            'name' => 'Admin', 'email' => 'admin@test.test',
            'password' => 'rahasia123', 'role' => 'admin',
        ]);

        $item = Item::create([
            'code' => 'BRG-100', 'name' => 'Kertas A4',
            'category_id' => Category::create(['name' => 'ATK'])->id,
            'unit' => 'rim', 'min_stock' => 5,
        ]);

        $item->recordTransaction(StockTransaction::IN, $stokAwal, $admin, null, 'Stok awal');

        return [$admin, $item->refresh()];
    }

    public function test_form_koreksi_terisi_kebalikan_dari_transaksi_asli(): void
    {
        [$admin, $item] = $this->barang();
        $asli = $item->recordTransaction(StockTransaction::OUT, 7, $admin, null, 'Salah input');

        $response = $this->actingAs($admin)->get(route('transactions.create', ['koreksi' => $asli->id]));

        $response->assertOk()
            ->assertSee('Koreksi Transaksi')
            ->assertSee('Membatalkan transaksi #'.$asli->id)
            // Arahnya dibalik: asli keluar -> koreksi masuk
            ->assertSee('value="in"', false)
            // Jumlah dan keterangan sudah terisi
            ->assertSee('Koreksi transaksi #'.$asli->id, false);
    }

    public function test_koreksi_mengembalikan_stok_tanpa_menghapus_riwayat(): void
    {
        [$admin, $item] = $this->barang(20);
        $asli = $item->recordTransaction(StockTransaction::OUT, 7, $admin, null, 'Salah input');

        $this->assertSame(13, $item->refresh()->stock);

        $this->actingAs($admin)->post(route('transactions.store'), [
            'type' => StockTransaction::IN,
            'item_id' => $item->id,
            'quantity' => 7,
            'date' => now()->toDateString(),
            'note' => 'Koreksi transaksi #'.$asli->id,
        ])->assertRedirect();

        // Stok kembali seperti sebelum salah input...
        $this->assertSame(20, $item->refresh()->stock);

        // ...dan transaksi aslinya TETAP ada, tidak dihapus atau diubah.
        $this->assertDatabaseHas('stock_transactions', [
            'id' => $asli->id, 'type' => StockTransaction::OUT, 'quantity' => 7,
        ]);
        $this->assertSame(3, $item->transactions()->count()); // stok awal + salah input + koreksi
    }

    public function test_koreksi_transaksi_masuk_ditolak_kalau_stok_sudah_terpakai(): void
    {
        [$admin, $item] = $this->barang(0);
        $asli = $item->recordTransaction(StockTransaction::IN, 10, $admin, null, 'Pembelian');
        $item->recordTransaction(StockTransaction::OUT, 8, $admin, null, 'Dipakai');

        $this->assertSame(2, $item->refresh()->stock);

        // Membatalkan pemasukan 10 berarti mengeluarkan 10, padahal sisa 2.
        $this->actingAs($admin)->post(route('transactions.store'), [
            'type' => StockTransaction::OUT,
            'item_id' => $item->id,
            'quantity' => 10,
            'date' => now()->toDateString(),
            'note' => 'Koreksi transaksi #'.$asli->id,
        ])->assertSessionHasErrors('quantity');

        // Stok tidak berubah dan tidak boleh jadi minus.
        $this->assertSame(2, $item->refresh()->stock);
    }

    public function test_staf_juga_boleh_mengoreksi(): void
    {
        [$admin, $item] = $this->barang();
        $asli = $item->recordTransaction(StockTransaction::OUT, 3, $admin, null, 'Salah input');

        $staf = User::create([
            'name' => 'Staf', 'email' => 'staf@test.test',
            'password' => 'rahasia123', 'role' => 'staf',
        ]);

        $this->actingAs($staf)
            ->get(route('transactions.create', ['koreksi' => $asli->id]))
            ->assertOk();
    }

    public function test_id_koreksi_yang_tidak_ada_tidak_bikin_error(): void
    {
        [$admin] = $this->barang();

        $this->actingAs($admin)
            ->get(route('transactions.create', ['koreksi' => 999999]))
            ->assertOk()
            ->assertSee('Catat Transaksi'); // jatuh kembali ke form biasa
    }
}
