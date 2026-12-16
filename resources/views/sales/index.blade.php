@extends('layouts.header')
@section('title', 'Sales Management')

@section('content')
@php
    $selectedMonth = $reportMonth ?? request('report_month');
    $selectedYear  = $reportYear ?? request('report_year');
    $monthLabel    = ($selectedMonth && (int) $selectedMonth >= 1 && (int) $selectedMonth <= 12)
        ? date('F', mktime(0, 0, 0, (int) $selectedMonth, 1)) . ($selectedYear ? ' ' . $selectedYear : '')
        : null;
    $monthlyRevenueValue = $monthlyRevenue ?? ($monthLabel ? ($totalRevenue ?? 0) : 0);
    $receiptSearchValue  = $receiptSearch ?? request('receipt_search', '');
@endphp

<div class="py-2">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Sales Management</h1>
            @if($monthLabel)
                <p class="text-muted small mb-0">
                    Showing filtered records for <strong>{{ $monthLabel }}</strong> across Product Sales Report and Itemized Sales Log.
                </p>
            @endif
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge text-bg-light border px-3 py-2">
                Receipts: <strong>{{ number_format($totalReceipts) }}</strong>
            </span>
            <span class="badge text-bg-light border px-3 py-2">
                Units Sold: <strong>{{ number_format($totalUnitsSold) }}</strong>
            </span>
            <span class="badge text-bg-success px-3 py-2 fs-6">
                Monthly Revenue{{ $monthLabel ? ' (' . $monthLabel . ')' : '' }}: ₱{{ number_format($monthlyRevenueValue, 2) }}
            </span>
            <span class="badge text-bg-primary px-3 py-2 fs-6">
                Total Revenue: ₱{{ number_format($totalRevenue, 2) }}
            </span>
        </div>
    </div>

    {{-- 1. Product Sales Report --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h2 class="h6 fw-bold mb-0">
                Product Sales Report
                @if($monthLabel)
                    <span class="badge text-bg-secondary ms-1">{{ $monthLabel }}</span>
                @endif
            </h2>
            <form action="{{ route('sales.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                @if($receiptSearchValue)
                    <input type="hidden" name="receipt_search" value="{{ $receiptSearchValue }}">
                @endif
                @if($search)
                    <input type="hidden" name="search" value="{{ $search }}">
                @endif
                @if($paymentMethod)
                    <input type="hidden" name="payment_method" value="{{ $paymentMethod }}">
                @endif
                @if($logDateFrom)
                    <input type="hidden" name="log_date_from" value="{{ $logDateFrom }}">
                @endif
                @if($logDateTo)
                    <input type="hidden" name="log_date_to" value="{{ $logDateTo }}">
                @endif

                <select name="report_employee_id" class="form-select form-select-sm w-auto">
                    <option value="">All Cashiers</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->employee_id }}" {{ (string) $reportEmployeeId === (string) $emp->employee_id ? 'selected' : '' }}>
                            {{ $emp->first_name }} {{ $emp->last_name }}
                        </option>
                    @endforeach
                </select>
                <input type="number" name="report_year" value="{{ $reportYear }}" class="form-control form-control-sm" style="width: 95px;" placeholder="Year" min="2000" max="2100">
                <select name="report_month" class="form-select form-select-sm w-auto">
                    <option value="">All Months</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (string) $reportMonth === (string) $m ? 'selected' : '' }}>
                            {{ date('M', mktime(0, 0, 0, $m, 1)) }}
                        </option>
                    @endfor
                </select>
                <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="text-end">Receipts</th>
                        <th class="text-end">Units Sold</th>
                        <th class="text-end">Total Sales</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salesReport as $rep)
                        <tr>
                            <td class="fw-semibold">#{{ $rep->product_id }}</td>
                            <td class="fw-semibold">{{ $rep->product_name }}</td>
                            <td>{{ $rep->category }}</td>
                            <td class="text-end">{{ number_format($rep->receipt_count) }}</td>
                            <td class="text-end">{{ number_format($rep->units_sold) }}</td>
                            <td class="text-end fw-bold text-success">₱{{ number_format($rep->total_sales, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No report data found{{ $monthLabel ? ' for ' . $monthLabel : '' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($salesReport, 'hasPages') && $salesReport->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $salesReport->links() }}
            </div>
        @endif
    </div>

    {{-- 2. Itemized Sales Log (Collapsible Unique Receipts, Max 10 per page) --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="h6 fw-bold mb-0">
                    Itemized Sales Log
                    @if($monthLabel)
                        <span class="badge text-bg-secondary ms-1">{{ $monthLabel }}</span>
                    @endif
                </h2>
                <span class="text-muted small">Click a receipt row to view items ordered.</span>
            </div>

            <form action="{{ route('sales.index') }}" method="GET" class="row g-2 align-items-end">
                @if($reportEmployeeId)
                    <input type="hidden" name="report_employee_id" value="{{ $reportEmployeeId }}">
                @endif
                @if($reportYear)
                    <input type="hidden" name="report_year" value="{{ $reportYear }}">
                @endif
                @if($reportMonth)
                    <input type="hidden" name="report_month" value="{{ $reportMonth }}">
                @endif

                <div class="col-md-2">
                    <label for="receipt_search" class="form-label small fw-semibold mb-1">Receipt #</label>
                    <input type="text" id="receipt_search" name="receipt_search" value="{{ $receiptSearchValue }}"
                           class="form-control form-control-sm" placeholder="e.g. 105 or #105">
                </div>

                <div class="col-md-3">
                    <label for="sales_log_search" class="form-label small fw-semibold mb-1">Date, Cashier, Product Name</label>
                    <input type="text" id="sales_log_search" name="search" value="{{ $search }}"
                           class="form-control form-control-sm" placeholder="Search date, cashier, product...">
                </div>

                <div class="col-md-2">
                    <label for="payment_method" class="form-label small fw-semibold mb-1">Payment</label>
                    <select id="payment_method" name="payment_method" class="form-select form-select-sm">
                        <option value="">All Payments</option>
                        <option value="CASH" {{ strtoupper((string) $paymentMethod) === 'CASH' ? 'selected' : '' }}>CASH</option>
                        <option value="GCASH" {{ strtoupper((string) $paymentMethod) === 'GCASH' ? 'selected' : '' }}>GCASH</option>
                        <option value="MAYA" {{ strtoupper((string) $paymentMethod) === 'MAYA' ? 'selected' : '' }}>MAYA</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label for="log_date_from" class="form-label small fw-semibold mb-1">Start Date</label>
                    <input type="date" id="log_date_from" name="log_date_from" value="{{ $logDateFrom }}"
                           class="form-control form-control-sm" title="Start Date">
                </div>

                <div class="col-md-2">
                    <label for="log_date_to" class="form-label small fw-semibold mb-1">End Date</label>
                    <input type="date" id="log_date_to" name="log_date_to" value="{{ $logDateTo }}"
                           class="form-control form-control-sm" title="End Date">
                </div>

                <div class="col-md-1 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Search</button>
                    @if($receiptSearchValue || $search || $paymentMethod || $logDateFrom || $logDateTo || $reportMonth || $reportYear || $reportEmployeeId)
                        <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 44px;"></th>
                        <th>Receipt #</th>
                        <th>Date</th>
                        <th>Cashier</th>
                        <th>Payment</th>
                        <th class="text-end">Items</th>
                        <th class="text-end">Receipt Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salesLogs as $receipt)
                        @php
                            $collapseId = 'receiptDetails_' . $receipt->sales_id . '_' . $loop->index;
                            $rawItems   = collect($receipt->items ?? []);

                            // Consolidate duplicate product_id rows within the same receipt
                            $items = $rawItems
                                ->unique(function ($row) {
                                    return $row->sales_detail_id ?? ($row->product_id . '-' . $row->quantity_sold . '-' . $row->unit_price_sold);
                                })
                                ->groupBy('product_id')
                                ->map(function ($prodRows) {
                                    $firstItem = clone $prodRows->first();
                                    $totalQty  = (int) $prodRows->sum(fn ($r) => (int) $r->quantity_sold);
                                    $subtotal  = round((float) $prodRows->sum(function ($r) {
                                        $qty   = (int) $r->quantity_sold;
                                        $price = (float) $r->unit_price_sold;
                                        return $price > 0 ? ($qty * $price) : (float) ($r->subtotal_price ?? 0);
                                    }), 2);

                                    $firstItem->quantity_sold  = $totalQty;
                                    $firstItem->unit_price_sold = $totalQty > 0
                                        ? round($subtotal / $totalQty, 2)
                                        : (float) $firstItem->unit_price_sold;
                                    $firstItem->subtotal_price  = $subtotal;

                                    return $firstItem;
                                })
                                ->values();

                            $totalUnits   = (int) $items->sum('quantity_sold');
                            $receiptTotal = round((float) $items->sum('subtotal_price'), 2);
                        @endphp
                        <tr role="button"
                            data-bs-toggle="collapse"
                            data-bs-target="#{{ $collapseId }}"
                            aria-expanded="false"
                            aria-controls="{{ $collapseId }}">
                            <td class="text-center text-muted">
                                <i class="bi bi-chevron-down"></i>
                            </td>
                            <td class="fw-semibold">#{{ $receipt->sales_id }}</td>
                            <td class="small text-muted">{{ \Carbon\Carbon::parse($receipt->sales_date)->format('M d, Y h:i A') }}</td>
                            <td>{{ $receipt->cashier_name }}</td>
                            <td><span class="badge text-bg-info">{{ $receipt->payment_method }}</span></td>
                            <td class="text-end">{{ number_format($totalUnits) }} units ({{ $items->count() }} {{ \Illuminate\Support\Str::plural('item', $items->count()) }})</td>
                            <td class="text-end fw-bold text-primary">₱{{ number_format($receiptTotal, 2) }}</td>
                        </tr>
                        <tr class="collapse bg-light" id="{{ $collapseId }}">
                            <td colspan="7" class="p-3">
                                <div class="border rounded bg-white p-3">
                                    <div class="fw-semibold small text-muted mb-2">
                                        Items Ordered in Receipt #{{ $receipt->sales_id }}
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Product ID</th>
                                                    <th>Product Name</th>
                                                    <th>Category</th>
                                                    <th class="text-end">Qty</th>
                                                    <th class="text-end">Unit Price</th>
                                                    <th class="text-end">Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse($items as $item)
                                                    @php
                                                        $lineSubtotal = round(((int) $item->quantity_sold) * ((float) $item->unit_price_sold), 2);
                                                    @endphp
                                                    <tr>
                                                        <td>#{{ $item->product_id }}</td>
                                                        <td class="fw-semibold">{{ $item->product_name }}</td>
                                                        <td>{{ $item->category }}</td>
                                                        <td class="text-end">{{ number_format((int) $item->quantity_sold) }}</td>
                                                        <td class="text-end">₱{{ number_format((float) $item->unit_price_sold, 2) }}</td>
                                                        <td class="text-end fw-semibold">₱{{ number_format($lineSubtotal, 2) }}</td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted py-2">No line items found for this receipt.</td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                            @if($items->isNotEmpty())
                                                <tfoot class="table-light">
                                                    <tr>
                                                        <th colspan="3" class="text-end">Total Units: {{ number_format($totalUnits) }}</th>
                                                        <th colspan="2" class="text-end">Receipt Total:</th>
                                                        <th class="text-end fw-bold text-primary">₱{{ number_format($receiptTotal, 2) }}</th>
                                                    </tr>
                                                </tfoot>
                                            @endif
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No sales records found{{ $monthLabel ? ' for ' . $monthLabel : '' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(method_exists($salesLogs, 'hasPages') && $salesLogs->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $salesLogs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection