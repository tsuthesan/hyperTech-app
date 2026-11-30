@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Purchase Returns</h1>
                <p class="text-sm text-gray-500">Manage products returned to suppliers</p>
            </div>

            <a href="{{ route('purchases.index') }}"
               class="px-4 py-2 rounded-lg bg-gray-700 text-white hover:bg-gray-800">
                Purchases
            </a>
        </div>

        @if(session('success'))
            <div class="mb-5 p-4 rounded-lg bg-green-50 text-green-700 border border-green-200">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-5 p-4 rounded-lg bg-red-50 text-red-700 border border-red-200">
                {{ session('error') }}
            </div>
        @endif

        <form method="GET" class="bg-white rounded-xl border shadow-sm p-4 mb-6">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">

                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Search return, purchase or supplier"
                       class="rounded-lg border-gray-300">

                <select name="status" class="rounded-lg border-gray-300">
                    <option value="">All statuses</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="processed" @selected(request('status') === 'processed')>Processed</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                </select>

                <button type="submit"
                        class="rounded-lg bg-blue-600 text-white px-4 py-2 hover:bg-blue-700">
                    Search
                </button>
            </div>
        </form>

        <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">

                    <thead class="bg-gray-50">
                    <tr class="text-xs uppercase text-gray-500 text-left">
                        <th class="px-5 py-3">Return No.</th>
                        <th class="px-5 py-3">Date</th>
                        <th class="px-5 py-3">Purchase No.</th>
                        <th class="px-5 py-3">Supplier</th>
                        <th class="px-5 py-3 text-right">Amount</th>
                        <th class="px-5 py-3 text-center">Status</th>
                        <th class="px-5 py-3">Processed By</th>
                        <th class="px-5 py-3 text-center">Action</th>
                    </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                    @forelse($returns as $return)
                        <tr class="text-sm hover:bg-gray-50">

                            <td class="px-5 py-4 font-semibold text-gray-800">
                                {{ $return->return_no }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $return->return_date->format('d M Y') }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $return->purchase->purchase_no ?? '-' }}
                            </td>

                            <td class="px-5 py-4">
                                {{ $return->purchase->supplier->name ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold">
                                Rs. {{ number_format($return->sub_total, 2) }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                @if($return->status === 'processed')
                                    <span class="px-2.5 py-1 rounded-full bg-green-100 text-green-700 text-xs font-semibold">
                                        Processed
                                    </span>
                                @elseif($return->status === 'draft')
                                    <span class="px-2.5 py-1 rounded-full bg-yellow-100 text-yellow-700 text-xs font-semibold">
                                        Draft
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-red-100 text-red-700 text-xs font-semibold">
                                        Cancelled
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                {{ $return->processor->name ?? '-' }}
                            </td>

                            <td class="px-5 py-4 text-center">
                                <a href="{{ route('purchase-returns.show', $return) }}"
                                   class="text-blue-600 font-medium hover:underline">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                No purchase returns found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t">
                {{ $returns->links() }}
            </div>
        </div>
    </div>
@endsection
