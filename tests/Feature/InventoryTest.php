<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    private function staf(): User
    {
        return User::factory()->create(['role' => 'staf']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/items')->assertRedirect('/login');
    }

    public function test_staf_can_view_items_but_not_manage_them(): void
    {
        $staf = $this->staf();
        $item = Item::create(['code' => 'X1', 'name' => 'Spidol', 'category_id' => Category::create(['name' => 'ATK'])->id, 'unit' => 'pcs', 'min_stock' => 1]);

        $this->actingAs($staf)->get('/items')->assertOk()->assertSee('Spidol');
        $this->actingAs($staf)->get("/items/{$item->id}")->assertOk();
        $this->actingAs($staf)->get('/items/create')->assertForbidden();
        $this->actingAs($staf)->get('/categories')->assertForbidden();
        $this->actingAs($staf)->delete("/items/{$item->id}")->assertForbidden();
    }

    public function test_admin_creates_item_with_initial_stock_recorded_as_transaction(): void
    {
        $admin = $this->admin();
        $category = Category::create(['name' => 'ATK']);

        $this->actingAs($admin)->post('/items', [
            'code' => 'BRG-100', 'name' => 'Stapler', 'category_id' => $category->id,
            'unit' => 'pcs', 'min_stock' => 2, 'initial_stock' => 15,
        ])->assertRedirect();

        $item = Item::where('code', 'BRG-100')->firstOrFail();
        $this->assertSame(15, $item->stock);
        $this->assertDatabaseHas('stock_transactions', ['item_id' => $item->id, 'type' => 'in', 'quantity' => 15, 'user_id' => $admin->id]);
    }

    public function test_updating_item_does_not_change_stock(): void
    {
        $admin = $this->admin();
        $category = Category::create(['name' => 'ATK']);
        $item = Item::create(['code' => 'X1', 'name' => 'Spidol', 'category_id' => $category->id, 'unit' => 'pcs', 'min_stock' => 1]);
        $item->recordTransaction('in', 10, $admin);

        $this->actingAs($admin)->put("/items/{$item->id}", [
            'code' => 'X1', 'name' => 'Spidol Biru', 'category_id' => $category->id,
            'unit' => 'pcs', 'min_stock' => 3, 'stock' => 999,
        ])->assertRedirect();

        $item->refresh();
        $this->assertSame('Spidol Biru', $item->name);
        $this->assertSame(10, $item->stock);
    }

    public function test_duplicate_item_code_is_rejected_in_indonesian(): void
    {
        $admin = $this->admin();
        $category = Category::create(['name' => 'ATK']);
        Item::create(['code' => 'X1', 'name' => 'Spidol', 'category_id' => $category->id, 'unit' => 'pcs', 'min_stock' => 1]);

        $this->actingAs($admin)->post('/items', [
            'code' => 'X1', 'name' => 'Lain', 'category_id' => $category->id, 'unit' => 'pcs', 'min_stock' => 0,
        ])->assertSessionHasErrors('code');

        $this->assertStringContainsStringIgnoringCase('kode barang sudah ada', session('errors')->first('code'));
    }

    public function test_item_with_transactions_and_category_in_use_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $category = Category::create(['name' => 'ATK']);
        $item = Item::create(['code' => 'X1', 'name' => 'Spidol', 'category_id' => $category->id, 'unit' => 'pcs', 'min_stock' => 1]);
        $item->recordTransaction('in', 5, $admin);

        $this->actingAs($admin)->delete("/items/{$item->id}")->assertSessionHas('error');
        $this->actingAs($admin)->delete("/categories/{$category->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('items', ['id' => $item->id]);
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    public function test_stock_out_cannot_exceed_available_stock(): void
    {
        $admin = $this->admin();
        $item = Item::create(['code' => 'X1', 'name' => 'Spidol', 'category_id' => Category::create(['name' => 'ATK'])->id, 'unit' => 'pcs', 'min_stock' => 1]);
        $item->recordTransaction('in', 3, $admin);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $item->recordTransaction('out', 4, $admin);
    }

    public function test_dashboard_shows_low_stock(): void
    {
        $admin = $this->admin();
        Item::create(['code' => 'X1', 'name' => 'Tinta Merah', 'category_id' => Category::create(['name' => 'ATK'])->id, 'unit' => 'botol', 'min_stock' => 5]);

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Tinta Merah');
    }
}
