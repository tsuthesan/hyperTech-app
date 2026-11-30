@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">

            {{-- Header --}}
            <div class="mb-7 flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <p class="text-sm font-semibold text-indigo-600">
                        HYPER TECH SOLUTIONS
                    </p>
                    <h1 class="mt-1 text-2xl font-bold text-slate-900">
                        Stock Management
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Monitor inventory movements and stock levels.
                    </p>
                </div>

                @canany(['stock.receive', 'stock.adjust'])
                    <a href="{{ route('stock.create') }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                        New Stock Transaction
                    </a>
                @endcanany
            </div>

            {{-- Success message --}}
            @if(session('success'))
                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Error message --}}
            @if(session('error'))
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            {{-- Summary cards --}}
            <div class="mb-7 grid grid-cols-1 gap-4 sm:grid-cols-3">

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">
                            Total Products
                        </p>
                        <span class="rounded-xl bg-indigo-50 p-3 text-indigo-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="1.8"
                                  d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </span>
                    </div>
                    <h2 class="mt-3 text-3xl font-bold text-slate-900">
                        {{ number_format($totalProducts) }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">Registered inventory items</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">
                            Low Stock
                        </p>
                        <span class="rounded-xl bg-amber-50 p-3 text-amber-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M12 9v4m0 4h.01M10.3 3.9L1.8 19a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/>
                        </svg>
                    </span>
                    </div>
                    <h2 class="mt-3 text-3xl font-bold text-amber-600">
                        {{ number_format($lowStockCount) }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">At or below minimum quantity</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">
                            Out of Stock
                        </p>
                        <span class="rounded-xl bg-red-50 p-3 text-red-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor"
                             viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="2"
                                  d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </span>
                    </div>
                    <h2 class="mt-3 text-3xl font-bold text-red-600">
                        {{ number_format($outOfStockCount) }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-500">Products with no available stock</p>
                </div>

            </div>

            {{-- Filters --}}
            <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <form method="GET" action="{{ route('stock.index') }}"
                      class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">

                    <div class="lg:col-span-2">
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            Search Product
                        </label>
                        <input type="text" name="search"
                               value="{{ request('search') }}"
                               placeholder="Product name or code..."
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            Transaction Type
                        </label>
                        <select name="type"
                                class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">All Types</option>
                            @foreach([
                                'stock_in' => 'Stock In',
                                'stock_out' => 'Stock Out',
                                'adjustment' => 'Adjustment',
                                'sale' => 'Sale',
                                'return' => 'Return',
                            ] as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(request('type') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            From Date
                        </label>
                        <input type="date" name="from_date"
                               value="{{ request('from_date') }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label class="mb-1.5 block text-sm font-medium text-slate-700">
                            To Date
                        </label>
                        <input type="date" name="to_date"
                               value="{{ request('to_date') }}"
                               class="w-full rounded-xl border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="flex gap-2 sm:col-span-2 lg:col-span-5">
                        <button type="submit"
                                class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                            Apply Filters
                        </button>

                        <a href="{{ route('stock.index') }}"
                           class="rounded-xl border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            {{-- Transactions table --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="font-semibold text-slate-900">
                            Stock Transactions
                        </h2>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $transactions->total() }} records found
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">

                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-4">Date</th>
                            <th class="px-5 py-4">Product</th>
                            <th class="px-5 py-4">Type</th>
                            <th class="px-5 py-4 text-right">Quantity</th>
                            <th class="px-5 py-4 text-right">Unit Price</th>
                            <th class="px-5 py-4">User</th>
                            <th class="px-5 py-4">Note</th>
                        </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                        @forelse($transactions as $transaction)
                            @php
                                $typeStyles = [
                                    'stock_in' => 'bg-emerald-50 text-emerald-700',
                                    'stock_out' => 'bg-amber-50 text-amber-700',
                                    'adjustment' => 'bg-blue-50 text-blue-700',
                                    'sale' => 'bg-indigo-50 text-indigo-700',
                                    'return' => 'bg-purple-50 text-purple-700',
                                ];

                                $typeLabels = [
                                    'stock_in' => 'Stock In',
                                    'stock_out' => 'Stock Out',
                                    'adjustment' => 'Adjustment',
                                    'sale' => 'Sale',
                                    'return' => 'Return',
                                ];
                            @endphp

                            <tr class="hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $transaction->created_at?->format('d M Y, h:i A') }}
                                </td>

                                <td class="px-5 py-4">
                                    <p class="font-semibold text-slate-900">
                                        {{ $transaction->product?->name ?? 'Deleted Product' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $transaction->product?->product_code ?? '—' }}
                                    </p>
                                </td>

                                <td class="px-5 py-4">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $typeStyles[$transaction->type] ?? 'bg-slate-100 text-slate-700' }}">
                                        {{ $typeLabels[$transaction->type] ?? ucfirst($transaction->type) }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right font-semibold text-slate-800">
                                    @if($transaction->type === 'adjustment')
                                        Set to {{ number_format($transaction->quantity) }}
                                    @elseif(in_array($transaction->type, ['stock_out', 'sale']))
                                        -{{ number_format(abs($transaction->quantity)) }}
                                    @else
                                        +{{ number_format(abs($transaction->quantity)) }}
                                    @endif

                                    <span class="text-xs font-normal text-slate-500">
                                        {{ $transaction->product?->unit }}
                                    </span>
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-right text-slate-600">
                                    {{ $transaction->unit_price !== null
                                        ? 'Rs. ' . number_format((float) $transaction->unit_price, 2)
                                        : '—' }}
                                </td>

                                <td class="whitespace-nowrap px-5 py-4 text-slate-600">
                                    {{ $transaction->creator?->name ?? 'System' }}
                                </td>

                                <td class="max-w-xs px-5 py-4 text-slate-500">
                                    <span class="block truncate"
                                          title="{{ $transaction->note }}">
                                        {{ $transaction->note ?: '—' }}
                                    </span>
                                </td>
                            </tr>

                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-16 text-center">
                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg class="h-7 w-7" fill="none"
                                             stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  stroke-width="1.7"
                                                  d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                        </svg>
                                    </div>
                                    <p class="mt-4 font-semibold text-slate-800">
                                        No stock transactions found
                                    </p>
                                    <p class="mt-1 text-sm text-slate-500">
                                        Try changing your filters or create a new transaction.
                                    </p>
                                </td>
                            </tr>
                        @endforelse

                        </tbody>
                    </table>
                </div>

                <div class="border-t border-slate-200 px-5 py-4">
                    {{ $transactions->links() }}
                </div>
            </div>

        </div>
    </div>
@endsection
