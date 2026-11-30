
@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-slate-50 px-4 py-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">

            {{-- Header --}}
            <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">
                        Invoices
                    </h1>
                    <p class="mt-1 text-sm text-slate-500">
                        Manage sales invoices, payments and outstanding balances.
                    </p>
                </div>

                <a href="{{ route('invoices.create') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-indigo-600/20 transition hover:bg-indigo-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 4v16m8-8H4"/>
                    </svg>
                    Create Invoice
                </a>
            </div>

            {{-- Flash Message --}}
            @if(session('success'))
                <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Summary Cards --}}
            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">Total Invoices</p>
                        <span class="rounded-xl bg-indigo-50 p-2.5 text-indigo-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    </div>
                    <p class="mt-3 text-2xl font-bold text-slate-900">
                        {{ number_format($summary['count']) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">Matching invoices</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">Invoice Value</p>
                        <span class="rounded-xl bg-blue-50 p-2.5 text-blue-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8V6m0 2v8m0 0v2m0-2c-1.657 0-3-.895-3-2"/>
                        </svg>
                    </span>
                    </div>
                    <p class="mt-3 text-2xl font-bold text-slate-900">
                        Rs. {{ number_format($summary['total'], 2) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">Total invoice value</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">Amount Received</p>
                        <span class="rounded-xl bg-emerald-50 p-2.5 text-emerald-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    </div>
                    <p class="mt-3 text-2xl font-bold text-emerald-600">
                        Rs. {{ number_format($summary['paid'], 2) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">Total payments received</p>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-slate-500">Outstanding</p>
                        <span class="rounded-xl bg-amber-50 p-2.5 text-amber-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8v4m0 4h.01M5.07 19h13.86a2 2 0 001.73-3L13.73 4a2 2 0 00-3.46 0L3.34 16a2 2 0 001.73 3z"/>
                        </svg>
                    </span>
                    </div>
                    <p class="mt-3 text-2xl font-bold text-amber-600">
                        Rs. {{ number_format($summary['balance'], 2) }}
                    </p>
                    <p class="mt-1 text-xs text-slate-400">Remaining amount</p>
                </div>

            </div>

            {{-- Search and Filters --}}
            <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">

                <form action="{{ route('invoices.index') }}" method="GET">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-5">

                        <div class="xl:col-span-2">
                            <label for="search" class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                Search Invoices
                            </label>
                            <div class="relative">
                                <svg class="absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <circle cx="11" cy="11" r="7" stroke-width="2"/>
                                    <path stroke-linecap="round" stroke-width="2" d="m16 16 4 4"/>
                                </svg>
                                <input type="text"
                                       name="search"
                                       id="search"
                                       value="{{ request('search') }}"
                                       placeholder="Invoice number, customer or phone..."
                                       class="w-full rounded-xl border border-slate-200 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                            </div>
                        </div>

                        <div>
                            <label for="status" class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                Status
                            </label>
                            <select name="status" id="status"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                                <option value="">All Statuses</option>
                                @foreach(['draft', 'sent', 'paid', 'partial', 'overdue'] as $status)
                                    <option value="{{ $status }}" @selected(request('status') === $status)>
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="from_date" class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                From Date
                            </label>
                            <input type="date"
                                   name="from_date"
                                   id="from_date"
                                   value="{{ request('from_date') }}"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                        </div>

                        <div>
                            <label for="to_date" class="mb-2 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                To Date
                            </label>
                            <input type="date"
                                   name="to_date"
                                   id="to_date"
                                   value="{{ request('to_date') }}"
                                   class="w-full rounded-xl border border-slate-200 px-3 py-3 text-sm outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
                        </div>

                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <p class="text-xs text-slate-400">
                            Use the filters to find specific invoices.
                        </p>

                        <div class="flex gap-2">
                            <a href="{{ route('invoices.index') }}"
                               class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                                Clear Filters
                            </a>

                            <button type="submit"
                                    class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-indigo-700">
                                Apply Filters
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            {{-- Invoice Table --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col gap-2 border-b border-slate-100 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-bold text-slate-900">Invoice Records</h2>
                        <p class="mt-1 text-xs text-slate-400">
                            Showing {{ $invoices->firstItem() ?? 0 }}–{{ $invoices->lastItem() ?? 0 }}
                            of {{ $invoices->total() }} invoices
                        </p>
                    </div>
                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700">
                    {{ $invoices->total() }} Records
                </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1000px] text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">Invoice</th>
                            <th class="px-6 py-4 text-left font-semibold">Customer</th>
                            <th class="px-6 py-4 text-left font-semibold">Date</th>
                            <th class="px-6 py-4 text-right font-semibold">Total</th>
                            <th class="px-6 py-4 text-right font-semibold">Paid</th>
                            <th class="px-6 py-4 text-right font-semibold">Balance</th>
                            <th class="px-6 py-4 text-center font-semibold">Status</th>
                            <th class="px-6 py-4 text-right font-semibold">Actions</th>
                        </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                        @forelse($invoices as $invoice)
                            @php
                                $statusClasses = [
                                    'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                    'partial' => 'bg-amber-50 text-amber-700 ring-amber-200',
                                    'overdue' => 'bg-red-50 text-red-700 ring-red-200',
                                    'draft' => 'bg-slate-100 text-slate-600 ring-slate-200',
                                    'sent' => 'bg-blue-50 text-blue-700 ring-blue-200',
                                ];

                                $statusClass = $statusClasses[$invoice->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200';
                                $balance = (float) $invoice->balance_amount;
                            @endphp

                            <tr class="transition hover:bg-slate-50/70">

                                <td class="px-6 py-4">
                                    <a href="{{ route('invoices.show', $invoice) }}"
                                       class="font-bold text-indigo-600 hover:text-indigo-800">
                                        {{ $invoice->invoice_no }}
                                    </a>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $invoice->items_count ?? $invoice->items->count() }} item(s)
                                    </p>
                                </td>

                                <td class="px-6 py-4">
                                    <p class="font-semibold text-slate-800">
                                        {{ $invoice->customer?->name ?? 'Walk-in Customer' }}
                                    </p>
                                    <p class="mt-1 text-xs text-slate-400">
                                        {{ $invoice->customer?->phone ?? 'No phone number' }}
                                    </p>
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                                    {{ $invoice->invoice_date?->format('d M Y') }}
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-right font-semibold text-slate-900">
                                    Rs. {{ number_format((float) $invoice->grand_total, 2) }}
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-right font-semibold text-emerald-600">
                                    Rs. {{ number_format((float) $invoice->amount_paid, 2) }}
                                </td>

                                <td class="px-6 py-4 whitespace-nowrap text-right font-semibold {{ $balance > 0 ? 'text-amber-600' : 'text-slate-500' }}">
                                    Rs. {{ number_format($balance, 2) }}
                                </td>

                                <td class="px-6 py-4 text-center">
                                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold capitalize ring-1 {{ $statusClass }}">
                                        {{ $invoice->status }}
                                    </span>
                                </td>

                                <td class="px-6 py-4 text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('invoices.show', $invoice) }}"
                                           title="View Invoice"
                                           class="rounded-lg border border-slate-200 p-2 text-slate-600 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-600">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M2.458 12C3.732 7.943 7.523 5 12 5s8.268 2.943 9.542 7c-1.274 4.057-5.065 7-9.542 7S3.732 16.057 2.458 12z"/>
                                            </svg>
                                        </a>

                                        @if($balance > 0)
                                            <a href="{{ route('invoices.show', $invoice) }}#record-payment"
                                               title="Record Payment"
                                               class="rounded-lg border border-emerald-200 bg-emerald-50 p-2 text-emerald-700 transition hover:bg-emerald-100">
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                          d="M12 4v16m8-8H4"/>
                                                </svg>
                                            </a>
                                        @endif
                                    </div>
                                </td>

                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-16 text-center">
                                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                        </svg>
                                    </div>
                                    <h3 class="mt-4 font-bold text-slate-800">No invoices found</h3>
                                    <p class="mt-1 text-sm text-slate-400">
                                        Try changing your search or filter criteria.
                                    </p>
                                </td>
                            </tr>
                        @endforelse

                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                @if($invoices->hasPages())
                    <div class="border-t border-slate-100 px-6 py-4">
                        {{ $invoices->links() }}
                    </div>
                @endif

            </div>
        </div>
    </div>
@endsection
