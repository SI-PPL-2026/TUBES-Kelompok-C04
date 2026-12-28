<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_for_inventory_pages(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->get('/ingredients')->assertRedirect(route('login'));
        $this->get('/suppliers')->assertRedirect(route('login'));
    }

    public function test_user_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->create(['password' => 'correct-password']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'correct-password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_can_create_and_search_for_suppliers(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('suppliers.create'))
            ->assertOk()
            ->assertSee('Nama supplier');

        $this->actingAs(User::factory()->create())
            ->post(route('suppliers.store'), [
                'name' => 'Pemasok Segar',
                'contact_person' => 'Dina',
                'phone' => '08123456789',
                'email' => 'dina@example.test',
                'address' => 'Bandung',
            ])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', ['name' => 'Pemasok Segar']);

        $this->get(route('suppliers.index', ['search' => 'Dina']))
            ->assertOk()
            ->assertSee('Pemasok Segar');

        $supplier = \App\Models\Supplier::query()->where('name', 'Pemasok Segar')->firstOrFail();

        $this->delete(route('suppliers.destroy', $supplier))
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseMissing('suppliers', ['id' => $supplier->id]);
    }

    public function test_user_can_create_and_update_ingredient_minimum_stock(): void
    {
        $supplier = Supplier::create(['name' => 'Pemasok Susu']);

        $this->actingAs(User::factory()->create())
            ->post(route('ingredients.store'), [
                'code' => 'BB-001',
                'name' => 'Susu UHT',
                'supplier_id' => $supplier->id,
                'category' => 'Minuman',
                'unit' => 'liter',
                'minimum_stock' => '2.50',
                'incoming_quantity' => '10',
                'received_date' => '2026-12-28',
                'description' => 'Susu full cream',
            ])
            ->assertRedirect(route('ingredients.index'));

        $ingredient = Ingredient::query()->where('code', 'BB-001')->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->get(route('ingredients.edit', $ingredient))
            ->assertOk()
            ->assertSee('Batas minimum stok');

        $this->put(route('ingredients.update', $ingredient), [
            'code' => 'BB-001',
            'name' => 'Susu UHT',
            'supplier_id' => $supplier->id,
            'category' => 'Minuman',
            'unit' => 'liter',
            'minimum_stock' => '5.00',
            'description' => 'Susu full cream',
        ])->assertRedirect(route('ingredients.index'));

        $this->get(route('ingredients.index'))
            ->assertOk()
            ->assertSee('Susu UHT');

        $this->assertDatabaseHas('ingredients', [
            'id' => $ingredient->id,
            'minimum_stock' => '5.00',
        ]);
    }

    public function test_ingredient_codes_must_be_unique(): void
    {
        $supplier = Supplier::create(['name' => 'Pemasok Susu']);

        $ingredient = Ingredient::create([
            'code' => 'BB-001',
            'name' => 'Susu UHT',
            'supplier_id' => $supplier->id,
            'category' => 'Minuman',
            'unit' => 'liter',
            'minimum_stock' => 1,
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('ingredients.store'), [
                'code' => 'BB-001',
                'name' => 'Susu lain',
                'supplier_id' => $supplier->id,
                'category' => 'Minuman',
                'unit' => 'liter',
                'minimum_stock' => '1.00',
                'incoming_quantity' => '5',
                'received_date' => '2026-12-28',
            ])
            ->assertSessionHasErrors('code');

        $this->assertDatabaseCount('ingredients', 1);
        $this->assertSame('Susu UHT', $ingredient->fresh()->name);
    }

    public function test_user_can_delete_ingredient(): void
    {
        $user = User::factory()->create();
        $ingredient = Ingredient::create([
            'code' => 'BB-HAPUS',
            'name' => 'Bahan Lama',
            'category' => 'Cadangan',
            'unit' => 'kg',
            'minimum_stock' => 1,
            'current_stock' => 3,
        ]);

        $this->actingAs($user)
            ->delete(route('ingredients.destroy', $ingredient))
            ->assertRedirect(route('ingredients.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('ingredients', ['id' => $ingredient->id]);
    }

    public function test_user_can_correct_manual_stock_in_and_supplier(): void
    {
        $user = User::factory()->create();
        $ingredient = Ingredient::create([
            'code' => 'BB-KOREKSI',
            'name' => 'Gula',
            'category' => 'Pemanis',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 12,
        ]);
        $oldSupplier = Supplier::create([
            'name' => 'Supplier Lama',
            'contact_person' => 'A',
            'phone' => '0811',
            'email' => 'lama@example.test',
            'address' => 'Bandung',
        ]);
        $newSupplier = Supplier::create([
            'name' => 'Supplier Baru',
            'contact_person' => 'B',
            'phone' => '0822',
            'email' => 'baru@example.test',
            'address' => 'Jakarta',
        ]);
        $stockIn = StockIn::create([
            'ingredient_id' => $ingredient->id,
            'supplier_id' => $oldSupplier->id,
            'user_id' => $user->id,
            'quantity' => 5,
            'received_date' => '2026-12-01',
            'notes' => 'Pencatatan lama',
        ]);

        $this->actingAs($user)
            ->get(route('stock-ins.edit', $stockIn))
            ->assertOk()
            ->assertSee('Koreksi Bahan Masuk');

        $this->put(route('stock-ins.update', $stockIn), [
            'ingredient_id' => $ingredient->id,
            'supplier_id' => $newSupplier->id,
            'quantity' => 7,
            'received_date' => '2026-12-02',
            'notes' => 'Pencatatan dikoreksi',
        ])
            ->assertRedirect(route('stock-ins.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('stock_ins', [
            'id' => $stockIn->id,
            'supplier_id' => $newSupplier->id,
            'quantity' => '7.00',
            'notes' => 'Pencatatan dikoreksi',
        ]);
        $this->assertSame('14.00', $ingredient->fresh()->current_stock);
    }
}
