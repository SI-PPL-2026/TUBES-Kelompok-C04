<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\StockRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutletDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_purchasing_is_forbidden_from_outlet_dashboard(): void
    {
        $this->get(route('outlet.dashboard'))->assertRedirect(route('login'));

        $purchasing = User::factory()->purchasing()->create();

        $this->actingAs($purchasing)
            ->get(route('outlet.dashboard'))
            ->assertForbidden();
    }

    public function test_outlet_dashboard_displays_own_status_summary_and_isolates_other_outlets(): void
    {
        $outletSekala = User::factory()->outlet('Outlet Sekala')->create();
        $outletAtapLangit = User::factory()->outlet('Outlet Atap Langit')->create();
        $purchasing = User::factory()->purchasing()->create();

        $kopi = Ingredient::create([
            'code' => 'KP-01',
            'name' => 'Biji Kopi Arabika',
            'category' => 'Kopi',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 20,
        ]);

        $susu = Ingredient::create([
            'code' => 'SS-01',
            'name' => 'Susu UHT',
            'category' => 'Dairy',
            'unit' => 'liter',
            'minimum_stock' => 10,
            'current_stock' => 30,
        ]);

        // 4 requests for Outlet Sekala (1 of each status)
        $pending = StockRequest::create([
            'request_number' => 'REQ-SKL-001',
            'user_id' => $outletSekala->id,
            'outlet_name' => 'Outlet Sekala',
            'request_date' => '2026-12-14',
            'status' => StockRequest::STATUS_PENDING,
            'notes' => 'Butuh segera untuk shift sore',
        ]);
        $pending->items()->create(['ingredient_id' => $kopi->id, 'quantity' => 5]);

        $approved = StockRequest::create([
            'request_number' => 'REQ-SKL-002',
            'user_id' => $outletSekala->id,
            'outlet_name' => 'Outlet Sekala',
            'request_date' => '2026-12-13',
            'status' => StockRequest::STATUS_APPROVED,
            'reviewed_by' => $purchasing->id,
            'reviewed_at' => now(),
            'review_notes' => 'Siap diambil di gudang utama',
        ]);
        $approved->items()->create(['ingredient_id' => $susu->id, 'quantity' => 12]);

        StockRequest::create([
            'request_number' => 'REQ-SKL-003',
            'user_id' => $outletSekala->id,
            'outlet_name' => 'Outlet Sekala',
            'request_date' => '2026-12-12',
            'status' => StockRequest::STATUS_COMPLETED,
            'reviewed_by' => $purchasing->id,
            'completed_at' => now(),
        ]);

        StockRequest::create([
            'request_number' => 'REQ-SKL-004',
            'user_id' => $outletSekala->id,
            'outlet_name' => 'Outlet Sekala',
            'request_date' => '2026-12-11',
            'status' => StockRequest::STATUS_REJECTED,
            'reviewed_by' => $purchasing->id,
            'review_notes' => 'Stok gudang sedang kosong',
        ]);

        // Request belonging to another outlet (must NOT appear for Outlet Sekala)
        $otherOutletRequest = StockRequest::create([
            'request_number' => 'REQ-ATP-999',
            'user_id' => $outletAtapLangit->id,
            'outlet_name' => 'Outlet Atap Langit',
            'request_date' => '2026-12-14',
            'status' => StockRequest::STATUS_PENDING,
            'notes' => 'Permintaan rahasia Atap Langit',
        ]);
        $otherOutletRequest->items()->create(['ingredient_id' => $kopi->id, 'quantity' => 9]);

        $response = $this->actingAs($outletSekala)
            ->get(route('outlet.dashboard'))
            ->assertOk()
            ->assertViewHas('totalRequests', 4)
            ->assertViewHas('pendingCount', 1)
            ->assertViewHas('approvedCount', 1)
            ->assertViewHas('completedCount', 1)
            ->assertViewHas('rejectedCount', 1);

        $response
            ->assertSee('Outlet Sekala')
            ->assertSee('Ajukan request stok')
            ->assertSee('Menunggu ACC')
            ->assertSee('Disetujui / Siap Diambil')
            ->assertSee('Sudah Diambil / Selesai')
            ->assertSee('Ditolak')
            ->assertSee('REQ-SKL-001')
            ->assertSee('REQ-SKL-002')
            ->assertSee('REQ-SKL-003')
            ->assertSee('REQ-SKL-004')
            ->assertSee('Biji Kopi Arabika')
            ->assertSee('Siap diambil di gudang utama')
            ->assertDontSee('REQ-ATP-999')
            ->assertDontSee('Permintaan rahasia Atap Langit');
    }

    public function test_outlet_dashboard_can_filter_by_status_and_search_requests(): void
    {
        $outlet = User::factory()->outlet('Outlet Sekala')->create();
        $kopi = Ingredient::create([
            'code' => 'KP-01',
            'name' => 'Biji Kopi Robusta',
            'category' => 'Kopi',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 15,
        ]);

        $pending = StockRequest::create([
            'request_number' => 'REQ-001',
            'user_id' => $outlet->id,
            'outlet_name' => 'Outlet Sekala',
            'request_date' => '2026-12-14',
            'status' => StockRequest::STATUS_PENDING,
        ]);
        $pending->items()->create(['ingredient_id' => $kopi->id, 'quantity' => 4]);

        StockRequest::create([
            'request_number' => 'REQ-002',
            'user_id' => $outlet->id,
            'outlet_name' => 'Outlet Sekala',
            'request_date' => '2026-12-13',
            'status' => StockRequest::STATUS_REJECTED,
            'review_notes' => 'Jumlah melebihi kuota',
        ]);

        // Filter by pending
        $this->actingAs($outlet)
            ->get(route('outlet.dashboard', ['status' => 'pending']))
            ->assertOk()
            ->assertSee('REQ-001')
            ->assertDontSee('REQ-002');

        // Filter by rejected
        $this->actingAs($outlet)
            ->get(route('outlet.dashboard', ['status' => 'rejected']))
            ->assertOk()
            ->assertSee('REQ-002')
            ->assertDontSee('REQ-001');

        // Search by ingredient name
        $this->actingAs($outlet)
            ->get(route('outlet.dashboard', ['search' => 'Robusta']))
            ->assertOk()
            ->assertSee('REQ-001')
            ->assertDontSee('REQ-002');

        // Search by review notes
        $this->actingAs($outlet)
            ->get(route('outlet.dashboard', ['search' => 'kuota']))
            ->assertOk()
            ->assertSee('REQ-002')
            ->assertDontSee('REQ-001');

        // Invalid status falls back to all
        $this->actingAs($outlet)
            ->get(route('outlet.dashboard', ['status' => 'invalid']))
            ->assertOk()
            ->assertSee('REQ-001')
            ->assertSee('REQ-002');
    }

    public function test_outlet_dashboard_shows_empty_state_when_outlet_has_no_requests(): void
    {
        $outlet = User::factory()->outlet('Outlet Atap Langit')->create();

        $this->actingAs($outlet)
            ->get(route('outlet.dashboard'))
            ->assertOk()
            ->assertViewHas('totalRequests', 0)
            ->assertSee('Outlet Atap Langit')
            ->assertSee('Belum ada permintaan stok');
    }
}
