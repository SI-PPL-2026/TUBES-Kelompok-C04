<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockOut;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockOutController extends Controller
{
    public function index(): View
    {
        $stockOuts = StockOut::with(['ingredient', 'user'])
            ->latest('issued_date')
            ->latest('id')
            ->get();

        return view('stock-outs.index', compact('stockOuts'));
    }

    public function create(): View
    {
        $ingredients = Ingredient::orderBy('name')->get();

        return view('stock-outs.create', compact('ingredients'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'issued_date' => ['required', 'date'],
            'outlet_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated) {
            $ingredient = Ingredient::lockForUpdate()->findOrFail($validated['ingredient_id']);
            $requestedQty = (float) $validated['quantity'];
            $availableStock = (float) $ingredient->current_stock;

            if ($requestedQty > $availableStock) {
                throw ValidationException::withMessages([
                    'quantity' => 'Stok tidak mencukupi. Stok tersedia: ' . number_format($availableStock, 2, ',', '.') . " {$ingredient->unit}.",
                ]);
            }

            StockOut::create([
                ...$validated,
                'user_id' => auth()->id(),
            ]);

            $ingredient->decrement('current_stock', $requestedQty);
        });

        return redirect()
            ->route('stock-outs.index')
            ->with('status', 'Bahan keluar berhasil dicatat dan stok bahan baku telah dikurangi.');
    }

    public function edit(StockOut $stockOut): View
    {
        $ingredients = Ingredient::orderBy('name')->get();
        return view('stock-outs.edit', compact('stockOut', 'ingredients'));
    }

    public function update(Request $request, StockOut $stockOut): RedirectResponse
    {
        $validated = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'issued_date' => ['required', 'date'],
            'outlet_name' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $stockOut) {
            $oldIngredientId = $stockOut->ingredient_id;
            $oldQuantity = (float) $stockOut->quantity;
            $newQuantity = (float) $validated['quantity'];

            if ($oldIngredientId === (int) $validated['ingredient_id']) {
                $ingredient = Ingredient::lockForUpdate()->findOrFail($oldIngredientId);
                $projectedStock = (float) $ingredient->current_stock + $oldQuantity - $newQuantity;
                if ($projectedStock < 0) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Koreksi tidak dapat dilakukan. Stok yang tersedia setelah koreksi kurang dari nol.',
                    ]);
                }
                $ingredient->update(['current_stock' => $projectedStock]);
            } else {
                $oldIngredient = Ingredient::lockForUpdate()->findOrFail($oldIngredientId);
                $oldIngredient->increment('current_stock', $oldQuantity);

                $newIngredient = Ingredient::lockForUpdate()->findOrFail($validated['ingredient_id']);
                if ((float) $newIngredient->current_stock < $newQuantity) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok bahan baru tidak mencukupi. Stok tersedia: ' . number_format((float) $newIngredient->current_stock, 2, ',', '.') . " {$newIngredient->unit}.",
                    ]);
                }
                $newIngredient->decrement('current_stock', $newQuantity);
            }

            $stockOut->update([
                ...$validated,
                'user_id' => $stockOut->user_id,
            ]);
        });

        return redirect()->route('stock-outs.index')
            ->with('status', 'Koreksi bahan keluar berhasil disimpan dan stok telah disesuaikan.');
    }
}