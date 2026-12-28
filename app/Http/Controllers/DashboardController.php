<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\OutletOrder;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Supplier;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('dashboard', [
            'ingredientCount' => Ingredient::count(),
            'supplierCount' => Supplier::count(),
            'lowStockCount' => Ingredient::lowStock()->count(),
            'outOfStockCount' => Ingredient::outOfStock()->count(),
            'pendingOutletOrdersCount' => OutletOrder::where('status', OutletOrder::STATUS_MENUNGGU_ACC)->count(),
            'inProgressOutletOrdersCount' => OutletOrder::where('status', OutletOrder::STATUS_DALAM_PROSES_PENGAMBILAN)->count(),
            'recentOutletOrders' => OutletOrder::with(['user', 'items'])->latest()->limit(5)->get(),
            'stockSummary' => Ingredient::with('supplier')
                ->orderByRaw('CASE WHEN current_stock <= 0 THEN 0 WHEN current_stock < minimum_stock THEN 1 ELSE 2 END')
                ->orderBy('name')
                ->get(),
            'recentStockIns' => StockIn::with(['ingredient', 'supplier', 'user'])
                ->latest('received_date')
                ->latest('id')
                ->limit(10)
                ->get(),
            'recentStockOuts' => StockOut::with(['ingredient', 'user'])
                ->latest('issued_date')
                ->latest('id')
                ->limit(10)
                ->get(),
        ]);
    }
}
