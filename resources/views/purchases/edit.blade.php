
@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6"
         x-data="editPurchaseForm()">

        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold">Edit Purchase</h1>
                <p class="text-sm text-gray-500">{{ $purchase->purchase_no }}</p>
            </div>

            <a href="{{ route('purchases.show', $purchase) }}"
               class="border rounded-lg px-4 py-2">Back</a>
        </div>

        @if ($errors->any())
            <div class="bg-red-50 text-red-700 rounded-lg p-4 mb-5">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('purchases.update', $purchase) }}">
            @csrf
            @method('PUT')

            <div class="bg-white border rounded-xl p-5 mb-6 grid md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Supplier *</label>
                    <select name="supplier_id" required class="w-full rounded-lg border-gray-300">
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                @selected(old('supplier_id', $purchase->supplier_id) == $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1">Purchase Date *</label>
                    <input type="date" name="purchase_date" required
                           value="{{ old('purchase_date', $purchase->purchase_date->format('Y-m-d')) }}"
                           class="w-full rounded-lg border-gray-300">
                </div>
            </div>

            <div class="bg-white border rounded-xl p-5 mb-6">
                <div class="flex justify-between items-center mb-4">
                    <h2 class="font-semibold">Purchase Items</h2>
                    <button type="button" @click="addItem()"
                            class="bg-indigo-600 text-white rounded-lg px-4 py-2">
                        + Add Product
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50">
                        <tr>
                            <th class="p-3 text-left">Product</th>
                            <th class="p-3 text-left">Quantity</th>
                            <th class="p-3 text-left">Unit Cost</th>
                            <th class="p-3 text-right">Total</th>
                            <th></th>
                        </tr>
                        </thead>

                        <tbody>
                        <template x-for="(item, index) in items" :key="item.key">
                            <tr class="border-b">
                                <td class="p-2 min-w-64">
                                    <select :name="`items[${index}][product_id]`"
                                            x-model="item.product_id"
                                            @change="setCost(item)"
                                            required class="w-full rounded-lg border-gray-300">
                                        <option value="">Select product</option>
                                        <template x-for="product in products" :key="product.id">
                                            <option :value="product.id"
                                                    x-text="product.product_code + ' - ' + product.name">
                                            </option>
                                        </template>
                                    </select>
                                </td>

                                <td class="p-2">
                                    <input type="number" min="1" step="1"
                                           :name="`items[${index}][quantity]`"
                                           x-model.number="item.quantity"
                                           required class="w-24 rounded-lg border-gray-300">
                                </td>

                                <td class="p-2">
                                    <input type="number" min="0" step="0.01"
                                           :name="`items[${index}][unit_cost]`"
                                           x-model.number="item.unit_cost"
                                           required class="w-32 rounded-lg border-gray-300">
                                </td>

                                <td class="p-2 text-right"
                                    x-text="money(item.quantity * item.unit_cost)"></td>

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

            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-white border rounded-xl p-5">
                    <label class="block font-medium mb-2">Notes</label>
                    <textarea name="notes" rows="5"
                              class="w-full rounded-lg border-gray-300">{{ old('notes', $purchase->notes) }}</textarea>
                </div>

                <div class="bg-white border rounded-xl p-5 space-y-4">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <strong x-text="money(subTotal)"></strong>
                    </div>

                    <div class="flex justify-between items-center">
                        <label>Discount (Rs.)</label>
                        <input type="number" name="discount" min="0" step="0.01"
                               x-model.number="discount"
                               class="w-36 rounded-lg border-gray-300 text-right">
                    </div>

                    <div class="flex justify-between items-center">
                        <label>Tax (Rs.)</label>
                        <input type="number" name="tax" min="0" step="0.01"
                               x-model.number="tax"
                               class="w-36 rounded-lg border-gray-300 text-right">
                    </div>

                    <div class="border-t pt-4 flex justify-between text-lg font-bold">
                        <span>Grand Total</span>
                        <span x-text="money(grandTotal)"></span>
                    </div>

                    <button class="w-full bg-indigo-600 hover:bg-indigo-700 text-white py-3 rounded-lg">
                        Update Purchase
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        function editPurchaseForm() {
            return {
                products: @js($products->map(fn($product) => [
            'id' => $product->id,
            'product_code' => $product->product_code,
            'name' => $product->name,
            'cost_price' => (float) $product->cost_price,
        ])->values()),

                items: @js($purchase->items->map(fn($item, $index) => [
            'key' => $index + 1,
            'product_id' => (string) $item->product_id,
            'quantity' => (int) $item->quantity,
            'unit_cost' => (float) $item->unit_cost,
        ])->values()),

                nextKey: {{ $purchase->items->count() + 1 }},
                discount: Number(@js(old('discount', $purchase->discount))) || 0,
                tax: Number(@js(old('tax', $purchase->tax))) || 0,

                init() {
                    if (!this.items.length) this.addItem();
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
                    if (this.items.length > 1) this.items.splice(index, 1);
                },

                setCost(item) {
                    const product = this.products.find(p => p.id == item.product_id);
                    if (product) item.unit_cost = Number(product.cost_price);
                },

                get subTotal() {
                    return this.items.reduce((sum, item) =>
                        sum + (Number(item.quantity) || 0) *
                        (Number(item.unit_cost) || 0), 0);
                },

                get grandTotal() {
                    return Math.max(0, this.subTotal -
                        (Number(this.discount) || 0) + (Number(this.tax) || 0));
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
