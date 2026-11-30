@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-4xl">

            {{-- Header --}}
            <div class="mb-7">
                <a href="{{ route('stock.index') }}"
                   class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 hover:text-indigo-600">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back to Stock Management
                </a>

                <p class="mt-5 text-sm font-semibold text-indigo-600">
                    HYPER TECH SOLUTIONS
                </p>
                <h1 class="mt-1 text-2xl font-bold text-slate-900">
                    New Stock Transaction
                </h1>
                <p class="mt-1 text-sm text-slate-500">
                    Receive stock, issue stock or correct physical stock quantities.
                </p>
            </div>

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4">
                    <p class="font-semibold text-red-800">
                        Please correct the following errors:
                    </p>
                    <ul class="mt-2 list-inside list-disc text-sm text-red-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm"
                 x-data="stockTransactionForm()">

                <form action="{{ route('stock.store') }}" method="POST">
                    @csrf

                    <div class="space-y-6 p-5 sm:p-8">

                        {{-- Transaction type --}}
                        <div>
                            <label class="mb-3 block text-sm font-semibold text-slate-800">
                                Transaction Type
                            </label>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">

                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="stock_in"
                                           x-model="type"
                                           @checked(old('type', 'stock_in') === 'stock_in')
                                           class="peer sr-only">

                                    <div class="rounded-xl border-2 border-slate-200 p-4 transition peer-checked:border-emerald-500 peer-checked:bg-emerald-50">
                                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-100 text-emerald-700">
                                            <svg class="h-6 w-6" fill="none"
                                                 stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      stroke-width="2"
                                                      d="M12 4v16m8-8H4"/>
                                            </svg>
                                        </div>
                                        <p class="font-semibold text-slate-900">Stock In</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Receive products
                                        </p>
                                    </div>
                                </label>

                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="stock_out"
                                           x-model="type"
                                           @checked(old('type') === 'stock_out')
                                           class="peer sr-only">

                                    <div class="rounded-xl border-2 border-slate-200 p-4 transition peer-checked:border-amber-500 peer-checked:bg-amber-50">
                                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                            <svg class="h-6 w-6" fill="none"
                                                 stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      stroke-width="2"
                                                      d="M20 12H4"/>
                                            </svg>
                                        </div>
                                        <p class="font-semibold text-slate-900">Stock Out</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Issue products
                                        </p>
                                    </div>
                                </label>

                                <label class="cursor-pointer">
                                    <input type="radio" name="type" value="adjustment"
                                           x-model="type"
                                           @checked(old('type') === 'adjustment')
                                           class="peer sr-only">

                                    <div class="rounded-xl border-2 border-slate-200 p-4 transition peer-checked:border-blue-500 peer-checked:bg-blue-50">
                                        <div class="mb-3 flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                                            <svg class="h-6 w-6" fill="none"
                                                 stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      stroke-width="2"
                                                      d="M4 7h16M4 12h16M4 17h16"/>
                                            </svg>
                                        </div>
                                        <p class="font-semibold text-slate-900">Adjustment</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Correct stock count
                                        </p>
                                    </div>
                                </label>

                            </div>
                            @error('type')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="border-t border-slate-100"></div>

                        {{-- Product --}}
                        <div>
                            <label for="product_id"
                                   class="mb-2 block text-sm font-semibold text-slate-700">
                                Select Product <span class="text-red-500">*</span>
                            </label>

                            <select name="product_id" id="product_id"
                                    x-model="selectedId"
                                    required
                                    class="w-full rounded-xl border-slate-300 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="">Choose a product</option>

                                @foreach($products as $product)
                                    <option value="{{ $product->id }}"
                                        @selected((string) old('product_id') === (string) $product->id)>
                                        {{ $product->product_code }} - {{ $product->name }}
                                    </option>
                                @endforeach
                            </select>

                            @error('product_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Current stock information --}}
                        <div x-show="selectedProduct" x-cloak
                             class="rounded-xl border border-indigo-100 bg-indigo-50 p-4">

                            <p class="mb-3 text-xs font-bold uppercase tracking-wider text-indigo-700">
                                Selected Product Information
                            </p>

                            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                                <div>
                                    <p class="text-xs text-slate-500">Product</p>
                                    <p class="mt-1 font-semibold text-slate-900"
                                       x-text="selectedProduct?.name"></p>
                                </div>

                                <div>
                                    <p class="text-xs text-slate-500">Current Stock</p>
                                    <p class="mt-1 text-xl font-bold text-indigo-700"
                                       x-text="selectedProduct?.stock_quantity"></p>
                                </div>

                                <div>
                                    <p class="text-xs text-slate-500">Minimum Stock</p>
                                    <p class="mt-1 font-semibold text-slate-900"
                                       x-text="selectedProduct?.min_stock_quantity"></p>
                                </div>
                            </div>
                        </div>

                        {{-- Quantity and unit price --}}
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                            <div>
                                <label for="quantity"
                                       class="mb-2 block text-sm font-semibold text-slate-700">
                                    <span x-text="type === 'adjustment' ? 'New Physical Stock Quantity' : 'Quantity'"></span>
                                    <span class="text-red-500">*</span>
                                </label>

                                <input type="number" name="quantity" id="quantity"
                                       value="{{ old('quantity') }}"
                                       min="1" step="1" required
                                       placeholder="Enter quantity"
                                       class="w-full rounded-xl border-slate-300 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                                @error('quantity')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror

                                <p class="mt-1 text-xs text-slate-500"
                                   x-show="type === 'adjustment'">
                                    Enter the actual physical stock count, not the difference.
                                </p>
                            </div>

                            <div x-show="type === 'stock_in'" x-cloak>
                                <label for="unit_price"
                                       class="mb-2 block text-sm font-semibold text-slate-700">
                                    Purchase Unit Price (Rs.)
                                </label>

                                <input type="number" name="unit_price" id="unit_price"
                                       value="{{ old('unit_price') }}"
                                       min="0" step="0.01"
                                       placeholder="0.00"
                                       class="w-full rounded-xl border-slate-300 py-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">

                                @error('unit_price')
                                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                        </div>

                        {{-- Note --}}
                        <div>
                            <label for="note"
                                   class="mb-2 block text-sm font-semibold text-slate-700">
                                Remarks / Description
                            </label>

                            <textarea name="note" id="note" rows="4"
                                      placeholder="Enter supplier details, reason for stock issue or adjustment..."
                                      class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('note') }}</textarea>

                            @error('note')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- Information --}}
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <p class="text-sm font-semibold text-amber-900">
                                Important
                            </p>
                            <p class="mt-1 text-xs leading-5 text-amber-800"
                               x-show="type === 'stock_in'">
                                Stock In increases the available product quantity.
                            </p>
                            <p class="mt-1 text-xs leading-5 text-amber-800"
                               x-show="type === 'stock_out'">
                                Stock Out reduces the available quantity. The system will prevent issuing more stock than is available.
                            </p>
                            <p class="mt-1 text-xs leading-5 text-amber-800"
                               x-show="type === 'adjustment'">
                                Adjustment replaces the system quantity with your physical stock count. Enter the actual quantity.
                            </p>
                        </div>

                    </div>

                    {{-- Footer --}}
                    <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4 sm:flex-row sm:px-8">

                        <a href="{{ route('stock.index') }}"
                           class="rounded-xl border border-slate-300 bg-white px-6 py-3 text-center text-sm font-semibold text-slate-700 hover:bg-slate-100">
                            Cancel
                        </a>

                        <button type="submit"
                                class="rounded-xl bg-indigo-600 px-7 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                            Save Transaction
                        </button>

                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function stockTransactionForm() {
            return {
                type: @js(old('type', 'stock_in')),
                selectedId: @js((string) old('product_id', '')),

                products: @js($products->map(fn ($product) => [
                'id' => $product->id,
                'name' => $product->name,
                'stock_quantity' => $product->stock_quantity,
                'min_stock_quantity' => $product->min_stock_quantity,
            ])->values()),

                get selectedProduct() {
                    return this.products.find(
                        product => String(product.id) === String(this.selectedId)
                    ) || null;
                }
            };
        }
    </script>
@endsection

