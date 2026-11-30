<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\SupplierRefund;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierRefundController extends Controller
{
    /**
     * Display supplier refund history.
     */
    public function index(Request $request)
    {
        $query = SupplierRefund::with([
            'purchase.supplier',
            'purchaseReturn',
            'receiver',
        ])->latest();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('purchase', function ($purchaseQuery) use ($search) {
                        $purchaseQuery->where('purchase_no', 'like', "%{$search}%")
                            ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                                $supplierQuery->where('name', 'like', "%{$search}%");
                            });
                    })
                    ->orWhereHas('purchaseReturn', function ($returnQuery) use ($search) {
                        $returnQuery->where('return_no', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('from_date')) {
            $query->whereDate('refund_date', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('refund_date', '<=', $request->to_date);
        }

        $refunds = $query->paginate(15)->withQueryString();

        $totalRefunds = SupplierRefund::sum('amount');

        return view('supplier-refunds.index', compact(
            'refunds',
            'totalRefunds'
        ));
    }

    /**
     * Record money received back from a supplier.
     */
    public function store(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'purchase_return_id' => [
                'nullable',
                'integer',
                'exists:purchase_returns,id',
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999',
            ],
            'refund_date' => ['required', 'date'],
            'refund_method' => [
                'required',
                'in:cash,bank_transfer,cheque',
            ],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($purchase, $validated) {
            $lockedPurchase = Purchase::whereKey($purchase->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPurchase->status !== 'received') {
                throw ValidationException::withMessages([
                    'purchase' => 'Refunds can only be recorded against received purchases.',
                ]);
            }

            $return = null;

            if (!empty($validated['purchase_return_id'])) {
                $return = PurchaseReturn::whereKey(
                    $validated['purchase_return_id']
                )->lockForUpdate()->firstOrFail();

                if (
                    $return->purchase_id !== $lockedPurchase->id ||
                    $return->status !== 'processed'
                ) {
                    throw ValidationException::withMessages([
                        'purchase_return_id' => 'Select a processed return belonging to this purchase.',
                    ]);
                }
            }

            $currentBalance = (float) $lockedPurchase->grand_total
                - (float) $lockedPurchase->amount_paid
                - (float) $lockedPurchase->return_total
                + (float) $lockedPurchase->refund_total;

            // A negative balance means the supplier owes us money.
            $availableCredit = max(0, -$currentBalance);
            $amount = (float) $validated['amount'];

            if ($availableCredit <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'There is no outstanding supplier credit available for a refund.',
                ]);
            }

            if ($amount > $availableCredit) {
                throw ValidationException::withMessages([
                    'amount' => 'Refund cannot exceed the outstanding supplier credit of Rs. '
                        . number_format($availableCredit, 2) . '.',
                ]);
            }

            SupplierRefund::create([
                'purchase_id' => $lockedPurchase->id,
                'purchase_return_id' => $return?->id,
                'amount' => $amount,
                'refund_date' => $validated['refund_date'],
                'refund_method' => $validated['refund_method'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'received_by' => auth()->id(),
            ]);

            $newRefundTotal = (float) $lockedPurchase->refund_total + $amount;

            $newBalance = (float) $lockedPurchase->grand_total
                - (float) $lockedPurchase->amount_paid
                - (float) $lockedPurchase->return_total
                + $newRefundTotal;

            $lockedPurchase->update([
                'refund_total' => $newRefundTotal,
                'balance_amount' => $newBalance,
                'payment_status' => $newBalance <= 0
                    ? 'paid'
                    : ((float) $lockedPurchase->amount_paid > 0 ? 'partial' : 'unpaid'),
            ]);
        });

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Supplier refund recorded successfully.');
    }
}
