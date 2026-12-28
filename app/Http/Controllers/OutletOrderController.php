<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\OutletOrder;
use App\Models\StockOut;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OutletOrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        $orders = OutletOrder::query()
            ->with(['user', 'items.ingredient'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('order_number', 'like', "%{$search}%")
                    ->orWhere('outlet_name', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            }))
            ->when(array_key_exists($status, OutletOrder::statuses()), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $pendingCount = OutletOrder::where('status', OutletOrder::STATUS_MENUNGGU_ACC)->count();
        $inProgressCount = OutletOrder::where('status', OutletOrder::STATUS_DALAM_PROSES_PENGAMBILAN)->count();
        $completedCount = OutletOrder::where('status', OutletOrder::STATUS_SELESAI)->count();

        return view('outlet-orders.index', compact(
            'orders',
            'search',
            'status',
            'pendingCount',
            'inProgressCount',
            'completedCount',
        ));
    }

    public function show(OutletOrder $outletOrder): View
    {
        $outletOrder->load(['user', 'processor', 'items.ingredient.supplier']);

        return view('outlet-orders.show', compact('outletOrder'));
    }

    public function approve(Request $request, OutletOrder $outletOrder): RedirectResponse
    {
        if ($outletOrder->status !== OutletOrder::STATUS_MENUNGGU_ACC) {
            return redirect()
                ->route('outlet-orders.show', $outletOrder)
                ->with('error', 'Hanya pesanan berstatus Menunggu ACC yang dapat disetujui.');
        }

        $validated = $request->validate([
            'decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $outletOrder->update([
            'status' => OutletOrder::STATUS_DALAM_PROSES_PENGAMBILAN,
            'approved_at' => now(),
            'processed_by' => $request->user()->id,
            'decision_notes' => $validated['decision_notes'] ?? null,
        ]);

        return redirect()
            ->route('outlet-orders.show', $outletOrder)
            ->with('status', 'Pesanan disetujui. Status berubah menjadi Dalam Proses Pengambilan.');
    }

    public function decline(Request $request, OutletOrder $outletOrder): RedirectResponse
    {
        if ($outletOrder->status !== OutletOrder::STATUS_MENUNGGU_ACC) {
            return redirect()
                ->route('outlet-orders.show', $outletOrder)
                ->with('error', 'Hanya pesanan berstatus Menunggu ACC yang dapat ditolak.');
        }

        $validated = $request->validate([
            'decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $outletOrder->update([
            'status' => OutletOrder::STATUS_DITOLAK,
            'declined_at' => now(),
            'processed_by' => $request->user()->id,
            'decision_notes' => $validated['decision_notes'] ?? null,
        ]);

        return redirect()
            ->route('outlet-orders.show', $outletOrder)
            ->with('status', 'Pesanan outlet telah ditolak.');
    }

    public function pickup(Request $request, OutletOrder $outletOrder): RedirectResponse
    {
        if ($outletOrder->status !== OutletOrder::STATUS_DALAM_PROSES_PENGAMBILAN) {
            return redirect()
                ->route('outlet-orders.show', $outletOrder)
                ->with('error', 'Hanya pesanan Dalam Proses Pengambilan yang dapat dikonfirmasi sudah diambil.');
        }

        try {
            DB::transaction(function () use ($request, $outletOrder) {
                $outletOrder->load('items');

                $lockedIngredients = [];

                foreach ($outletOrder->items as $item) {
                    $ingredient = Ingredient::lockForUpdate()->findOrFail($item->ingredient_id);

                    if ((float) $ingredient->current_stock < (float) $item->quantity) {
                        $available = number_format((float) $ingredient->current_stock, 2, ',', '.');
                        $requested = number_format((float) $item->quantity, 2, ',', '.');

                        throw ValidationException::withMessages([
                            'pickup' => "Stok {$ingredient->name} tidak mencukupi (tersedia {$available} {$ingredient->unit}, diminta {$requested} {$ingredient->unit}).",
                        ]);
                    }

                    $lockedIngredients[$item->id] = $ingredient;
                }

                foreach ($outletOrder->items as $item) {
                    $ingredient = $lockedIngredients[$item->id];
                    $ingredient->decrement('current_stock', (float) $item->quantity);

                    StockOut::create([
                        'ingredient_id' => $ingredient->id,
                        'user_id' => $request->user()->id,
                        'quantity' => $item->quantity,
                        'issued_date' => now()->toDateString(),
                        'outlet_name' => $outletOrder->outlet_name,
                        'notes' => "Pengambilan pesanan {$outletOrder->order_number}",
                    ]);
                }

                $outletOrder->update([
                    'status' => OutletOrder::STATUS_SELESAI,
                    'picked_up_at' => now(),
                    'processed_by' => $request->user()->id,
                ]);
            });
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?? 'Stok tidak mencukupi.';

            return redirect()
                ->route('outlet-orders.show', $outletOrder)
                ->with('error', $message);
        }

        return redirect()
            ->route('outlet-orders.show', $outletOrder)
            ->with('status', 'Pengambilan bahan dikonfirmasi. Stok gudang berkurang dan tercatat di Bahan Keluar.');
    }
}
