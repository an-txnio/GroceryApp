@extends('layouts.header')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">Sales Management (<code>ViewSale</code>)</h4>
    <span class="badge bg-primary fs-6">Total Revenue: ₱{{ number_format($totalRevenue, 2) }}</span>
</div>

{{-- 1. CASHIER & PRODUCT SALES REPORT --}}
<div class="card shadow-sm mb-4">
    <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="fw-semibold">Product Sales Report</span>
        <form action="{{ route('sales.index') }}" method="GET" class="d-flex flex-wrap gap-2">
            <select name="report_employee_id" class="form-select form-select-sm w-auto">
                <option value="">All Cashiers</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->employee_id }}" {{ (string)$reportEmployeeId === (string)$emp->employee_id ? 'selected' : '' }}>
                        {{ $emp->first_name }} {{ $emp->last_name }}
                    </option>
                @endforeach
            </select>
            <input type="number" name="report_year" value="{{ $reportYear }}" class="form-control form-control-sm" style="width: 90px;" placeholder="Year">
            <select name="report_month" class="form-select form-select-sm w-auto">
                <option value="">All Months</option>
                @for($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ (string)$reportMonth === (string)$m ? 'selected' : '' }}>
                        {{ date('M', mktime(0, 0, 0, $m, 1)) }}
                    </option>
                @endfor
            </select>
            <button type="submit" class="btn btn-sm btn-warning fw-semibold">Filter</button>
            <a href="{{ route('sales.index') }}" class="btn btn-sm btn-outline-light">Reset</a>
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
                        <td>{{ $rep->product_id }}</td>
                        <td class="fw-semibold">{{ $rep->product_name }}</td>
                        <td>{{ $rep->category }}</td>
                        <td class="text-end">{{ $rep->receipt_count }}</td>
                        <td class="text-end">{{ $rep->units_sold }}</td>
                        <td class="text-end fw-bold text-success">₱{{ number_format($rep->total_sales, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No report data found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- 2. ITEMIZED SALES LOG --}}
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
        <h5 class="mb-0 fw-bold">Sales Log</h5>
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
                        <td class="fw-bold">#{{ $row->sales_id }}</td>
                        <td class="small">{{ \Carbon\Carbon::parse($row->sales_date)->format('M d, Y h:i A') }}</td>
                        <td>{{ $row->cashier_name }}</td>
                        <td><span class="badge bg-info text-dark">{{ $row->payment_method }}</span></td>
                        <td>{{ $row->product_name }}</td>
                        <td class="text-end">{{ $row->quantity_sold }}</td>
                        <td class="text-end">₱{{ number_format($row->unit_price_sold, 2) }}</td>
                        <td class="text-end">₱{{ number_format($row->subtotal_price, 2) }}</td>
                        <td class="text-end fw-bold text-primary">₱{{ number_format($row->receipt_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-3">No sales records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection