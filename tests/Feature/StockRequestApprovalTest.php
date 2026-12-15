<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\StockOut;
use App\Models\StockRequest;
use App\Models\StockRequestItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockRequestApprovalTest extends TestCase
{
    use RefreshDatabase;

    private function createPendingRequest(User $outletUser, Ingredient $ingredient, float $quantity = 5.00): StockRequest
    {
        $stockRequest = StockRequest::create([
            'request_number' => 'REQ-TEST-001',
            'user_id' => $outletUser->id,
            'outlet_name' => $outletUser->outlet_name ?? 'Outlet Pusat',
            'request_date' => now()->toDateString(),
            'status' => StockRequest::STATUS_PENDING,
            'notes' => 'Butuh segera untuk operasional',
        ]);

        StockRequestItem::create([
            'stock_request_id' => $stockRequest->id,
            'ingredient_id' => $ingredient->id,
            'quantity' => $quantity,
        ]);

        return $stockRequest;
    }

    public function test_outlet_user_cannot_access_purchasing_stock_request_endpoints(): void
    {
        $outletUser = User::factory()->create([
            'role' => User::ROLE_OUTLET,
            'outlet_name' => 'Outlet Dago',
        ]);

        $ingredient = Ingredient::create([
            'code' => 'BHN-001',
            'name' => 'Biji Kopi Arabica',
            'category' => 'Kopi',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 20,
        ]);

        $stockRequest = $this->createPendingRequest($outletUser, $ingredient, 5);

        $this->actingAs($outletUser)->get(route('stock-requests.index'))->assertForbidden();
        $this->actingAs($outletUser)->get(route('stock-requests.show', $stockRequest))->assertForbidden();
        $this->actingAs($outletUser)->post(route('stock-requests.approve', $stockRequest))->assertForbidden();
        $this->actingAs($outletUser)->post(route('stock-requests.reject', $stockRequest), [
            'review_notes' => 'Ditolak',
        ])->assertForbidden();
    }

    public function test_purchasing_can_approve_request_which_records_stock_out_and_decrements_stock(): void
    {
        $purchasing = User::factory()->create(['role' => User::ROLE_PURCHASING]);
        $outletUser = User::factory()->create([
            'role' => User::ROLE_OUTLET,
            'outlet_name' => 'Outlet Dago',
        ]);

        $ingredient = Ingredient::create([
            'code' => 'BHN-002',
            'name' => 'Susu UHT',
            'category' => 'Dairy',
            'unit' => 'liter',
            'minimum_stock' => 10,
            'current_stock' => 30,
        ]);

        $stockRequest = $this->createPendingRequest($outletUser, $ingredient, 12.5);

        $response = $this->actingAs($purchasing)->post(route('stock-requests.approve', $stockRequest), [
            'review_notes' => 'Siap diambil di gudang',
        ]);

        $response->assertRedirect(route('stock-requests.show', $stockRequest));
        $response->assertSessionHas('status');

        $stockRequest->refresh();
        $ingredient->refresh();

        $this->assertSame(StockRequest::STATUS_APPROVED, $stockRequest->status);
        $this->assertSame($purchasing->id, $stockRequest->reviewed_by);
        $this->assertNotNull($stockRequest->reviewed_at);
        $this->assertSame('Siap diambil di gudang', $stockRequest->review_notes);
        $this->assertEquals(17.50, (float) $ingredient->current_stock);

        $this->assertDatabaseHas('stock_outs', [
            'ingredient_id' => $ingredient->id,
            'user_id' => $purchasing->id,
            'quantity' => 12.50,
            'outlet_name' => 'Outlet Dago',
        ]);
    }

    public function test_double_approve_is_prevented(): void
    {
        $purchasing = User::factory()->create(['role' => User::ROLE_PURCHASING]);
        $outletUser = User::factory()->create([
            'role' => User::ROLE_OUTLET,
            'outlet_name' => 'Outlet Dago',
        ]);

        $ingredient = Ingredient::create([
            'code' => 'BHN-003',
            'name' => 'Gula Aren',
            'category' => 'Pemanis',
            'unit' => 'kg',
            'minimum_stock' => 5,
            'current_stock' => 25,
        ]);

        $stockRequest = $this->createPendingRequest($outletUser, $ingredient, 5);

        $this->actingAs($purchasing)->post(route('stock-requests.approve', $stockRequest));

        $secondResponse = $this->actingAs($purchasing)->post(route('stock-requests.approve', $stockRequest));
        $secondResponse->assertSessionHasErrors('status');

        $ingredient->refresh();
        $this->assertEquals(20.00, (float) $ingredient->current_stock);
        $this->assertSame(1, StockOut::where('ingredient_id', $ingredient->id)->count());
    }

    public function test_approve_fails_and_rolls_back_when_stock_is_insufficient(): void
    {
        $purchasing = User::factory()->create(['role' => User::ROLE_PURCHASING]);
        $outletUser = User::factory()->create([
            'role' => User::ROLE_OUTLET,
            'outlet_name' => 'Outlet Dago',
        ]);

        $ingredient = Ingredient::create([
            'code' => 'BHN-004',
            'name' => 'Sirup Vanilla',
            'category' => 'Sirup',
            'unit' => 'botol',
            'minimum_stock' => 3,
            'current_stock' => 4,
        ]);

        $stockRequest = $this->createPendingRequest($outletUser, $ingredient, 10);

        $response = $this->actingAs($purchasing)->post(route('stock-requests.approve', $stockRequest));
        $response->assertSessionHasErrors('stock');

        $stockRequest->refresh();
        $ingredient->refresh();

        $this->assertSame(StockRequest::STATUS_PENDING, $stockRequest->status);
        $this->assertNull($stockRequest->reviewed_by);
        $this->assertEquals(4.00, (float) $ingredient->current_stock);
        $this->assertSame(0, StockOut::count());
    }

    public function test_purchasing_can_reject_pending_request_with_notes(): void
    {
        $purchasing = User::factory()->create(['role' => User::ROLE_PURCHASING]);
        $outletUser = User::factory()->create([
            'role' => User::ROLE_OUTLET,
            'outlet_name' => 'Outlet Dago',
        ]);

        $ingredient = Ingredient::create([
            'code' => 'BHN-005',
            'name' => 'Matcha Powder',
            'category' => 'Bubuk',
            'unit' => 'kg',
            'minimum_stock' => 2,
            'current_stock' => 10,
        ]);

        $stockRequest = $this->createPendingRequest($outletUser, $ingredient, 3);

        $response = $this->actingAs($purchasing)->post(route('stock-requests.reject', $stockRequest), [
            'review_notes' => 'Stok dialokasikan untuk event',
        ]);

        $response->assertRedirect(route('stock-requests.show', $stockRequest));
        $response->assertSessionHas('status');

        $stockRequest->refresh();
        $ingredient->refresh();

        $this->assertSame(StockRequest::STATUS_REJECTED, $stockRequest->status);
        $this->assertSame($purchasing->id, $stockRequest->reviewed_by);
        $this->assertNotNull($stockRequest->reviewed_at);
        $this->assertSame('Stok dialokasikan untuk event', $stockRequest->review_notes);
        $this->assertEquals(10.00, (float) $ingredient->current_stock);
        $this->assertSame(0, StockOut::count());
    }
}
