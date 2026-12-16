<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockIn;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockInController extends Controller
{
    public function index(): View
    {
        $stockIns = StockIn::with(['ingredient', 'supplier', 'user'])
            ->latest('received_date')
            ->latest('id')
            ->get();

        return view('stock-ins.index', compact('stockIns'));
    }

    public function create(): View
    {
        $ingredients = Ingredient::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('stock-ins.create', compact('ingredients', 'suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'received_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated) {
            StockIn::create([
                ...$validated,
                'user_id' => auth()->id(),
            ]);

            $ingredient = Ingredient::lockForUpdate()->findOrFail($validated['ingredient_id']);
            $ingredient->increment('current_stock', (float) $validated['quantity']);
        });

        return redirect()
            ->route('stock-ins.index')
            ->with('status', 'Bahan masuk berhasil dicatat dan stok bahan baku telah ditambahkan.');
    }

    public function edit(StockIn $stockIn): View
    {
        $ingredients = Ingredient::orderBy('name')->get();
        $suppliers = Supplier::orderBy('name')->get();

        return view('stock-ins.edit', compact('stockIn', 'ingredients', 'suppliers'));
    }

    public function update(Request $request, StockIn $stockIn): RedirectResponse
    {
        $validated = $request->validate([
            'ingredient_id' => ['required', 'exists:ingredients,id'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'received_date' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $stockIn) {
            $oldIngredientId = $stockIn->ingredient_id;
            $oldQuantity = (float) $stockIn->quantity;
            $newQuantity = (float) $validated['quantity'];

            if ($oldIngredientId === (int) $validated['ingredient_id']) {
                $ingredient = Ingredient::lockForUpdate()->findOrFail($oldIngredientId);
                $projectedStock = (float) $ingredient->current_stock - $oldQuantity + $newQuantity;

                if ($projectedStock < 0) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Koreksi tidak dapat dilakukan karena stok hasil koreksi menjadi kurang dari nol.',
                    ]);
                }

                $ingredient->update(['current_stock' => $projectedStock]);
            } else {
                $oldIngredient = Ingredient::lockForUpdate()->findOrFail($oldIngredientId);
                $projectedOldStock = (float) $oldIngredient->current_stock - $oldQuantity;
                if ($projectedOldStock < 0) {
                    throw ValidationException::withMessages([
                        'ingredient_id' => 'Koreksi tidak dapat memindahkan bahan karena stok lama akan menjadi kurang dari nol.',
                    ]);
                }
                $oldIngredient->decrement('current_stock', $oldQuantity);

                $newIngredient = Ingredient::lockForUpdate()->findOrFail($validated['ingredient_id']);
                $newIngredient->increment('current_stock', $newQuantity);
            }

            $stockIn->update($validated);
        });

        return redirect()
            ->route('stock-ins.index')
            ->with('status', 'Koreksi bahan masuk berhasil disimpan dan stok telah disesuaikan.');
    }
}