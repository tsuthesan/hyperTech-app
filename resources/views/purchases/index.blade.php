@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6">

        <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Supplier Purchases</h1>
                <p class="text-sm text-gray-500">Manage supplier orders and payments</p>
            </div>

            @can('purchases.create')
                <a href="{{ route('purchases.create') }}"
                   class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded-lg">
                    + New Purchase
                </a>
            @endcan
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            @foreach ([
                ['Total Purchases', $summary['total'], 'indigo'],
                ['Total Paid', $summary['paid'], 'green'],
                ['Outstanding', $summary['balance'], 'red'],
                ['Draft Purchases', $summary['pending'], 'amber'],
            ] as [$label, $value, $color])
                <div class="bg-white border rounded-xl p-5 shadow-sm">
                    <p class="text-sm text-gray-500">{{ $label }}</p>
                    <p class="text-xl font-bold text-gray-800 mt-2">
                        @if ($label === 'Draft Purchases')
                            {{ number_format($value) }}
                        @else
                            Rs. {{ number_format($value, 2) }}
                        @endif
                    </p>
                </div>
            @endforeach
        </div>

        <form method="GET" class="bg-white border rounded-xl p-4 mb-5">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="Purchase no. / supplier"
                       class="rounded-lg border-gray-300">

                <select name="status" class="rounded-lg border-gray-300">
                    <option value="">All purchase statuses</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="received" @selected(request('status') === 'received')>Received</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                </select>

                <select name="payment_status" class="rounded-lg border-gray-300">
                    <option value="">All payment statuses</option>
                    <option value="unpaid" @selected(request('payment_status') === 'unpaid')>Unpaid</option>
                    <option value="partial" @selected(request('payment_status') === 'partial')>Partial</option>
                    <option value="paid" @selected(request('payment_status') === 'paid')>Paid</option>
                </select>

                <input type="date" name="from_date" value="{{ request('from_date') }}"
                       class="rounded-lg border-gray-300">

                <input type="date" name="to_date" value="{{ request('to_date') }}"
                       class="rounded-lg border-gray-300">
            </div>

            <div class="flex gap-2 mt-3">
                <button class="bg-gray-800 text-white px-4 py-2 rounded-lg">Filter</button>
                <a href="{{ route('purchases.index') }}"
                   class="border px-4 py-2 rounded-lg">Clear</a>
            </div>
        </form>

        <div class="bg-white border rounded-xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th class="p-4 text-left">Purchase No.</th>
                        <th class="p-4 text-left">Date</th>
                        <th class="p-4 text-left">Supplier</th>
                        <th class="p-4 text-right">Grand Total</th>
                        <th class="p-4 text-right">Paid</th>
                        <th class="p-4 text-right">Balance</th>
                        <th class="p-4 text-center">Status</th>
                        <th class="p-4 text-right">Action</th>
                    </tr>
                    </thead>

                    <tbody class="divide-y">
                    @forelse ($purchases as $purchase)
                        <tr class="hover:bg-gray-50">
                            <td class="p-4 font-semibold">
                                {{ $purchase->purchase_no }}
                            </td>
                            <td class="p-4">
                                {{ $purchase->purchase_date->format('d M Y') }}
                            </td>
                            <td class="p-4">
                                {{ $purchase->supplier->name ?? 'N/A' }}
                            </td>
                            <td class="p-4 text-right">
                                Rs. {{ number_format($purchase->grand_total, 2) }}
                            </td>
                            <td class="p-4 text-right text-green-700">
                                Rs. {{ number_format($purchase->amount_paid, 2) }}
                            </td>
                            <td class="p-4 text-right text-red-600">
                                Rs. {{ number_format($purchase->balance_amount, 2) }}
                            </td>
                            <td class="p-4 text-center">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-medium
                                    {{ $purchase->status === 'received' ? 'bg-green-100 text-green-700' :
                                       ($purchase->status === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ ucfirst($purchase->status) }}
                                </span>
                                <div class="text-xs text-gray-500 mt-1">
                                    {{ ucfirst($purchase->payment_status) }}
                                </div>
                            </td>
                            <td class="p-4 text-right">
                                <a href="{{ route('purchases.show', $purchase) }}"
                                   class="text-indigo-600 hover:underline font-medium">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-gray-500">
                                No purchases found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4">{{ $purchases->links() }}</div>
        </div>
    </div>
@endsection

