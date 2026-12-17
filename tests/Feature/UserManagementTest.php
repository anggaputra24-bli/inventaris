<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_staf_cannot_manage_users(): void
    {
        $staf = User::factory()->create(['role' => 'staf']);

        $this->actingAs($staf)->get('/users')->assertForbidden();
        $this->actingAs($staf)->post('/users', [])->assertForbidden();
    }

    public function test_admin_creates_staf_account_that_can_log_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->post('/users', [
            'name' => 'Budi Gudang', 'email' => 'budi@kantor.test', 'role' => 'staf',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect('/users');

        $budi = User::where('email', 'budi@kantor.test')->firstOrFail();
        $this->assertSame('staf', $budi->role);
        $this->assertTrue(Hash::check('rahasia123', $budi->password));

        auth()->logout();
        $this->post('/login', ['email' => 'budi@kantor.test', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($budi);
    }

    public function test_duplicate_email_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email' => 'admin@kantor.test']);

        $this->actingAs($admin)->post('/users', [
            'name' => 'X', 'email' => 'admin@kantor.test', 'role' => 'staf',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertSessionHasErrors('email');
    }

    public function test_editing_without_password_keeps_old_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staf = User::factory()->create(['role' => 'staf', 'password' => 'lama12345']);

        $this->actingAs($admin)->put("/users/{$staf->id}", [
            'name' => 'Nama Baru', 'email' => $staf->email, 'role' => 'admin', 'password' => '',
        ])->assertRedirect('/users');

        $staf->refresh();
        $this->assertSame('Nama Baru', $staf->name);
        $this->assertSame('admin', $staf->role);
        $this->assertTrue(Hash::check('lama12345', $staf->password));
    }

    public function test_admin_cannot_demote_or_delete_self(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'staf',
        ]);
        $this->assertSame('admin', $admin->fresh()->role);

        $this->actingAs($admin)->delete("/users/{$admin->id}")->assertSessionHas('error');
        $this->assertModelExists($admin);
    }

    public function test_user_with_transactions_cannot_be_deleted_but_others_can(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $used = User::factory()->create(['role' => 'staf']);
        $unused = User::factory()->create(['role' => 'staf']);
        $item = Item::create(['code' => 'X1', 'name' => 'Spidol', 'unit' => 'pcs', 'min_stock' => 0, 'category_id' => Category::create(['name' => 'ATK'])->id]);
        $item->recordTransaction('in', 1, $used);

        $this->actingAs($admin)->delete("/users/{$used->id}")->assertSessionHas('error');
        $this->assertModelExists($used);

        $this->actingAs($admin)->delete("/users/{$unused->id}")->assertSessionHas('success');
        $this->assertModelMissing($unused);
    }
}
