@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6"
         x-data="purchaseForm()">

        <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Create Purchase</h1>
                <p class="text-sm text-gray-500">Record a new supplier purchase</p>
            </div>

            <a href="{{ route('purchases.index') }}"
               class="px-4 py-2 rounded-lg border text-gray-700 hover:bg-gray-50">
                Back to Purchases
            </a>
        </div>

        @if ($errors->any())
            <div class="mb-5 rounded-lg bg-red-50 border border-red-200 p-4 text-red-700">
                <p class="font-semibold mb-2">Please correct the following errors:</p>
                <ul class="list-disc pl-5 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('purchases.store') }}">
            @csrf

            <div class="bg-white rounded-xl shadow-sm border p-5 mb-6">
                <h2 class="font-semibold text-gray-800 mb-4">Purchase Information</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-sm font-medium mb-1">Supplier *</label>
                        <select name="supplier_id" required
                                class="w-full rounded-lg border-gray-300">
                            <option value="">Select supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}"
                                    @selected(old('supplier_id') == $supplier->id)>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('supplier_id')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Purchase Date *</label>
                        <input type="date" name="purchase_date"
                               value="{{ old('purchase_date', now()->format('Y-m-d')) }}"
                               required class="w-full rounded-lg border-gray-300">
                        @error('purchase_date')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow-sm border p-5 mb-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="font-semibold text-gray-800">Purchase Items</h2>

                    <button type="button" @click="addItem()"
                            class="px-4 py-2 rounded-lg bg-indigo-600 text-white hover:bg-indigo-700">
                        + Add Product
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="p-3 text-left min-w-64">Product</th>
                            <th class="p-3 text-left">Quantity</th>
                            <th class="p-3 text-left">Unit Cost (Rs.)</th>
                            <th class="p-3 text-right">Total (Rs.)</th>
                            <th class="p-3"></th>
                        </tr>
                        </thead>

                        <tbody>
                        <template x-for="(item, index) in items" :key="item.key">
                            <tr class="border-b">
                                <td class="p-2">
                                    <select :name="`items[${index}][product_id]`"
                                            x-model="item.product_id"
                                            @change="setCost(item)"
                                            required
                                            class="w-full rounded-lg border-gray-300">
                                        <option value="">Select product</option>
                                        <template x-for="product in products" :key="product.id">
                                            <option :value="product.id"
                                                    x-text="product.product_code + ' - ' + product.name">
                                            </option>
                                        </template>
                                    </select>
                                    <p class="text-xs text-gray-500 mt-1"
                                       x-show="selectedProduct(item)"
                                       x-text="'Current stock: ' + (selectedProduct(item)?.stock_quantity ?? 0)">
                                    </p>
                                </td>

                                <td class="p-2">
                                    <input type="number" min="1" step="1"
                                           :name="`items[${index}][quantity]`"
                                           x-model.number="item.quantity"
                                           required
                                           class="w-24 rounded-lg border-gray-300">
                                </td>

                                <td class="p-2">
                                    <input type="number" min="0" step="0.01"
                                           :name="`items[${index}][unit_cost]`"
                                           x-model.number="item.unit_cost"
                                           required
                                           class="w-32 rounded-lg border-gray-300">
                                </td>

                                <td class="p-2 text-right font-semibold whitespace-nowrap"
                                    x-text="money(item.quantity * item.unit_cost)">
                                </td>

                                <td class="p-2 text-right">
                                    <button type="button" @click="removeItem(index)"
                                            :disabled="items.length === 1"
                                            class="text-red-600 disabled:opacity-30">
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white rounded-xl shadow-sm border p-5">
                    <h2 class="font-semibold mb-4">Notes</h2>
                    <textarea name="notes" rows="5"
                              class="w-full rounded-lg border-gray-300"
                              placeholder="Purchase notes...">{{ old('notes') }}</textarea>
                </div>

                <div class="bg-white rounded-xl shadow-sm border p-5">
                    <h2 class="font-semibold mb-4">Purchase Summary</h2>

                    <div class="flex justify-between py-2">
                        <span class="text-gray-600">Subtotal</span>
                        <strong x-text="money(subTotal)"></strong>
                    </div>

                    <div class="flex justify-between items-center py-2 gap-4">
                        <label for="discount">Discount (Rs.)</label>
                        <input id="discount" name="discount" type="number"
                               min="0" step="0.01"
                               x-model.number="discount"
                               class="w-36 rounded-lg border-gray-300 text-right">
                    </div>

                    <div class="flex justify-between items-center py-2 gap-4">
                        <label for="tax">Tax (Rs.)</label>
                        <input id="tax" name="tax" type="number"
                               min="0" step="0.01"
                               x-model.number="tax"
                               class="w-36 rounded-lg border-gray-300 text-right">
                    </div>

                    <div class="border-t mt-3 pt-4 flex justify-between text-lg">
                        <span class="font-bold">Grand Total</span>
                        <strong class="text-indigo-700" x-text="money(grandTotal)"></strong>
                    </div>

                    <button type="submit"
                            class="w-full mt-6 bg-indigo-600 hover:bg-indigo-700 text-white
                               rounded-lg py-3 font-semibold">
                        Save Purchase
                    </button>

                    <p class="text-xs text-gray-500 mt-3">
                        This purchase will be saved as a draft. Stock will only increase
                        after you receive the purchase.
                    </p>
                </div>
            </div>
        </form>
    </div>

    <script>
        function purchaseForm() {
            return {
                products: @js($products->map(fn($product) => [
            'id' => $product->id,
            'product_code' => $product->product_code,
            'name' => $product->name,
            'cost_price' => (float) $product->cost_price,
            'stock_quantity' => $product->stock_quantity,
        ])->values()),

                items: [],
                discount: Number(@js(old('discount', 0))) || 0,
                tax: Number(@js(old('tax', 0))) || 0,
                nextKey: 1,

                init() {
                    this.addItem();
                },

                addItem() {
                    this.items.push({
                        key: this.nextKey++,
                        product_id: '',
                        quantity: 1,
                        unit_cost: 0
                    });
                },

                removeItem(index) {
                    if (this.items.length > 1) {
                        this.items.splice(index, 1);
                    }
                },

                selectedProduct(item) {
                    return this.products.find(p => p.id == item.product_id);
                },

                setCost(item) {
                    const product = this.selectedProduct(item);
                    if (product) {
                        item.unit_cost = Number(product.cost_price);
                    }
                },

                get subTotal() {
                    return this.items.reduce((sum, item) => {
                        return sum + (Number(item.quantity) || 0) *
                            (Number(item.unit_cost) || 0);
                    }, 0);
                },

                get grandTotal() {
                    return Math.max(
                        0,
                        this.subTotal - (Number(this.discount) || 0) +
                        (Number(this.tax) || 0)
                    );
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
