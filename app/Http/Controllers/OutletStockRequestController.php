<?php

namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\StockRequest;
use App\Models\StockRequestItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OutletStockRequestController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));

        if ($status !== '' && ! in_array($status, StockRequest::statuses(), true)) {
            $status = '';
        }

        $requests = StockRequest::query()
            ->forOutlet($user)
            ->with(['items.ingredient', 'reviewer'])
            ->withCount('items')
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery->where('request_number', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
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

        return view('outlet.requests.index', [
            'user' => $user,
            'requests' => $requests,
            'search' => $search,
            'status' => $status,
            'statusLabels' => StockRequest::statusLabels(),
        ]);
    }

    public function create(Request $request): View
    {
        $ingredients = Ingredient::query()
            ->orderBy('name')
            ->get();

        return view('outlet.requests.create', [
            'user' => $request->user(),
            'ingredients' => $ingredients,
            'suggestedRequestNumber' => $this->generateRequestNumber(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'request_number' => ['nullable', 'string', 'max:50', 'unique:stock_requests,request_number'],
            'request_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.ingredient_id' => ['required', 'integer', 'exists:ingredients,id', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
        ], [
            'items.required' => 'Minimal pilih 1 bahan baku yang dibutuhkan.',
            'items.min' => 'Minimal pilih 1 bahan baku yang dibutuhkan.',
            'items.*.ingredient_id.required' => 'Bahan baku wajib dipilih.',
            'items.*.ingredient_id.exists' => 'Bahan baku yang dipilih tidak valid.',
            'items.*.ingredient_id.distinct' => 'Bahan baku yang sama tidak boleh dipilih duplikat dalam satu request.',
            'items.*.quantity.required' => 'Jumlah kebutuhan wajib diisi.',
            'items.*.quantity.min' => 'Jumlah kebutuhan minimal 0,01.',
        ]);

        $requestNumber = filled($validated['request_number'] ?? null)
            ? trim((string) $validated['request_number'])
            : $this->generateRequestNumber();

        $outletName = filled($user->outlet_name)
            ? (string) $user->outlet_name
            : (string) $user->name;

        $stockRequest = DB::transaction(function () use ($user, $outletName, $requestNumber, $validated) {
            $created = StockRequest::query()->create([
                'request_number' => $requestNumber,
                'user_id' => $user->id,
                'outlet_name' => $outletName,
                'request_date' => $validated['request_date'],
                'status' => StockRequest::STATUS_PENDING,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                StockRequestItem::query()->create([
                    'stock_request_id' => $created->id,
                    'ingredient_id' => (int) $item['ingredient_id'],
                    'quantity' => (float) $item['quantity'],
                ]);
            }

            return $created;
        });

        return redirect()
            ->route('outlet.requests.show', $stockRequest)
            ->with('status', "Request stok {$stockRequest->request_number} berhasil dikirim ke Purchasing dan menunggu ACC.");
    }

    public function show(Request $request, StockRequest $stockRequest): View
    {
        $user = $request->user();

        $isOwner = (int) $stockRequest->user_id === (int) $user->id
            || (filled($user->outlet_name) && $stockRequest->outlet_name === $user->outlet_name);

        abort_unless($isOwner, 403);

        $stockRequest->load(['items.ingredient', 'user', 'reviewer']);

        return view('outlet.requests.show', [
            'user' => $user,
            'stockRequest' => $stockRequest,
        ]);
    }

    private function generateRequestNumber(): string
    {
        do {
            $number = 'REQ-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
        } while (StockRequest::query()->where('request_number', $number)->exists());

        return $number;
    }
}