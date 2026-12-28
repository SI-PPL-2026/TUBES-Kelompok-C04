<?php

namespace App\Http\Controllers;

use App\Models\OutletOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class OutletDashboardController extends Controller
{
    /**
     * S2PBI#2: Dashboard Outlet & Pemantauan Status Request Stok
     */
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $orders = OutletOrder::query()
            ->with('items.ingredient')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(10)
            ->get();

        $pendingCount = OutletOrder::where('user_id', $user->id)
            ->where('status', OutletOrder::STATUS_MENUNGGU_ACC)
            ->count();

        $inProgressCount = OutletOrder::where('user_id', $user->id)
            ->where('status', OutletOrder::STATUS_DALAM_PROSES_PENGAMBILAN)
            ->count();

        $completedCount = OutletOrder::where('user_id', $user->id)
            ->where('status', OutletOrder::STATUS_SELESAI)
            ->count();

        return view('outlet.dashboard', compact(
            'user',
            'orders',
            'pendingCount',
            'inProgressCount',
            'completedCount',
        ));
    }
}
