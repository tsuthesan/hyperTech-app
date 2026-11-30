
@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6">

        {{-- Header --}}
        <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">
                    Purchase {{ $purchase->purchase_no }}
                </h1>

                <p class="text-sm text-gray-500">
                    {{ $purchase->supplier->name ?? 'N/A' }} |
                    {{ $purchase->purchase_date->format('d M Y') }}
                </p>
            </div>

            <a href="{{ route('purchases.index') }}"
               class="border rounded-lg px-4 py-2 hover:bg-gray-50">
                Back to Purchases
            </a>
        </div>

        {{-- Messages --}}
        @if (session('success'))
            <div class="bg-green-50 border border-green-200 text-green-700 p-3 rounded-lg mb-4">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-lg mb-4">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 p-3 rounded-lg mb-4">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Purchase Actions --}}
        <div class="flex flex-wrap gap-2 mb-6">

            @if ($purchase->status === 'draft' && (float) $purchase->amount_paid <= 0)
                @can('purchases.edit')
                    <a href="{{ route('purchases.edit', $purchase) }}"
                       class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg">
                        Edit Purchase
                    </a>
                @endcan
            @endif

            @if ($purchase->status === 'draft')
                @can('purchases.receive')
                    <form method="POST"
                          action="{{ route('purchases.receive', $purchase) }}"
                          onsubmit="return confirm('Receive this purchase and increase product stock?')">
                        @csrf

                        <button type="submit"
                                class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg">
                            Receive Purchase
                        </button>
                    </form>
                @endcan
            @endif

            @if ($purchase->status !== 'cancelled' && (float) $purchase->amount_paid <= 0)
                @can('purchases.delete')
                    <form method="POST"
                          action="{{ route('purchases.cancel', $purchase) }}"
                          onsubmit="return confirm('Are you sure you want to cancel this purchase? Stock will be reversed if already received.')">
                        @csrf

                        <button type="submit"
                                class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg">
                            Cancel Purchase
                        </button>
                    </form>
                @endcan
            @endif

            @if ($purchase->status === 'cancelled')
                <span class="bg-red-100 text-red-700 px-4 py-2 rounded-lg font-semibold">
                Purchase Cancelled
            </span>
            @endif

            @if ($purchase->status === 'received')
                <span class="bg-green-100 text-green-700 px-4 py-2 rounded-lg font-semibold">
                Stock Received
            </span>
            @endif

                @if($purchase->status === 'received' && auth()->user()->can('purchases.returns.create'))
                    <a href="{{ route('purchase-returns.create', $purchase) }}"
                       class="inline-flex items-center px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700">
                        Return Products
                    </a>
                @endif

        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">

            <div class="bg-white border rounded-xl p-4">
                <p class="text-sm text-gray-500">Grand Total</p>
                <p class="text-xl font-bold">
                    Rs. {{ number_format($purchase->grand_total, 2) }}
                </p>
            </div>

            <div class="bg-white border rounded-xl p-4">
                <p class="text-sm text-gray-500">Amount Paid</p>
                <p class="text-xl font-bold text-green-700">
                    Rs. {{ number_format($purchase->amount_paid, 2) }}
                </p>
            </div>

            <div class="bg-white border rounded-xl p-4">
                <p class="text-sm text-gray-500">Outstanding</p>
                <p class="text-xl font-bold text-red-600">
                    Rs. {{ number_format($purchase->balance_amount, 2) }}
                </p>
            </div>

            <div class="bg-white border rounded-xl p-4">
                <p class="text-sm text-gray-500">Purchase Status</p>
                <p class="text-xl font-bold">
                    {{ ucfirst($purchase->status) }}
                </p>
                <p class="text-xs text-gray-500 mt-1">
                    Payment: {{ ucfirst($purchase->payment_status) }}
                </p>
            </div>

        </div>

        {{-- Purchased Products --}}
        <div class="bg-white border rounded-xl shadow-sm overflow-hidden mb-6">

            <div class="p-5 border-b">
                <h2 class="font-semibold text-lg">Purchased Products</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">

                    <thead class="bg-gray-50">
                    <tr>
                        <th class="p-4 text-left">Product</th>
                        <th class="p-4 text-right">Quantity</th>
                        <th class="p-4 text-right">Unit Cost</th>
                        <th class="p-4 text-right">Total</th>
                    </tr>
                    </thead>

                    <tbody class="divide-y">

                    @forelse ($purchase->items as $item)
                        <tr>
                            <td class="p-4">
                                {{ $item->product->product_code ?? '' }}
                                - {{ $item->product->name ?? 'Product deleted' }}
                            </td>

                            <td class="p-4 text-right">
                                {{ number_format($item->quantity) }}
                            </td>

                            <td class="p-4 text-right">
                                Rs. {{ number_format($item->unit_cost, 2) }}
                            </td>

                            <td class="p-4 text-right font-semibold">
                                Rs. {{ number_format($item->total_price, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-6 text-center text-gray-500">
                                No purchase items found.
                            </td>
                        </tr>
                    @endforelse

                    </tbody>
                </table>
            </div>

            {{-- Purchase Totals --}}
            <div class="p-5 border-t ml-auto max-w-sm space-y-2">

                <div class="flex justify-between">
                    <span>Subtotal</span>
                    <span>Rs. {{ number_format($purchase->sub_total, 2) }}</span>
                </div>

                <div class="flex justify-between">
                    <span>Discount</span>
                    <span>Rs. {{ number_format($purchase->discount, 2) }}</span>
                </div>

                <div class="flex justify-between">
                    <span>Tax</span>
                    <span>Rs. {{ number_format($purchase->tax, 2) }}</span>
                </div>

                <div class="flex justify-between font-bold text-lg border-t pt-3">
                    <span>Grand Total</span>
                    <span>Rs. {{ number_format($purchase->grand_total, 2) }}</span>
                </div>

            </div>
        </div>

        {{-- Payments and Payment History --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

            {{-- Record Payment --}}
            @can('purchases.payments.record')
                @if ($purchase->balance_amount > 0 && $purchase->status !== 'cancelled')

                    <div class="bg-white border rounded-xl p-5">

                        <h2 class="font-semibold text-lg mb-4">
                            Record Supplier Payment
                        </h2>

                        <form method="POST"
                              action="{{ route('purchases.payments.store', $purchase) }}"
                              class="space-y-4">

                            @csrf

                            <div>
                                <label class="block text-sm font-medium mb-1">
                                    Payment Amount (Rs.) *
                                </label>

                                <input type="number"
                                       name="amount"
                                       min="0.01"
                                       max="{{ $purchase->balance_amount }}"
                                       step="0.01"
                                       value="{{ old('amount') }}"
                                       required
                                       class="w-full rounded-lg border-gray-300">

                                @error('amount')
                                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">
                                    Payment Date *
                                </label>

                                <input type="date"
                                       name="payment_date"
                                       value="{{ old('payment_date', now()->format('Y-m-d')) }}"
                                       required
                                       class="w-full rounded-lg border-gray-300">
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">
                                    Payment Method *
                                </label>

                                <select name="payment_method"
                                        required
                                        class="w-full rounded-lg border-gray-300">
                                    <option value="cash">Cash</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">
                                    Reference
                                </label>

                                <input type="text"
                                       name="reference"
                                       value="{{ old('reference') }}"
                                       class="w-full rounded-lg border-gray-300">
                            </div>

                            <div>
                                <label class="block text-sm font-medium mb-1">
                                    Notes
                                </label>

                                <textarea name="notes"
                                          rows="2"
                                          class="w-full rounded-lg border-gray-300">{{ old('notes') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-lg font-semibold">
                                Save Payment
                            </button>

                        </form>
                    </div>

                @endif
            @endcan

            {{-- Payment History --}}
            <div class="bg-white border rounded-xl p-5">

                <h2 class="font-semibold text-lg mb-4">
                    Payment History
                </h2>

                @forelse ($purchase->payments as $payment)

                    <div class="border-b py-3 last:border-0">

                        <div class="flex justify-between">
                            <strong class="text-green-700">
                                Rs. {{ number_format($payment->amount, 2) }}
                            </strong>

                            <span class="text-sm text-gray-500">
                            {{ $payment->payment_date->format('d M Y') }}
                        </span>
                        </div>

                        <p class="text-sm text-gray-600">
                            {{ ucfirst(str_replace('_', ' ', $payment->payment_method)) }}

                            @if ($payment->reference)
                                | Ref: {{ $payment->reference }}
                            @endif
                        </p>

                        <p class="text-xs text-gray-500">
                            Recorded by: {{ $payment->receiver->name ?? 'N/A' }}
                        </p>

                        @if ($payment->notes)
                            <p class="text-sm text-gray-500 mt-1">
                                {{ $payment->notes }}
                            </p>
                        @endif

                    </div>

                @empty

                    <p class="text-gray-500 text-sm">
                        No payments recorded yet.
                    </p>

                @endforelse

            </div>
        </div>

        @if((float) $purchase->balance_amount < 0 && auth()->user()->can('purchases.refunds.record'))

            <div class="bg-white rounded-xl shadow-sm border p-5 mt-6">

                <h2 class="text-lg font-bold text-gray-800 mb-2">
                    Record Supplier Refund
                </h2>

                <p class="text-sm text-gray-500 mb-4">
                    Outstanding supplier credit:
                    <span class="font-bold text-green-700">
                Rs. {{ number_format(abs($purchase->balance_amount), 2) }}
            </span>
                </p>

                <form method="POST"
                      action="{{ route('purchases.refunds.store', $purchase) }}"
                      class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    @csrf

                    <div>
                        <label class="block text-sm font-medium mb-1">Related Purchase Return</label>

                        <select name="purchase_return_id"
                                class="w-full rounded-lg border-gray-300">
                            <option value="">Select return (optional)</option>

                            @foreach($purchase->returns->where('status', 'processed') as $return)
                                <option value="{{ $return->id }}">
                                    {{ $return->return_no }} -
                                    Rs. {{ number_format($return->sub_total, 2) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Refund Date</label>
                        <input type="date"
                               name="refund_date"
                               value="{{ old('refund_date', now()->format('Y-m-d')) }}"
                               required
                               class="w-full rounded-lg border-gray-300">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Refund Amount (Rs.)</label>
                        <input type="number"
                               name="amount"
                               step="0.01"
                               min="0.01"
                               max="{{ abs($purchase->balance_amount) }}"
                               required
                               value="{{ old('amount') }}"
                               class="w-full rounded-lg border-gray-300">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Refund Method</label>
                        <select name="refund_method"
                                required
                                class="w-full rounded-lg border-gray-300">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Reference</label>
                        <input type="text"
                               name="reference"
                               value="{{ old('reference') }}"
                               class="w-full rounded-lg border-gray-300">
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Notes</label>
                        <input type="text"
                               name="notes"
                               value="{{ old('notes') }}"
                               class="w-full rounded-lg border-gray-300">
                    </div>

                    <div class="md:col-span-2">
                        <button type="submit"
                                onclick="return confirm('Confirm that this supplier refund has been received?')"
                                class="px-5 py-2.5 rounded-lg bg-green-600 text-white hover:bg-green-700">
                            Record Refund
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Purchase Notes --}}
        @if ($purchase->notes)
            <div class="bg-white border rounded-xl p-5 mt-6">
                <h2 class="font-semibold mb-2">Notes</h2>
                <p class="text-gray-600 whitespace-pre-line">
                    {{ $purchase->notes }}
                </p>
            </div>
        @endif

    </div>
@endsection
