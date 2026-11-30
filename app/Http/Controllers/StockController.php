<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockController extends Controller
{
    /**
     * Display stock transaction history.
     */
    public function index(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'type' => [
                'nullable',
                Rule::in([
                    'stock_in',
                    'stock_out',
                    'adjustment',
                    'sale',
                    'return',
                ]),
            ],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $query = StockTransaction::with(['product', 'creator']);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('product_code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $transactions = $query->latest()
            ->paginate(15)
            ->withQueryString();

        $totalProducts = Product::count();

        $lowStockCount = Product::whereColumn(
            'stock_quantity',
            '<=',
            'min_stock_quantity'
        )->count();

        $outOfStockCount = Product::where('stock_quantity', '<=', 0)
            ->count();

        return view('stock.index', compact(
            'transactions',
            'totalProducts',
            'lowStockCount',
            'outOfStockCount'
        ));
    }

    /**
     * Display stock transaction form.
     */
    public function create()
    {
        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'product_code',
                'name',
                'unit',
                'stock_quantity',
                'min_stock_quantity',
                'cost_price',
            ]);

        return view('stock.create', compact('products'));
    }

    /**
     * Save stock transaction.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'integer',
                'exists:products,id',
            ],

            'type' => [
                'required',
                Rule::in([
                    'stock_in',
                    'stock_out',
                    'adjustment',
                ]),
            ],

            'quantity' => [
                'required',
                'integer',
                'min:1',
            ],

            'unit_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        // Check permissions before processing.
        if (
            $validated['type'] === 'stock_in' &&
            !auth()->user()->can('stock.receive')
        ) {
            abort(403, 'You do not have permission to receive stock.');
        }

        if (
            in_array($validated['type'], ['stock_out', 'adjustment']) &&
            !auth()->user()->can('stock.adjust')
        ) {
            abort(403, 'You do not have permission to adjust stock.');
        }

        DB::transaction(function () use ($validated) {

            // Lock the product row.
            $product = Product::whereKey($validated['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $quantity = (int) $validated['quantity'];

            $oldStock = (int) $product->stock_quantity;

            // Default transaction quantity.
            $transactionQuantity = $quantity;

            /*
             * STOCK IN
             * Add quantity to current stock.
             */
            if ($validated['type'] === 'stock_in') {

                $product->stock_quantity = $oldStock + $quantity;

                $transactionQuantity = $quantity;
            }

            /*
             * STOCK OUT
             * Deduct quantity from current stock.
             */
            elseif ($validated['type'] === 'stock_out') {

                if ($oldStock < $quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Insufficient stock. Available quantity: '
                            . $oldStock,
                    ]);
                }

                $product->stock_quantity = $oldStock - $quantity;

                // Negative quantity for stock movement history.
                $transactionQuantity = -$quantity;
            }

            /*
             * ADJUSTMENT
             * Quantity entered is the actual physical stock.
             */
            elseif ($validated['type'] === 'adjustment') {

                $newStock = $quantity;

                // Difference between physical and system stock.
                $transactionQuantity = $newStock - $oldStock;

                $product->stock_quantity = $newStock;
            }

            $product->save();

            // Save transaction history.
            StockTransaction::create([
                'product_id' => $product->id,
                'type' => $validated['type'],
                'quantity' => $transactionQuantity,
                'unit_price' => $validated['type'] === 'stock_in'
                    ? ($validated['unit_price'] ?? null)
                    : null,
                'note' => $validated['note'] ?? null,
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()
            ->route('stock.index')
            ->with('success', 'Stock transaction completed successfully.');
    }
}
