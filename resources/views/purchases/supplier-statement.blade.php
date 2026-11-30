@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6">

        <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
            <div>
                <h1 class="text-2xl font-bold">Supplier Statement</h1>
                <p class="text-gray-500">{{ $supplier->name }}</p>
            </div>

            <button onclick="window.print()"
                    class="bg-gray-800 text-white rounded-lg px-4 py-2">
                Print Statement
            </button>
        </div>

        <form method="GET" class="bg-white border rounded-xl p-4 mb-5">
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

                <button class="bg-indigo-600 text-white rounded-lg px-4 py-2">
                    Filter
                </button>

                <a href="{{ route('purchases.supplier-statement', $supplier) }}"
                   class="border rounded-lg px-4 py-2">Clear</a>
            </div>
        </form>

        <div class="bg-white border rounded-xl overflow-hidden">
            <div class="p-5 border-b">
                <h2 class="font-semibold">Account Transactions</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50">
                    <tr>
                        <th class="p-3 text-left">Date</th>
                        <th class="p-3 text-left">Reference</th>
                        <th class="p-3 text-left">Description</th>
                        <th class="p-3 text-right">Purchase (Rs.)</th>
                        <th class="p-3 text-right">Payment (Rs.)</th>
                        <th class="p-3 text-right">Balance (Rs.)</th>
                    </tr>
                    </thead>


                    <tbody class="divide-y">

                    {{-- Opening Balance --}}
                    <tr class="bg-blue-50 font-semibold">
                        <td colspan="3" class="p-3">
                            Opening Balance
                        </td>

                        <td class="p-3 text-right">-</td>
                        <td class="p-3 text-right">-</td>

                        <td class="p-3 text-right">
                            Rs. {{ number_format($openingBalance, 2) }}
                        </td>
                    </tr>

                    {{-- Transactions --}}
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td class="p-3">
                                {{ \Carbon\Carbon::parse($transaction['date'])->format('d M Y') }}
                            </td>

                            <td class="p-3">
                                {{ $transaction['reference'] }}
                            </td>

                            <td class="p-3">
                                {{ $transaction['description'] }}
                            </td>

                            <td class="p-3 text-right">
                                {{ $transaction['debit'] > 0
                                    ? number_format($transaction['debit'], 2)
                                    : '-' }}
                            </td>

                            <td class="p-3 text-right">
                                {{ $transaction['credit'] > 0
                                    ? number_format($transaction['credit'], 2)
                                    : '-' }}
                            </td>

                            <td class="p-3 text-right font-semibold">
                                Rs. {{ number_format($transaction['balance'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-gray-500">
                                No transactions found for this period.
                            </td>
                        </tr>
                    @endforelse

                    </tbody>

                    <tfoot class="bg-gray-50 font-bold">
                    <tr>
                        <td colspan="5" class="p-4 text-right">
                            Closing Balance
                        </td>

                        <td class="p-4 text-right">
                            Rs. {{ number_format($closingBalance, 2) }}
                        </td>
                    </tr>
                    </tfoot>


                    <tfoot class="bg-gray-50 font-bold">
                    <tr>
                        <td colspan="5" class="p-4 text-right">Closing Balance</td>
                        <td class="p-4 text-right">
                            Rs. {{ number_format($balance, 2) }}
                        </td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <style>
        @media print {
            nav, aside, button, form, a { display: none !important; }
            body { background: white !important; }
            .max-w-7xl { max-width: 100% !important; }
        }
    </style>
@endsection
