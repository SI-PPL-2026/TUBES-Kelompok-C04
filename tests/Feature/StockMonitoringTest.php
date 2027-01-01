<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_removed_stock_monitoring_pages_return_not_found(): void
    {
        $user = User::factory()->purchasing()->create();

        $this->actingAs($user)->get('/stocks')->assertNotFound();
        $this->actingAs($user)->get('/stocks/minimum')->assertNotFound();
    }

    public function test_dashboard_displays_stock_availability_status_and_in_out_logs(): void
    {
        $user = User::factory()->purchasing()->create();
        $supplier = Supplier::create(['name' => 'Pemasok Utama']);

        $safe = Ingredient::create([
            'code' => 'BB-SAFE',
            'name' => 'Biji Kopi Arabika',
            'supplier_id' => $supplier->id,
            'category' => 'Kopi',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 12,
        ]);

        $low = Ingredient::create([
            'code' => 'BB-LOW',
            'name' => 'Susu Oat',
            'supplier_id' => $supplier->id,
            'category' => 'Dairy',
            'unit' => 'liter',
            'minimum_stock' => 10,
            'current_stock' => 4,
        ]);

        $out = Ingredient::create([
            'code' => 'BB-OUT',
            'name' => 'Sirup Hazelnut',
            'supplier_id' => $supplier->id,
            'category' => 'Sirup',
            'unit' => 'botol',
            'minimum_stock' => 3,
            'current_stock' => 0,
        ]);

        StockIn::create([
            'ingredient_id' => $safe->id,
            'supplier_id' => $supplier->id,
            'user_id' => $user->id,
            'quantity' => 15,
            'received_date' => '2026-11-20',
        ]);

        StockOut::create([
            'ingredient_id' => $safe->id,
            'user_id' => $user->id,
            'quantity' => 3,
            'issued_date' => '2026-11-21',
            'outlet_name' => 'Outlet Sekala',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pantauan Stok Gudang')
            ->assertSee('Catatan Bahan Masuk')
            ->assertSee('Catatan Bahan Keluar')
            ->assertSee($safe->name)
            ->assertSee($low->name)
            ->assertSee($out->name)
            ->assertSee('12,00')
            ->assertSee('+15,00')
            ->assertSee('-3,00')
            ->assertSee('Aman')
            ->assertSee('Di bawah minimum')
            ->assertSee('Habis');
    }

    public function test_dashboard_shows_safe_status_when_all_stocks_meet_minimum(): void
    {
        $user = User::factory()->purchasing()->create();

        Ingredient::create([
            'code' => 'BB-001',
            'name' => 'Biji Kopi',
            'category' => 'Kopi',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 8,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Biji Kopi')
            ->assertSee('Aman')
            ->assertDontSee('Di bawah minimum')
            ->assertDontSee('Habis');
    }

    public function test_bahan_baku_masuk_supports_search_by_name_and_supplier(): void
    {
        $user = User::factory()->purchasing()->create();
        $coffeeSupplier = Supplier::create(['name' => 'Roastery Nusantara']);
        $syrupSupplier = Supplier::create(['name' => 'Pemasok Sirup Jaya']);

        Ingredient::create([
            'code' => 'KP-01',
            'name' => 'Biji Kopi Robusta',
            'supplier_id' => $coffeeSupplier->id,
            'category' => 'Kopi',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 10,
        ]);

        Ingredient::create([
            'code' => 'SY-01',
            'name' => 'Sirup Vanila',
            'supplier_id' => $syrupSupplier->id,
            'category' => 'Sirup',
            'unit' => 'botol',
            'minimum_stock' => 8,
            'current_stock' => 2,
        ]);

        $this->actingAs($user)
            ->get(route('ingredients.index', ['search' => 'Vanila']))
            ->assertOk()
            ->assertSee('Sirup Vanila')
            ->assertDontSee('Biji Kopi Robusta');

        $this->actingAs($user)
            ->get(route('ingredients.index', ['search' => 'Roastery']))
            ->assertOk()
            ->assertSee('Biji Kopi Robusta')
            ->assertDontSee('Sirup Vanila');
    }
}
