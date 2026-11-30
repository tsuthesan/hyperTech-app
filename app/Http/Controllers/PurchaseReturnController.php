<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PurchaseReturnController extends Controller
{

    /**
     * List purchase returns.
     */
    public function index(Request $request)
    {
        $query = PurchaseReturn::with([
            'purchase.supplier',
            'creator',
            'processor',
        ])->latest();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('return_no', 'like', "%{$search}%")
                    ->orWhereHas('purchase', function ($purchaseQuery) use ($search) {
                        $purchaseQuery->where('purchase_no', 'like', "%{$search}%")
                            ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                                $supplierQuery->where('name', 'like', "%{$search}%");
                            });
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $returns = $query->paginate(15)->withQueryString();

        return view('purchase-returns.index', compact('returns'));
    }

    /**
     * Show the form for creating a return against a purchase.
     */
    public function create(Purchase $purchase)
    {
        if ($purchase->status !== 'received') {
            return back()->with('error', 'Only received purchases can be returned.');
        }

        $purchase->load('supplier', 'items.product');

        $purchaseItems = $purchase->items->map(function ($item) {
            $alreadyReturned = PurchaseReturnItem::where(
                'purchase_item_id',
                $item->id
            )->whereHas('purchaseReturn', function ($query) {
                $query->where('status', 'processed');
            })->sum('quantity');

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product->name ?? 'Unknown product',
                'product_code' => $item->product->product_code ?? '',
                'purchased_quantity' => $item->quantity,
                'returned_quantity' => $alreadyReturned,
                'available_quantity' => max(0, $item->quantity - $alreadyReturned),
                'unit_cost' => (float) $item->unit_cost,
            ];
        });

        return view('purchase-returns.create', compact(
            'purchase',
            'purchaseItems'
        ));
    }

    /**
     * Save a purchase return as a draft.
     */
    public function store(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'return_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_item_id' => [
                'required',
                'integer',
                'distinct',
                'exists:purchase_items,id',
            ],
            'items.*.quantity' => [
                'required',
                'integer',
                'min:1',
            ],
        ]);

        $return = DB::transaction(function () use (
            $validated,
            $purchase
        ) {
            $lockedPurchase = Purchase::whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->status !== 'received') {
                throw ValidationException::withMessages([
                    'purchase' => 'Only received purchases can be returned.',
                ]);
            }

            $return = PurchaseReturn::create([
                'purchase_id' => $lockedPurchase->id,
                'return_no' => 'PRN-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4)),
                'return_date' => $validated['return_date'],
                'sub_total' => 0,
                'notes' => $validated['notes'] ?? null,
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            $subtotal = 0;

            foreach ($validated['items'] as $row) {
                $purchaseItem = $lockedPurchase->items()
                    ->whereKey($row['purchase_item_id'])
                    ->lockForUpdate()
                    ->first();

                if (!$purchaseItem) {
                    throw ValidationException::withMessages([
                        'items' => 'A selected product does not belong to this purchase.',
                    ]);
                }

                $alreadyReturned = PurchaseReturnItem::where(
                    'purchase_item_id',
                    $purchaseItem->id
                )->whereHas('purchaseReturn', function ($query) {
                    $query->where('status', 'processed');
                })->sum('quantity');

                $available = $purchaseItem->quantity - $alreadyReturned;

                if ($row['quantity'] > $available) {
                    throw ValidationException::withMessages([
                        'items' => "You can return only {$available} more unit(s) of {$purchaseItem->product->name}.",
                    ]);
                }

                $unitCost = (float) $purchaseItem->unit_cost;
                $total = $unitCost * (int) $row['quantity'];

                $return->items()->create([
                    'purchase_item_id' => $purchaseItem->id,
                    'product_id' => $purchaseItem->product_id,
                    'quantity' => $row['quantity'],
                    'unit_cost' => $unitCost,
                    'total_price' => $total,
                ]);

                $subtotal += $total;
            }

            $return->update([
                'sub_total' => $subtotal,
            ]);

            return $return;
        });

        return redirect()
            ->route('purchase-returns.show', $return)
            ->with('success', 'Purchase return draft created successfully.');
    }

    /**
     * Display a purchase return.
     */
    public function show(PurchaseReturn $purchaseReturn)
    {
        $purchaseReturn->load([
            'purchase.supplier',
            'items.product',
            'items.purchaseItem',
            'creator',
            'processor',
        ]);

        return view('purchase-returns.show', compact('purchaseReturn'));
    }

    /**
     * Process a draft return and reduce stock.
     */
    public function process(PurchaseReturn $purchaseReturn)
    {
        DB::transaction(function () use ($purchaseReturn) {
            $return = PurchaseReturn::whereKey($purchaseReturn->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($return->status !== 'draft') {
                throw ValidationException::withMessages([
                    'return' => 'Only draft returns can be processed.',
                ]);
            }

            $purchase = Purchase::whereKey($return->purchase_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($purchase->status !== 'received') {
                throw ValidationException::withMessages([
                    'purchase' => 'The original purchase is not in received status.',
                ]);
            }

            $return->load('items.product');

            $returnTotal = 0;

            foreach ($return->items as $item) {
                $purchaseItem = $purchase->items()
                    ->whereKey($item->purchase_item_id)
                    ->lockForUpdate()
                    ->first();

                if (!$purchaseItem) {
                    throw ValidationException::withMessages([
                        'items' => 'The original purchase item could not be found.',
                    ]);
                }

                $alreadyReturned = PurchaseReturnItem::where(
                    'purchase_item_id',
                    $purchaseItem->id
                )->whereHas('purchaseReturn', function ($query) use ($return) {
                    $query->where('status', 'processed')
                        ->where('id', '!=', $return->id);
                })->sum('quantity');

                $available = $purchaseItem->quantity - $alreadyReturned;

                if ($item->quantity > $available) {
                    throw ValidationException::withMessages([
                        'items' => "The return quantity for {$item->product->name} exceeds the remaining returnable quantity.",
                    ]);
                }

                $product = Product::whereKey($item->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($product->stock_quantity < $item->quantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock to return {$item->product->name}. Available stock: {$product->stock_quantity}.",
                    ]);
                }

                // Reduce inventory because goods are being sent back to the supplier.
                $product->decrement('stock_quantity', $item->quantity);

                StockTransaction::create([
                    'product_id' => $product->id,
                    'type' => 'stock_out',
                    'quantity' => -$item->quantity,
                    'unit_price' => $item->unit_cost,
                    'note' => "Supplier purchase return {$return->return_no}",
                    'created_by' => auth()->id(),
                ]);

                $returnTotal += (float) $item->total_price;
            }

            $return->update([
                'sub_total' => $returnTotal,
                'status' => 'processed',
                'processed_at' => now(),
                'processed_by' => auth()->id(),
            ]);

            $newReturnTotal = (float) $purchase->return_total + $returnTotal;

            $newBalance = (float) $purchase->grand_total
                - (float) $purchase->amount_paid
                - $newReturnTotal
                + (float) $purchase->refund_total;

            $purchase->update([
                'return_total' => $newReturnTotal,
                'balance_amount' => $newBalance,
                'payment_status' => $newBalance <= 0
                    ? 'paid'
                    : ((float) $purchase->amount_paid > 0 ? 'partial' : 'unpaid'),
            ]);
        });

        return back()->with(
            'success',
            'Purchase return processed successfully. Stock and supplier balance updated.'
        );
    }
}
