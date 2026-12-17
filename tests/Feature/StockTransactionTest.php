<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockTransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $staf;
    private Item $item;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staf = User::factory()->create(['role' => 'staf']);
        $this->item = Item::create([
            'code' => 'BRG-001', 'name' => 'Kertas A4', 'unit' => 'rim', 'min_stock' => 5,
            'category_id' => Category::create(['name' => 'ATK'])->id,
        ]);
        $this->item->recordTransaction('in', 10, $this->staf);
    }

    private function submit(array $overrides = [])
    {
        return $this->actingAs($this->staf)->post('/transactions', array_merge([
            'type' => 'out',
            'item_id' => $this->item->id,
            'quantity' => 3,
            'date' => now()->toDateString(),
            'note' => 'Divisi keuangan',
        ], $overrides));
    }

    public function test_staf_can_open_forms_and_history(): void
    {
        $this->actingAs($this->staf)->get('/transactions/create?type=in')->assertOk()->assertSee('Simpan barang masuk');
        $this->actingAs($this->staf)->get('/transactions/create?type=out&item='.$this->item->id)->assertOk()->assertSee('Simpan barang keluar');
        $this->actingAs($this->staf)->get('/transactions')->assertOk()->assertSee('Kertas A4');
    }

    public function test_guest_cannot_record_transactions(): void
    {
        $this->post('/transactions', [])->assertRedirect('/login');
    }

    public function test_staf_records_stock_out(): void
    {
        $this->submit()->assertRedirect(route('items.show', $this->item))->assertSessionHas('success');

        $this->assertSame(7, $this->item->fresh()->stock);
        $this->assertDatabaseHas('stock_transactions', [
            'item_id' => $this->item->id, 'type' => 'out', 'quantity' => 3,
            'user_id' => $this->staf->id, 'note' => 'Divisi keuangan',
        ]);
    }

    public function test_staf_records_stock_in(): void
    {
        $this->submit(['type' => 'in', 'quantity' => 25])->assertSessionHas('success');

        $this->assertSame(35, $this->item->fresh()->stock);
    }

    public function test_stock_out_more_than_available_is_rejected(): void
    {
        $this->submit(['quantity' => 11])->assertSessionHasErrors('quantity');

        $this->assertSame(10, $this->item->fresh()->stock);
        $this->assertSame(1, $this->item->transactions()->count());
    }

    public function test_invalid_input_is_rejected(): void
    {
        $this->submit(['quantity' => 0])->assertSessionHasErrors('quantity');
        $this->submit(['date' => now()->addDay()->toDateString()])->assertSessionHasErrors('date');
        $this->submit(['type' => 'hapus'])->assertSessionHasErrors('type');
        $this->submit(['item_id' => 999])->assertSessionHasErrors('item_id');

        $this->assertSame(10, $this->item->fresh()->stock);
    }

    public function test_history_can_be_filtered(): void
    {
        $this->submit(['note' => 'Keluar untuk rapat']);

        $this->actingAs($this->staf)->get('/transactions?type=out')
            ->assertSee('Keluar untuk rapat')
            ->assertDontSee('Stok awal');

        $this->actingAs($this->staf)->get('/transactions?from='.now()->addDay()->toDateString())
            ->assertSee('Tidak ada transaksi yang cocok');
    }
}
