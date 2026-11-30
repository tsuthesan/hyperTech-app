<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchasePayment;
use App\Models\StockTransaction;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Purchase List
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $query = Purchase::with(['supplier', 'creator'])
            ->latest('purchase_date');

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplier) use ($search) {
                        $supplier->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('from_date')) {
            $query->whereDate('purchase_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('purchase_date', '<=', $request->to_date);
        }

        $purchases = $query->paginate(15)->withQueryString();

        $summaryQuery = Purchase::where('status', '!=', 'cancelled');

        $summary = [
            'total' => (clone $summaryQuery)->sum('grand_total'),
            'paid' => (clone $summaryQuery)->sum('amount_paid'),
            'returns' => (clone $summaryQuery)->sum('return_total'),
            'refunds' => (clone $summaryQuery)->sum('refund_total'),
            'balance' => (clone $summaryQuery)->sum('balance_amount'),
            'pending' => Purchase::where('status', 'draft')->count(),
        ];

        return view('purchases.index', compact('purchases', 'summary'));
    }


    /*
    |--------------------------------------------------------------------------
    | Create Purchase
    |--------------------------------------------------------------------------
    */

    public function create()
    {
        $suppliers = Supplier::orderBy('name')->get();

        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'product_code',
                'name',
                'unit',
                'cost_price',
                'stock_quantity',
            ]);

        return view('purchases.create', compact('suppliers', 'products'));
    }


    /*
    |--------------------------------------------------------------------------
    | Store Purchase
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'distinct',
                'exists:products,id',
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        $purchase = DB::transaction(function () use ($validated) {

            $subTotal = collect($validated['items'])->sum(
                fn ($item) =>
                    (float) $item['quantity'] * (float) $item['unit_cost']
            );

            $discount = (float) ($validated['discount'] ?? 0);
            $tax = (float) ($validated['tax'] ?? 0);

            if ($discount > $subTotal) {
                throw ValidationException::withMessages([
                    'discount' => 'Discount cannot exceed the subtotal.',
                ]);
            }

            $grandTotal = max(0, $subTotal - $discount + $tax);

            $purchase = Purchase::create([
                'purchase_no' => $this->generatePurchaseNumber(),
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],

                'sub_total' => $subTotal,
                'discount' => $discount,
                'tax' => $tax,
                'grand_total' => $grandTotal,

                'amount_paid' => 0,
                'return_total' => 0,
                'refund_total' => 0,
                'balance_amount' => $grandTotal,

                'payment_status' => 'unpaid',
                'status' => 'draft',

                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                $quantity = (int) $item['quantity'];
                $unitCost = (float) $item['unit_cost'];

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_price' => $quantity * $unitCost,
                ]);
            }

            return $purchase;
        });

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Purchase created successfully. Receive it to update stock.');
    }


    /*
    |--------------------------------------------------------------------------
    | Show Purchase
    |--------------------------------------------------------------------------
    */

    public function show(Purchase $purchase)
    {
        $purchase->load([
            'supplier',
            'items.product',
            'payments.receiver',
            'returns.items.product',
            'returns.creator',
            'refunds.receiver',
            'refunds.purchaseReturn',
            'creator',
        ]);

        return view('purchases.show', compact('purchase'));
    }


    /*
    |--------------------------------------------------------------------------
    | Receive Purchase
    |--------------------------------------------------------------------------
    */

    public function receive(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {

            $lockedPurchase = Purchase::whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->status !== 'draft') {
                throw ValidationException::withMessages([
                    'purchase' => 'Only draft purchases can be received.',
                ]);
            }

            $lockedPurchase->load('items');

            foreach ($lockedPurchase->items as $item) {

                $product = Product::whereKey($item->product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $product->stock_quantity += $item->quantity;
                $product->cost_price = $item->unit_cost;
                $product->save();

                StockTransaction::create([
                    'product_id' => $product->id,
                    'type' => 'stock_in',
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_cost,
                    'note' => 'Purchase received: '
                        . $lockedPurchase->purchase_no,
                    'created_by' => auth()->id(),
                ]);
            }

            $lockedPurchase->update([
                'status' => 'received',
            ]);
        });

        return back()->with(
            'success',
            'Purchase received. Product stock has been updated.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Record Supplier Payment
    |--------------------------------------------------------------------------
    */

    public function recordPayment(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_date' => ['required', 'date'],
            'payment_method' => [
                'required',
                'in:cash,bank_transfer,cheque',
            ],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $purchase) {

            $lockedPurchase = Purchase::whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->status !== 'received') {
                throw ValidationException::withMessages([
                    'amount' => 'Payments can only be recorded for received purchases.',
                ]);
            }

            $amountPaid = (float) $lockedPurchase->amount_paid;
            $returnTotal = (float) $lockedPurchase->return_total;
            $refundTotal = (float) $lockedPurchase->refund_total;

            /*
             * Positive balance = amount payable to supplier.
             * Negative balance = supplier owes money to us.
             */
            $balance = (float) $lockedPurchase->grand_total
                - $amountPaid
                - $returnTotal
                + $refundTotal;

            $amount = (float) $validated['amount'];

            if ($balance <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'There is no outstanding amount payable to this supplier.',
                ]);
            }

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment cannot exceed the outstanding balance of Rs. '
                        . number_format($balance, 2),
                ]);
            }

            PurchasePayment::create([
                'purchase_id' => $lockedPurchase->id,
                'amount' => $amount,
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'received_by' => auth()->id(),
            ]);

            $newPaid = $amountPaid + $amount;

            $newBalance = (float) $lockedPurchase->grand_total
                - $newPaid
                - $returnTotal
                + $refundTotal;

            $lockedPurchase->update([
                'amount_paid' => $newPaid,
                'balance_amount' => $newBalance,
                'payment_status' => $newBalance <= 0
                    ? 'paid'
                    : ($newPaid > 0 ? 'partial' : 'unpaid'),
            ]);
        });

        return back()->with(
            'success',
            'Supplier payment recorded successfully.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Generate Purchase Number
    |--------------------------------------------------------------------------
    */

    private function generatePurchaseNumber(): string
    {
        do {
            $number = 'PUR-'
                . now()->format('YmdHis')
                . '-'
                . random_int(100, 999);

        } while (Purchase::where('purchase_no', $number)->exists());

        return $number;
    }


    /*
    |--------------------------------------------------------------------------
    | Edit Purchase
    |--------------------------------------------------------------------------
    */

    public function edit(Purchase $purchase)
    {
        if ($purchase->status !== 'draft') {
            return redirect()
                ->route('purchases.show', $purchase)
                ->with('error', 'Only draft purchases can be edited.');
        }

        $purchase->load('items');

        $suppliers = Supplier::orderBy('name')->get();

        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'product_code',
                'name',
                'unit',
                'cost_price',
                'stock_quantity',
            ]);

        return view('purchases.edit', compact(
            'purchase',
            'suppliers',
            'products'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | Update Purchase
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'distinct',
                'exists:products,id',
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $purchase) {

            $lockedPurchase = Purchase::whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->status !== 'draft') {
                throw ValidationException::withMessages([
                    'purchase' => 'Only draft purchases can be edited.',
                ]);
            }

            if (
                (float) $lockedPurchase->amount_paid > 0 ||
                (float) $lockedPurchase->return_total > 0 ||
                (float) $lockedPurchase->refund_total > 0
            ) {
                throw ValidationException::withMessages([
                    'purchase' => 'A purchase with payment or return activity cannot be edited.',
                ]);
            }

            $subTotal = collect($validated['items'])->sum(
                fn ($item) =>
                    (float) $item['quantity'] * (float) $item['unit_cost']
            );

            $discount = (float) ($validated['discount'] ?? 0);
            $tax = (float) ($validated['tax'] ?? 0);

            if ($discount > $subTotal) {
                throw ValidationException::withMessages([
                    'discount' => 'Discount cannot exceed the subtotal.',
                ]);
            }

            $grandTotal = max(0, $subTotal - $discount + $tax);

            $lockedPurchase->update([
                'supplier_id' => $validated['supplier_id'],
                'purchase_date' => $validated['purchase_date'],

                'sub_total' => $subTotal,
                'discount' => $discount,
                'tax' => $tax,
                'grand_total' => $grandTotal,

                'amount_paid' => 0,
                'return_total' => 0,
                'refund_total' => 0,
                'balance_amount' => $grandTotal,

                'payment_status' => 'unpaid',
                'notes' => $validated['notes'] ?? null,
            ]);

            $lockedPurchase->items()->delete();

            foreach ($validated['items'] as $item) {

                $quantity = (int) $item['quantity'];
                $unitCost = (float) $item['unit_cost'];

                PurchaseItem::create([
                    'purchase_id' => $lockedPurchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_price' => $quantity * $unitCost,
                ]);
            }
        });

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Draft purchase updated successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | Cancel Purchase
    |--------------------------------------------------------------------------
    */

    public function cancel(Purchase $purchase)
    {
        DB::transaction(function () use ($purchase) {

            $lockedPurchase = Purchase::whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase is already cancelled.',
                ]);
            }

            /*
             * A purchase with payments, returns or refunds must not
             * be cancelled through this simple stock-reversal process.
             */
            if (
                (float) $lockedPurchase->amount_paid > 0 ||
                (float) $lockedPurchase->return_total > 0 ||
                (float) $lockedPurchase->refund_total > 0 ||
                $lockedPurchase->returns()
                    ->whereIn('status', ['draft', 'processed'])
                    ->exists() ||
                $lockedPurchase->refunds()->exists()
            ) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has payment or return records. It cannot be cancelled. Handle the supplier account through the appropriate return or refund process.',
                ]);
            }

            if ($lockedPurchase->status === 'received') {

                $lockedPurchase->load('items');

                foreach ($lockedPurchase->items as $item) {

                    $product = Product::whereKey($item->product_id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if ((int) $product->stock_quantity < (int) $item->quantity) {
                        throw ValidationException::withMessages([
                            'purchase' => 'Cannot cancel this purchase because there is insufficient current stock for '
                                . $product->name
                                . '. Some purchased units may already have been sold or used.',
                        ]);
                    }

                    $product->decrement(
                        'stock_quantity',
                        $item->quantity
                    );

                    StockTransaction::create([
                        'product_id' => $product->id,
                        'type' => 'stock_out',
                        'quantity' => -$item->quantity,
                        'unit_price' => $item->unit_cost,
                        'note' => 'Purchase cancellation reversal: '
                            . $lockedPurchase->purchase_no,
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            $lockedPurchase->update([
                'status' => 'cancelled',
            ]);
        });

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Purchase cancelled successfully.');
    }


    /*
    |--------------------------------------------------------------------------
    | Supplier Statement
    |--------------------------------------------------------------------------
    */

    public function supplierStatement(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => [
                'nullable',
                'date',
                'after_or_equal:from_date',
            ],
        ]);

        $fromDate = $validated['from_date'] ?? null;
        $toDate = $validated['to_date'] ?? null;

        $purchases = Purchase::where('supplier_id', $supplier->id)
            ->where('status', 'received')
            ->with([
                'payments',
                'returns' => function ($query) {
                    $query->where('status', 'processed');
                },
                'refunds',
            ])
            ->get();

        $allTransactions = collect();

        foreach ($purchases as $purchase) {

            // Purchase: increases payable.
            $allTransactions->push([
                'date' => $purchase->purchase_date->format('Y-m-d'),
                'reference' => $purchase->purchase_no,
                'description' => 'Purchase received',
                'debit' => (float) $purchase->grand_total,
                'credit' => 0,
                'sort' => 1,
            ]);

            // Supplier payments: reduce payable.
            foreach ($purchase->payments as $payment) {
                $allTransactions->push([
                    'date' => $payment->payment_date->format('Y-m-d'),
                    'reference' => $payment->reference
                        ?: $purchase->purchase_no,
                    'description' => 'Supplier payment - '
                        . str_replace('_', ' ', $payment->payment_method),
                    'debit' => 0,
                    'credit' => (float) $payment->amount,
                    'sort' => 2,
                ]);
            }

            // Purchase returns: reduce payable.
            foreach ($purchase->returns as $return) {
                $allTransactions->push([
                    'date' => $return->return_date->format('Y-m-d'),
                    'reference' => $return->return_no,
                    'description' => 'Goods returned to supplier',
                    'debit' => 0,
                    'credit' => (float) $return->sub_total,
                    'sort' => 3,
                ]);
            }

            // Supplier refunds: reduce supplier credit.
            foreach ($purchase->refunds as $refund) {
                $allTransactions->push([
                    'date' => $refund->refund_date->format('Y-m-d'),
                    'reference' => $refund->reference
                        ?: $purchase->purchase_no,
                    'description' => 'Supplier refund received - '
                        . str_replace('_', ' ', $refund->refund_method),
                    'debit' => (float) $refund->amount,
                    'credit' => 0,
                    'sort' => 4,
                ]);
            }
        }

        $allTransactions = $allTransactions
            ->sortBy([
                ['date', 'asc'],
                ['sort', 'asc'],
            ])
            ->values();

        // Opening balance before the selected period.
        $openingBalance = 0;

        if ($fromDate) {
            foreach ($allTransactions as $transaction) {
                if ($transaction['date'] < $fromDate) {
                    $openingBalance +=
                        $transaction['debit'] - $transaction['credit'];
                }
            }
        }

        // Filter transactions inside the requested period.
        $periodTransactions = $allTransactions
            ->filter(function ($transaction) use ($fromDate, $toDate) {

                if ($fromDate && $transaction['date'] < $fromDate) {
                    return false;
                }

                if ($toDate && $transaction['date'] > $toDate) {
                    return false;
                }

                return true;
            })
            ->values();

        // Running balance.
        $balance = $openingBalance;

        $transactions = $periodTransactions->map(
            function ($transaction) use (&$balance) {

                $balance +=
                    $transaction['debit'] - $transaction['credit'];

                $transaction['balance'] = $balance;

                return $transaction;
            }
        );

        $closingBalance = $balance;

        return view('purchases.supplier-statement', compact(
            'supplier',
            'transactions',
            'openingBalance',
            'closingBalance'
        ));
    }


    /*
    |--------------------------------------------------------------------------
    | Purchase Reports
    |--------------------------------------------------------------------------
    */

    public function reports(Request $request)
    {
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => [
                'nullable',
                'date',
                'after_or_equal:from_date',
            ],
        ]);

        $query = Purchase::where('status', 'received')
            ->when($request->filled('from_date'), function ($q) use ($request) {
                $q->whereDate('purchase_date', '>=', $request->from_date);
            })
            ->when($request->filled('to_date'), function ($q) use ($request) {
                $q->whereDate('purchase_date', '<=', $request->to_date);
            });

        $summary = [
            'count' => (clone $query)->count(),
            'total' => (clone $query)->sum('grand_total'),
            'paid' => (clone $query)->sum('amount_paid'),
            'returns' => (clone $query)->sum('return_total'),
            'refunds' => (clone $query)->sum('refund_total'),
            'balance' => (clone $query)->sum('balance_amount'),
        ];

        $purchases = (clone $query)
            ->with('supplier')
            ->latest('purchase_date')
            ->paginate(20)
            ->withQueryString();

        $supplierTotals = (clone $query)
            ->selectRaw('
                supplier_id,
                COUNT(*) as purchase_count,
                SUM(grand_total) as total_amount,
                SUM(amount_paid) as paid_amount,
                SUM(return_total) as return_amount,
                SUM(refund_total) as refund_amount,
                SUM(balance_amount) as balance_amount
            ')
            ->with('supplier')
            ->groupBy('supplier_id')
            ->orderByDesc('total_amount')
            ->get();

        return view('purchases.reports', compact(
            'summary',
            'purchases',
            'supplierTotals'
        ));
    }
}
