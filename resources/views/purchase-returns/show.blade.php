@extends('layouts.app')

@section('content')
    <div class="max-w-7xl mx-auto px-4 py-6">

        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-800">Purchase Return Details</h1>
                <p class="text-sm text-gray-500 mt-1">
                    {{ $purchaseReturn->return_no }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <a href="{{ route('purchase-returns.index') }}"
                   class="px-4 py-2 rounded-lg bg-gray-600 text-white hover:bg-gray-700">
                    Return History
                </a>

                <a href="{{ route('purchases.show', $purchaseReturn->purchase) }}"
                   class="px-4 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                    Original Purchase
                </a>
            </div>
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

        @if($errors->any())
            <div class="mb-5 p-4 rounded-lg bg-red-50 text-red-700 border border-red-200">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">

            <div class="bg-white border rounded-xl shadow-sm p-5">
                <p class="text-sm text-gray-500">Return Number</p>
                <p class="font-bold text-gray-800 mt-1">
                    {{ $purchaseReturn->return_no }}
                </p>
            </div>

            <div class="bg-white border rounded-xl shadow-sm p-5">
                <p class="text-sm text-gray-500">Return Date</p>
                <p class="font-bold text-gray-800 mt-1">
                    {{ $purchaseReturn->return_date->format('d M Y') }}
                </p>
            </div>

            <div class="bg-white border rounded-xl shadow-sm p-5">
                <p class="text-sm text-gray-500">Return Amount</p>
                <p class="font-bold text-orange-600 text-xl mt-1">
                    Rs. {{ number_format($purchaseReturn->sub_total, 2) }}
                </p>
            </div>

            <div class="bg-white border rounded-xl shadow-sm p-5">
                <p class="text-sm text-gray-500">Status</p>

                @if($purchaseReturn->status === 'processed')
                    <span class="inline-block mt-2 px-3 py-1 rounded-full bg-green-100 text-green-700 text-sm font-semibold">
                    Processed
                </span>
                @elseif($purchaseReturn->status === 'draft')
                    <span class="inline-block mt-2 px-3 py-1 rounded-full bg-yellow-100 text-yellow-700 text-sm font-semibold">
                    Draft
                </span>
                @else
                    <span class="inline-block mt-2 px-3 py-1 rounded-full bg-red-100 text-red-700 text-sm font-semibold">
                    Cancelled
                </span>
                @endif
                @if($purchaseReturn->status === 'processed')
                    <div class="bg-green-50 border border-green-200 rounded-xl p-5 mb-6">

                        <h2 class="font-semibold text-green-900 mb-4">
                            Return Processing Information
                        </h2>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                            <div>
                                <p class="text-xs text-green-700">Processed By</p>
                                <p class="font-semibold text-green-900">
                                    {{ $purchaseReturn->processor->name ?? 'User unavailable' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-green-700">Processed Date</p>
                                <p class="font-semibold text-green-900">
                                    {{ $purchaseReturn->processed_at?->format('d M Y') ?? '-' }}
                                </p>
                            </div>

                            <div>
                                <p class="text-xs text-green-700">Processed Time</p>
                                <p class="font-semibold text-green-900">
                                    {{ $purchaseReturn->processed_at?->format('h:i A') ?? '-' }}
                                </p>
                            </div>

                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="bg-white border rounded-xl shadow-sm p-5 mb-6">
            <h2 class="font-semibold text-gray-800 mb-4">Purchase Information</h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <p class="text-xs text-gray-500">Purchase Number</p>
                    <p class="font-medium">
                        {{ $purchaseReturn->purchase->purchase_no }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Supplier</p>
                    <p class="font-medium">
                        {{ $purchaseReturn->purchase->supplier->name ?? '-' }}
                    </p>
                </div>

                <div>
                    <p class="text-xs text-gray-500">Created By</p>
                    <p class="font-medium">
                        {{ $purchaseReturn->creator->name ?? '-' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="p-5 border-b">
                <h2 class="font-semibold text-gray-800">Returned Products</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                    <tr class="text-xs uppercase text-gray-500 text-left">
                        <th class="px-5 py-3">Product</th>
                        <th class="px-5 py-3 text-center">Quantity</th>
                        <th class="px-5 py-3 text-right">Unit Cost</th>
                        <th class="px-5 py-3 text-right">Total</th>
                    </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                    @forelse($purchaseReturn->items as $item)
                        <tr class="text-sm">
                            <td class="px-5 py-4">
                                <p class="font-medium text-gray-800">
                                    {{ $item->product->name ?? 'Product unavailable' }}
                                </p>
                                <p class="text-xs text-gray-500">
                                    {{ $item->product->product_code ?? '' }}
                                </p>
                            </td>

                            <td class="px-5 py-4 text-center">
                                {{ number_format($item->quantity) }}
                            </td>

                            <td class="px-5 py-4 text-right">
                                Rs. {{ number_format($item->unit_cost, 2) }}
                            </td>

                            <td class="px-5 py-4 text-right font-semibold">
                                Rs. {{ number_format($item->total_price, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-gray-500">
                                No return items found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>

                    <tfoot class="bg-gray-50">
                    <tr>
                        <td colspan="3" class="px-5 py-4 text-right font-bold">
                            Return Total
                        </td>
                        <td class="px-5 py-4 text-right font-bold text-orange-600">
                            Rs. {{ number_format($purchaseReturn->sub_total, 2) }}
                        </td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        @if($purchaseReturn->notes)
            <div class="bg-white border rounded-xl shadow-sm p-5 mb-6">
                <h2 class="font-semibold text-gray-800 mb-2">Notes</h2>
                <p class="text-sm text-gray-600 whitespace-pre-line">
                    {{ $purchaseReturn->notes }}
                </p>
            </div>
        @endif

        @if($purchaseReturn->status === 'draft' && auth()->user()->can('purchases.returns.process'))
            <div class="bg-orange-50 border border-orange-200 rounded-xl p-5">
                <h2 class="font-semibold text-orange-900">Process Purchase Return</h2>

                <p class="text-sm text-orange-800 mt-1 mb-4">
                    Processing this return will reduce product stock and update the supplier balance.
                    Make sure the returned goods have physically been sent to the supplier.
                </p>

                <form method="POST"
                      action="{{ route('purchase-returns.process', $purchaseReturn) }}"
                      onsubmit="return confirm('Are you sure you want to process this purchase return? Stock will be reduced.')">
                    @csrf

                    <button type="submit"
                            class="px-5 py-2.5 rounded-lg bg-orange-600 text-white font-semibold hover:bg-orange-700">
                        Process Return
                    </button>
                </form>
            </div>
        @endif

        @if($purchaseReturn->status === 'processed')
            <div class="bg-green-50 border border-green-200 rounded-xl p-5">
                <p class="font-semibold text-green-800">Return successfully processed</p>
                <p class="text-sm text-green-700 mt-1">
                    Processed on:
                    {{ $purchaseReturn->processed_at?->format('d M Y h:i A') ?? 'Not recorded' }}
                </p>
            </div>
        @endif

    </div>
@endsection

