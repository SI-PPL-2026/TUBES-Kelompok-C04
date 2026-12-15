<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockOut;
use App\Models\StockRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockRequestController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $requests = StockRequest::query()
            ->with(['user', 'reviewer', 'items.ingredient'])
            ->withCount('items')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('request_number', 'like', "%{$search}%")
                        ->orWhere('outlet_name', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhereHas('items.ingredient', function ($ingredientQuery) use ($search) {
                            $ingredientQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($status, StockRequest::statuses(), true), function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest('request_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('stock-requests.index', [
            'requests' => $requests,
            'search' => $search,
            'status' => $status,
            'statusLabels' => StockRequest::statusLabels(),
        ]);
    }

    public function show(StockRequest $stockRequest): View
    {
        $stockRequest->load(['user', 'reviewer', 'items.ingredient']);

        return view('stock-requests.show', [
            'stockRequest' => $stockRequest,
        ]);
    }

    public function approve(Request $request, StockRequest $stockRequest): RedirectResponse
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $stockRequest) {
            $lockedRequest = StockRequest::with('items')
                ->lockForUpdate()
                ->findOrFail($stockRequest->id);

            if ($lockedRequest->status !== StockRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Request stok sudah diproses sebelumnya dan tidak dapat disetujui ulang.',
                ]);
            }

            $lockedIngredients = [];
            $insufficientMessages = [];

            foreach ($lockedRequest->items as $item) {
                $ingredient = Ingredient::lockForUpdate()->findOrFail($item->ingredient_id);
                $lockedIngredients[$item->id] = $ingredient;

                $requestedQty = (float) $item->quantity;
                $availableStock = (float) $ingredient->current_stock;

                if ($requestedQty > $availableStock) {
                    $insufficientMessages[] = "{$ingredient->name} (diminta: "
                        . number_format($requestedQty, 2, ',', '.')
                        . " {$ingredient->unit}, tersedia: "
                        . number_format($availableStock, 2, ',', '.')
                        . " {$ingredient->unit})";
                }
            }

            if ($insufficientMessages !== []) {
                throw ValidationException::withMessages([
                    'stock' => 'Stok bahan baku tidak mencukupi untuk: ' . implode('; ', $insufficientMessages) . '.',
                ]);
            }

            $reviewNotes = $validated['review_notes'] ?? null;
            $noteText = "ACC Request {$lockedRequest->request_number}"
                . (filled($reviewNotes) ? " - {$reviewNotes}" : '');

            foreach ($lockedRequest->items as $item) {
                $ingredient = $lockedIngredients[$item->id];
                $requestedQty = (float) $item->quantity;

                StockOut::create([
                    'ingredient_id' => $ingredient->id,
                    'user_id' => auth()->id(),
                    'quantity' => $requestedQty,
                    'issued_date' => now()->toDateString(),
                    'outlet_name' => $lockedRequest->outlet_name,
                    'notes' => $noteText,
                ]);

                $ingredient->decrement('current_stock', $requestedQty);
            }

            $lockedRequest->update([
                'status' => StockRequest::STATUS_APPROVED,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $reviewNotes,
            ]);
        });

        return redirect()
            ->route('stock-requests.show', $stockRequest)
            ->with('status', 'Request stok berhasil di-ACC, bahan keluar telah dicatat, dan stok gudang telah dikurangi.');
    }

    public function reject(Request $request, StockRequest $stockRequest): RedirectResponse
    {
        $validated = $request->validate([
            'review_notes' => ['required', 'string', 'max:1000'],
        ], [
            'review_notes.required' => 'Alasan penolakan wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $stockRequest) {
            $lockedRequest = StockRequest::lockForUpdate()->findOrFail($stockRequest->id);

            if ($lockedRequest->status !== StockRequest::STATUS_PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'Request stok sudah diproses sebelumnya dan tidak dapat ditolak.',
                ]);
            }

            $lockedRequest->update([
                'status' => StockRequest::STATUS_REJECTED,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'],
            ]);
        });

        return redirect()
            ->route('stock-requests.show', $stockRequest)
            ->with('status', 'Request stok telah ditolak.');
    }
}
