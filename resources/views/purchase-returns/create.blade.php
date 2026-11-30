@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6"
         x-data="purchaseReturnForm(@js($purchaseItems))">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Create Purchase Return</h1>
                <p class="text-sm text-gray-500 mt-1">
                    Return products from purchase {{ $purchase->purchase_no }}
                </p>
            </div>

            <a href="{{ route('purchases.show', $purchase) }}"
               class="px-4 py-2 rounded-lg bg-gray-600 text-white hover:bg-gray-700">
                Back to Purchase
            </a>
        </div>

        @if($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-5">
                <p class="font-semibold mb-2">Please correct the following:</p>
                <ul class="list-disc pl-5 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-xl border shadow-sm p-5 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-xs text-gray-500">Purchase Number</p>
                    <p class="font-semibold">{{ $purchase->purchase_no }}</p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Supplier</p>
                    <p class="font-semibold">{{ $purchase->supplier->name }}</p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Purchase Date</p>
                    <p class="font-semibold">
                        {{ $purchase->purchase_date->format('d M Y') }}
                    </p>
                </div>
            </div>
        </div>

        <form method="POST"
              action="{{ route('purchase-returns.store', $purchase) }}"
              @submit="if (selectedItems.length === 0) { alert('Please select at least one product to return.'); return false; }">

            @csrf

            <div class="bg-white rounded-xl border shadow-sm overflow-hidden mb-6">
                <div class="p-5 border-b">
                    <h2 class="font-semibold text-gray-800">Select Products to Return</h2>
                    <p class="text-sm text-gray-500">
                        Enter the return quantity for each product.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                        <tr class="text-left text-xs uppercase text-gray-500">
                            <th class="px-5 py-3">Product</th>
                            <th class="px-5 py-3 text-center">Purchased</th>
                            <th class="px-5 py-3 text-center">Previously Returned</th>
                            <th class="px-5 py-3 text-center">Available</th>
                            <th class="px-5 py-3 text-right">Unit Cost</th>
                            <th class="px-5 py-3 text-center">Return Quantity</th>
                            <th class="px-5 py-3 text-right">Return Total</th>
                        </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100">
                        <template x-for="(item, index) in items" :key="item.id">
                            <tr>
                                <td class="px-5 py-4">
                                    <p class="font-medium text-gray-800" x-text="item.product_name"></p>
                                    <p class="text-xs text-gray-500" x-text="item.product_code"></p>
                                </td>

                                <td class="px-5 py-4 text-center" x-text="item.purchased_quantity"></td>

                                <td class="px-5 py-4 text-center text-orange-600"
                                    x-text="item.returned_quantity"></td>

                                <td class="px-5 py-4 text-center font-semibold"
                                    x-text="item.available_quantity"></td>

                                <td class="px-5 py-4 text-right"
                                    x-text="money(item.unit_cost)"></td>

                                <td class="px-5 py-4 text-center">
                                    <input type="number"
                                           min="0"
                                           :max="item.available_quantity"
                                           x-model.number="item.return_quantity"
                                           @input="validateQuantity(item)"
                                           class="w-24 text-center rounded-lg border-gray-300">

                                    <input type="hidden"
                                           :name="`items[${index}][purchase_item_id]`"
                                           :value="item.id">

                                    <input type="hidden"
                                           :name="`items[${index}][quantity]`"
                                           :value="item.return_quantity || 0">
                                </td>

                                <td class="px-5 py-4 text-right font-semibold"
                                    x-text="money(item.return_quantity * item.unit_cost)"></td>
                            </tr>
                        </template>

                        <template x-if="items.length === 0">
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                    No products are available for return.
                                </td>
                            </tr>
                        </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white rounded-xl border shadow-sm p-5">
                    <h2 class="font-semibold text-gray-800 mb-4">Return Information</h2>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Return Date
                        </label>

                        <input type="date"
                               name="return_date"
                               value="{{ old('return_date', now()->format('Y-m-d')) }}"
                               required
                               class="w-full rounded-lg border-gray-300">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Notes
                        </label>

                        <textarea name="notes"
                                  rows="4"
                                  class="w-full rounded-lg border-gray-300"
                                  placeholder="Reason for returning products...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <div class="bg-white rounded-xl border shadow-sm p-5">
                    <h2 class="font-semibold text-gray-800 mb-4">Return Summary</h2>

                    <div class="flex justify-between mb-3 text-sm">
                        <span class="text-gray-500">Selected Products</span>
                        <span class="font-semibold" x-text="selectedItems.length"></span>
                    </div>

                    <div class="flex justify-between border-t pt-4">
                        <span class="font-semibold text-gray-800">Return Total</span>
                        <span class="text-xl font-bold text-orange-600"
                              x-text="money(total)"></span>
                    </div>

                    <button type="submit"
                            :disabled="selectedItems.length === 0"
                            class="w-full mt-6 px-4 py-3 rounded-lg bg-orange-600 text-white font-semibold hover:bg-orange-700 disabled:opacity-50 disabled:cursor-not-allowed">
                        Save Return Draft
                    </button>

                    <p class="text-xs text-gray-500 mt-3">
                        Saving creates a draft only. Stock will change after processing.
                    </p>
                </div>
            </div>
        </form>
    </div>

    <script>
        function purchaseReturnForm(purchaseItems) {
            return {
                items: purchaseItems.map(item => ({
                    ...item,
                    return_quantity: 0
                })),

                get selectedItems() {
                    return this.items.filter(item => Number(item.return_quantity) > 0);
                },

                get total() {
                    return this.selectedItems.reduce(
                        (sum, item) =>
                            sum + (Number(item.return_quantity) * Number(item.unit_cost)),
                        0
                    );
                },

                validateQuantity(item) {
                    let quantity = Number(item.return_quantity) || 0;

                    if (quantity < 0) quantity = 0;
                    if (quantity > item.available_quantity) {
                        quantity = item.available_quantity;
                    }

                    item.return_quantity = quantity;
                },

                money(value) {
                    return 'Rs. ' + Number(value || 0).toLocaleString('en-LK', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }
            };
        }
    </script>
@endsection
