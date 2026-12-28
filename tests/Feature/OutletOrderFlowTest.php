<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\OutletOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutletOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_simplified_supplier_crud_and_bahan_baku_masuk_records_stock_in(): void
    {
        $purchasing = User::factory()->purchasing()->create();

        $this->actingAs($purchasing)
            ->post(route('suppliers.store'), ['name' => 'Sumber Rezeki'])
            ->assertRedirect(route('suppliers.index'));

        $supplier = Supplier::query()->where('name', 'Sumber Rezeki')->firstOrFail();

        $this->actingAs($purchasing)
            ->post(route('ingredients.store'), [
                'code' => 'BB-001',
                'name' => 'Susu UHT',
                'supplier_id' => $supplier->id,
                'category' => 'Dairy',
                'unit' => 'liter',
                'minimum_stock' => '5',
                'incoming_quantity' => '20',
                'received_date' => '2026-12-28',
                'description' => 'Stok awal',
            ])
            ->assertRedirect(route('ingredients.index'));

        $ingredient = Ingredient::query()->where('code', 'BB-001')->firstOrFail();
        $this->assertSame($supplier->id, $ingredient->supplier_id);
        $this->assertEquals(20.0, (float) $ingredient->current_stock);

        $this->assertDatabaseHas('stock_ins', [
            'ingredient_id' => $ingredient->id,
            'supplier_id' => $supplier->id,
            'quantity' => 20,
        ]);

        $this->actingAs($purchasing)
            ->put(route('ingredients.update', $ingredient), [
                'code' => 'BB-001',
                'name' => 'Susu UHT',
                'supplier_id' => $supplier->id,
                'category' => 'Dairy',
                'unit' => 'liter',
                'minimum_stock' => '5',
                'incoming_quantity' => '10',
                'received_date' => '2026-12-28',
                'incoming_notes' => 'Restock mingguan',
            ])
            ->assertRedirect(route('ingredients.index'));

        $this->assertEquals(30.0, (float) $ingredient->fresh()->current_stock);
    }

    public function test_outlet_order_approve_and_pickup_decrements_stock_and_logs_stock_out(): void
    {
        $purchasing = User::factory()->purchasing()->create();
        $outlet = User::factory()->outlet('Outlet Sekala')->create();
        $supplier = Supplier::create(['name' => 'Sumber Rezeki']);

        $ingredient = Ingredient::create([
            'code' => 'BB-010',
            'name' => 'Biji Kopi Arabika',
            'supplier_id' => $supplier->id,
            'category' => 'Kopi',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 15,
        ]);

        $this->actingAs($outlet)
            ->get(route('outlet.dashboard'))
            ->assertOk()
            ->assertDontSee('Formulir Pesanan Bahan Baku ke Purchasing');

        $this->actingAs($outlet)
            ->get(route('outlet.orders.create'))
            ->assertOk()
            ->assertSee('Formulir Pesanan Bahan Baku ke Purchasing')
            ->assertSee('Biji Kopi Arabika');

        $this->actingAs($outlet)
            ->post(route('outlet.orders.store'), [
                'notes' => 'Stok kopi outlet habis',
                'items' => [
                    ['ingredient_id' => $ingredient->id, 'quantity' => 6],
                ],
            ])
            ->assertRedirect(route('outlet.dashboard'));

        $order = OutletOrder::query()->firstOrFail();
        $this->assertSame(OutletOrder::STATUS_MENUNGGU_ACC, $order->status);

        $this->actingAs($purchasing)
            ->get(route('outlet-orders.index'))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Outlet Sekala');

        $this->actingAs($purchasing)
            ->post(route('outlet-orders.approve', $order), [
                'decision_notes' => 'Siap diambil di kantor',
            ])
            ->assertRedirect(route('outlet-orders.show', $order));

        $order->refresh();
        $this->assertSame(OutletOrder::STATUS_DALAM_PROSES_PENGAMBILAN, $order->status);
        $this->assertEquals(15.0, (float) $ingredient->fresh()->current_stock);

        $this->actingAs($purchasing)
            ->post(route('outlet-orders.pickup', $order))
            ->assertRedirect(route('outlet-orders.show', $order));

        $order->refresh();
        $this->assertSame(OutletOrder::STATUS_SELESAI, $order->status);
        $this->assertEquals(9.0, (float) $ingredient->fresh()->current_stock);

        $this->assertDatabaseHas('stock_outs', [
            'ingredient_id' => $ingredient->id,
            'outlet_name' => 'Outlet Sekala',
            'quantity' => 6,
        ]);

        $this->actingAs($purchasing)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Catatan Bahan Masuk')
            ->assertSee('Catatan Bahan Keluar')
            ->assertSee('Outlet Sekala');
    }

    public function test_purchasing_can_decline_outlet_order_without_changing_stock(): void
    {
        $purchasing = User::factory()->purchasing()->create();
        $outlet = User::factory()->outlet('Outlet Atap Langit')->create();
        $supplier = Supplier::create(['name' => 'Pemasok Sirup']);

        $ingredient = Ingredient::create([
            'code' => 'BB-020',
            'name' => 'Sirup Vanila',
            'supplier_id' => $supplier->id,
            'category' => 'Sirup',
            'unit' => 'botol',
            'minimum_stock' => 2,
            'current_stock' => 8,
        ]);

        $this->actingAs($outlet)
            ->post(route('outlet.orders.store'), [
                'items' => [
                    ['ingredient_id' => $ingredient->id, 'quantity' => 3],
                ],
            ]);

        $order = OutletOrder::query()->firstOrFail();

        $this->actingAs($purchasing)
            ->post(route('outlet-orders.decline', $order), [
                'decision_notes' => 'Pengajuan ditunda minggu depan',
            ])
            ->assertRedirect(route('outlet-orders.show', $order));

        $this->assertSame(OutletOrder::STATUS_DITOLAK, $order->fresh()->status);
        $this->assertEquals(8.0, (float) $ingredient->fresh()->current_stock);
        $this->assertDatabaseCount('stock_outs', 0);
    }
}
