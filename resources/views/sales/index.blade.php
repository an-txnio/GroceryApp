@extends('layouts.header')
@section('title', 'Sales Management')

@section('content')
<div class="container py-4">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Sales Management</h1>
            <p class="text-muted small mb-0">Monitor product sales performance and filter itemized transaction receipts.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge text-bg-light border px-3 py-2">
                Receipts: <strong>{{ $totalReceipts }}</strong>
            </span>
            <span class="badge text-bg-light border px-3 py-2">
                Units Sold: <strong>{{ number_format($totalUnitsSold) }}</strong>
            </span>
            <span class="badge text-bg-primary px-3 py-2 fs-6">
                Total Revenue: ₱{{ number_format($totalRevenue, 2) }}
            </span>
        </div>
    </div>

    {{-- Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- 1. Product Sales Report --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h2 class="h6 fw-bold mb-0">Product Sales Report</h2>
            <form action="{{ route('sales.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                <select name="report_employee_id" class="form-select form-select-sm w-auto">
                    <option value="">All Cashiers</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->employee_id }}" {{ (string)$reportEmployeeId === (string)$emp->employee_id ? 'selected' : '' }}>
                            {{ $emp->first_name }} {{ $emp->last_name }}
                        </option>
                    @endforeach
                </select>
                <input type="number" name="report_year" value="{{ $reportYear }}" class="form-control form-control-sm" style="width: 95px;" placeholder="Year">
                <select name="report_month" class="form-select form-select-sm w-auto">
                    <option value="">All Months</option>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ (string)$reportMonth === (string)$m ? 'selected' : '' }}>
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
                            <td colspan="6" class="text-center text-muted py-4">No report data found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- 2. Itemized Sales Log --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h2 class="h6 fw-bold mb-0">Itemized Sales Log</h2>
            <form action="{{ route('sales.index') }}" method="GET" class="d-flex flex-wrap gap-2">
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm w-auto" placeholder="Receipt #, product, cashier...">
                <select name="payment_method" class="form-select form-select-sm w-auto">
                    <option value="">All Payments</option>
                    <option value="CASH" {{ $paymentMethod === 'CASH' ? 'selected' : '' }}>CASH</option>
                    <option value="GCASH" {{ $paymentMethod === 'GCASH' ? 'selected' : '' }}>GCASH</option>
                    <option value="MAYA" {{ $paymentMethod === 'MAYA' ? 'selected' : '' }}>MAYA</option>
                </select>
                <input type="date" name="log_date_from" value="{{ $logDateFrom }}" class="form-control form-control-sm w-auto">
                <input type="date" name="log_date_to" value="{{ $logDateTo }}" class="form-control form-control-sm w-auto">
                <button type="submit" class="btn btn-sm btn-primary">Search</button>
                @if($search || $paymentMethod || $logDateFrom || $logDateTo)
                    <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Receipt #</th>
                        <th>Date</th>
                        <th>Cashier</th>
                        <th>Payment</th>
                        <th>Product</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end">Price</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Receipt Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($salesLogs as $row)
                        <tr>
                            <td class="fw-semibold">#{{ $row->sales_id }}</td>
                            <td class="small text-muted">{{ \Carbon\Carbon::parse($row->sales_date)->format('M d, Y h:i A') }}</td>
                            <td>{{ $row->cashier_name }}</td>
                            <td><span class="badge text-bg-info">{{ $row->payment_method }}</span></td>
                            <td class="fw-semibold">{{ $row->product_name }}</td>
                            <td class="text-end">{{ number_format($row->quantity_sold) }}</td>
                            <td class="text-end">₱{{ number_format($row->unit_price_sold, 2) }}</td>
                            <td class="text-end">₱{{ number_format($row->subtotal_price, 2) }}</td>
                            <td class="text-end fw-bold text-primary">₱{{ number_format($row->receipt_total, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No sales records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection