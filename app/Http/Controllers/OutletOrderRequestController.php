<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\OutletOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OutletOrderRequestController extends Controller
{
    public function create(): View
    {
        $ingredients = Ingredient::with('supplier')->orderBy('name')->get();

        return view('outlet.orders.create', compact('ingredients'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => ['required', 'exists:ingredients,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ]);

        $mergedItems = [];
        foreach ($validated['items'] as $item) {
            $ingredientId = (int) $item['ingredient_id'];
            $mergedItems[$ingredientId] = ($mergedItems[$ingredientId] ?? 0.0) + (float) $item['quantity'];
        }

        DB::transaction(function () use ($request, $validated, $mergedItems) {
            $user = $request->user();

            $order = OutletOrder::create([
                'order_number' => OutletOrder::generateOrderNumber(),
                'user_id' => $user->id,
                'outlet_name' => $user->outlet_name ?: $user->name,
                'status' => OutletOrder::STATUS_MENUNGGU_ACC,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($mergedItems as $ingredientId => $quantity) {
                $order->items()->create([
                    'ingredient_id' => $ingredientId,
                    'quantity' => $quantity,
                ]);
            }
        });

        return redirect()
            ->route('outlet.dashboard')
            ->with('status', 'Pesanan bahan baku berhasil dikirim ke tim Purchasing.');
    }

    public function show(Request $request, OutletOrder $outletOrder): View
    {
        if ($outletOrder->user_id !== $request->user()->id) {
            abort(403, 'Anda tidak memiliki akses ke pesanan ini.');
        }

        $outletOrder->load(['items.ingredient', 'processor']);

        return view('outlet.orders.show', compact('outletOrder'));
    }
}
