@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6">

        <div class="mb-6">
            <h1 class="text-2xl font-bold">Purchase Reports</h1>
            <p class="text-gray-500 text-sm">Supplier purchase performance</p>
        </div>

        <form method="GET" class="bg-white border rounded-xl p-4 mb-6">
            <div class="flex flex-wrap gap-3 items-end">
                <div>
                    <label class="block text-sm mb-1">From Date</label>
                    <input type="date" name="from_date"
                           value="{{ request('from_date') }}"
                           class="rounded-lg border-gray-300">
                </div>

                <div>
                    <label class="block text-sm mb-1">To Date</label>
                    <input type="date" name="to_date"
                           value="{{ request('to_date') }}"
                           class="rounded-lg border-gray-300">
                </div>

                <button class="bg-indigo-600 text-white px-4 py-2 rounded-lg">
                    Generate Report
                </button>

                <a href="{{ route('purchases.reports') }}"
                   class="border px-4 py-2 rounded-lg">Clear</a>

                <button type="button" onclick="window.print()"
                        class="border px-4 py-2 rounded-lg">
                    Print
                </button>
            </div>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white border rounded-xl p-5">
                <p class="text-sm text-gray-500">Received Purchases</p>
                <p class="text-2xl font-bold">{{ number_format($summary['count']) }}</p>
            </div>

            <div class="bg-white border rounded-xl p-5">
                <p class="text-sm text-gray-500">Purchase Total</p>
                <p class="text-2xl font-bold">Rs. {{ number_format($summary['total'], 2) }}</p>
            </div>

            <div class="bg-white border rounded-xl p-5">
                <p class="text-sm text-gray-500">Total Paid</p>
                <p class="text-2xl font-bold text-green-700">Rs. {{ number_format($summary['paid'], 2) }}</p>
            </div>

            <div class="bg-white border rounded-xl p-5">
                <p class="text-sm text-gray-500">Outstanding</p>
                <p class="text-2xl font-bold text-red-600">Rs. {{ number_format($summary['balance'], 2) }}</p>
            </div>
        </div>

        <div class="bg-white border rounded-xl overflow-hidden mb-6">
            <div class="p-5 border-b">
                <h2 class="font-semibold">Supplier Summary</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="p-3 text-left">Supplier</th>
                        <th class="p-3 text-right">Purchases</th>
                        <th class="p-3 text-right">Total (Rs.)</th>
                        <th class="p-3 text-right">Paid (Rs.)</th>
                        <th class="p-3 text-right">Balance (Rs.)</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y">
                    @forelse ($supplierTotals as $row)
                        <tr>
                            <td class="p-3">{{ $row->supplier->name ?? 'Supplier unavailable' }}</td>
                            <td class="p-3 text-right">{{ number_format($row->purchase_count) }}</td>
                            <td class="p-3 text-right">{{ number_format($row->total_amount, 2) }}</td>
                            <td class="p-3 text-right text-green-700">{{ number_format($row->paid_amount, 2) }}</td>
                            <td class="p-3 text-right text-red-600">{{ number_format($row->balance_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-gray-500">
                                No purchase records found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white border rounded-xl overflow-hidden">
            <div class="p-5 border-b">
                <h2 class="font-semibold">Purchase Details</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="p-3 text-left">Purchase No.</th>
                        <th class="p-3 text-left">Date</th>
                        <th class="p-3 text-left">Supplier</th>
                        <th class="p-3 text-right">Total (Rs.)</th>
                        <th class="p-3 text-right">Paid (Rs.)</th>
                        <th class="p-3 text-right">Balance (Rs.)</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y">
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td class="p-3">
                                <a href="{{ route('purchases.show', $purchase) }}"
                                   class="text-indigo-600 hover:underline">
                                    {{ $purchase->purchase_no }}
                                </a>
                            </td>
                            <td class="p-3">{{ $purchase->purchase_date->format('d M Y') }}</td>
                            <td class="p-3">{{ $purchase->supplier->name ?? 'N/A' }}</td>
                            <td class="p-3 text-right">{{ number_format($purchase->grand_total, 2) }}</td>
                            <td class="p-3 text-right">{{ number_format($purchase->amount_paid, 2) }}</td>
                            <td class="p-3 text-right">{{ number_format($purchase->balance_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-gray-500">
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
