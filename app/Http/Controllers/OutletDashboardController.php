<?php

namespace App\Http\Controllers;

use App\Models\StockRequest;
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
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if ($status !== '' && ! in_array($status, StockRequest::statuses(), true)) {
            $status = '';
        }

        $statusCounts = StockRequest::query()
            ->forOutlet($user)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $pendingCount = (int) ($statusCounts[StockRequest::STATUS_PENDING] ?? 0);
        $approvedCount = (int) ($statusCounts[StockRequest::STATUS_APPROVED] ?? 0);
        $completedCount = (int) ($statusCounts[StockRequest::STATUS_COMPLETED] ?? 0);
        $rejectedCount = (int) ($statusCounts[StockRequest::STATUS_REJECTED] ?? 0);
        $totalRequests = $pendingCount + $approvedCount + $completedCount + $rejectedCount;

        $requests = StockRequest::query()
            ->forOutlet($user)
            ->with(['items.ingredient', 'reviewer'])
            ->withCount('items')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('request_number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhere('review_notes', 'like', "%{$search}%")
                        ->orWhereHas('items.ingredient', function ($ingredientQuery) use ($search) {
                            $ingredientQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%");
                        });
                });
            })
            ->latest('request_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $createRequestUrl = Route::has('outlet.requests.create')
            ? route('outlet.requests.create')
            : null;

        return view('outlet.dashboard', [
            'user' => $user,
            'requests' => $requests,
            'search' => $search,
            'status' => $status,
            'statusLabels' => StockRequest::statusLabels(),
            'totalRequests' => $totalRequests,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'completedCount' => $completedCount,
            'rejectedCount' => $rejectedCount,
            'createRequestUrl' => $createRequestUrl,
        ]);
    }
}
