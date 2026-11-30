@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Supplier Refunds</h1>
                <p class="text-sm text-gray-500">Money received back from suppliers</p>
            </div>

            <a href="{{ route('purchases.index') }}"
               class="px-4 py-2 bg-gray-700 text-white rounded-lg hover:bg-gray-800">
                Back to Purchases
            </a>
        </div>

        @if(session('success'))
            <div class="mb-4 rounded-lg bg-green-100 text-green-800 p-3">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white rounded-xl shadow-sm border p-5 mb-6">
            <p class="text-sm text-gray-500">Total supplier refunds received</p>
            <p class="text-2xl font-bold text-green-700">
                Rs. {{ number_format($totalRefunds, 2) }}
            </p>
        </div>

        <form method="GET" class="bg-white rounded-xl shadow-sm border p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Search purchase, supplier or reference"
                       class="rounded-lg border-gray-300">

                <input type="date"
                       name="from_date"
                       value="{{ request('from_date') }}"
                       class="rounded-lg border-gray-300">

                <input type="date"
                       name="to_date"
                       value="{{ request('to_date') }}"
                       class="rounded-lg border-gray-300">

                <button class="rounded-lg bg-blue-600 text-white px-4 py-2 hover:bg-blue-700">
                    Filter
                </button>
            </div>
        </form>

        <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr class="text-left text-xs uppercase text-gray-500">
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Purchase No.</th>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3">Return No.</th>
                        <th class="px-5 py-3">Method</th>
                        <th class="px-5 py-3">Reference</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                    </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                    @forelse($refunds as $refund)
                        <tr class="text-sm hover:bg-gray-50">
                            <td class="px-5 py-4">
                                {{ $refund->refund_date->format('d M Y') }}
                            </td>

                            <td class="px-5 py-4">
                                <a href="{{ route('purchases.show', $refund->purchase) }}"
                                   class="font-medium text-blue-600 hover:underline">
                                    {{ $refund->purchase->purchase_no }}
                                </a>
                            </td>

                            <td class="px-5 py-4">
                                {{ $refund->purchase->supplier->name ?? '-' }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $refund->purchaseReturn->return_no ?? '-' }}
                            </td>

                            <td class="px-5 py-4 capitalize">
                                {{ str_replace('_', ' ', $refund->refund_method) }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $refund->reference ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold text-green-700">
                                Rs. {{ number_format($refund->amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                No supplier refunds found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t">
                {{ $refunds->links() }}
            </div>
        </div>
    </div>
@endsection
