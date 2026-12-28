<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockIn;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $ingredients = Ingredient::query()
            ->with('supplier')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%")
                    ->orWhereHas('supplier', fn ($q) => $q->where('name', 'like', "%{$search}%"));
            }))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $lowStockCount = Ingredient::lowStock()->count();

        return view('ingredients.index', compact('ingredients', 'search', 'lowStockCount'));
    }

    public function create(): View
    {
        $suppliers = Supplier::orderBy('name')->get();

        return view('ingredients.create', compact('suppliers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:ingredients,code'],
            'name' => ['required', 'string', 'max:160'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'category' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'minimum_stock' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'incoming_quantity' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'received_date' => ['required', 'date'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            $incomingQty = (float) $validated['incoming_quantity'];

            $ingredient = Ingredient::create([
                'code' => $validated['code'],
                'name' => $validated['name'],
                'supplier_id' => $validated['supplier_id'],
                'category' => $validated['category'],
                'unit' => $validated['unit'],
                'minimum_stock' => $validated['minimum_stock'],
                'current_stock' => $incomingQty,
                'description' => $validated['description'] ?? null,
            ]);

            if ($incomingQty > 0) {
                StockIn::create([
                    'ingredient_id' => $ingredient->id,
                    'supplier_id' => $validated['supplier_id'],
                    'user_id' => $request->user()->id,
                    'quantity' => $incomingQty,
                    'received_date' => $validated['received_date'],
                    'notes' => ($validated['description'] ?? null) ?: 'Pencatatan bahan baku masuk awal',
                ]);
            }
        });

        return redirect()
            ->route('ingredients.index')
            ->with('status', 'Bahan baku masuk berhasil dicatat.');
    }

    public function edit(Ingredient $ingredient): View
    {
        $suppliers = Supplier::orderBy('name')->get();

        return view('ingredients.edit', compact('ingredient', 'suppliers'));
    }

    public function update(Request $request, Ingredient $ingredient): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:ingredients,code,'.$ingredient->id],
            'name' => ['required', 'string', 'max:160'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'category' => ['required', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'minimum_stock' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'incoming_quantity' => ['nullable', 'numeric', 'gt:0', 'max:9999999999.99'],
            'received_date' => ['nullable', 'date'],
            'incoming_notes' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $ingredient, $validated) {
            $ingredient->update([
                'code' => $validated['code'],
                'name' => $validated['name'],
                'supplier_id' => $validated['supplier_id'],
                'category' => $validated['category'],
                'unit' => $validated['unit'],
                'minimum_stock' => $validated['minimum_stock'],
                'description' => $validated['description'] ?? null,
            ]);

            if ($request->filled('incoming_quantity') && (float) $validated['incoming_quantity'] > 0) {
                $qty = (float) $validated['incoming_quantity'];
                $ingredient->increment('current_stock', $qty);

                StockIn::create([
                    'ingredient_id' => $ingredient->id,
                    'supplier_id' => $validated['supplier_id'],
                    'user_id' => $request->user()->id,
                    'quantity' => $qty,
                    'received_date' => $validated['received_date'] ?? now()->toDateString(),
                    'notes' => ($validated['incoming_notes'] ?? null) ?: 'Penambahan stok bahan baku masuk',
                ]);
            }
        });

        return redirect()
            ->route('ingredients.index')
            ->with('status', 'Data bahan baku masuk berhasil diperbarui.');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        if ($ingredient->outletOrderItems()->exists() || $ingredient->purchaseOrderItems()->exists()) {
            return redirect()
                ->route('ingredients.index')
                ->with('error', 'Bahan baku tidak dapat dihapus karena masih digunakan pada riwayat pesanan.');
        }

        $ingredient->delete();

        return redirect()
            ->route('ingredients.index')
            ->with('status', 'Data bahan baku berhasil dihapus.');
    }
}
