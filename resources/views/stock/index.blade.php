@extends('layouts.header')
@section('title', 'Stock & Purchases')

@section('content')
<div class="py-2">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Stock Purchase & Receiving</h1>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#receiveDeliveryModal">
            + Receive Delivery
        </button>
    </div>

    {{-- Form Validation Errors (Session success/error alerts are rendered in layouts.header) --}}
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Please review the form inputs:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Purchase Orders Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <h2 class="h6 fw-bold mb-0">Purchase Orders</h2>

            <form method="GET" action="{{ route('stock.index') }}" class="d-flex flex-wrap gap-2">
                <input type="text"
                       name="search"
                       value="{{ $search ?? request('search', '') }}"
                       class="form-control form-control-sm"
                       style="min-width: 240px;"
                       placeholder="Search PO #, supplier, staff, product..."
                       maxlength="100">
                <button type="submit" class="btn btn-sm btn-primary">Search</button>
                @if(!empty($search ?? request('search')))
                    <a href="{{ route('stock.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                @endif
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width: 52px;" class="text-center"></th>
                        <th>PO ID</th>
                        <th>Order Date</th>
                        <th>Supplier</th>
                        <th>Processed By</th>
                        <th class="text-center">Line Items</th>
                        <th class="text-end">Total Purchase Cost</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($purchaseOrders as $po)
                        @php
                            $collapseId = 'purchase-order-' . $po->stock_purchase_id;
                            $employeeFullName = trim(implode(' ', array_filter([
                                $po->employee->first_name ?? null,
                                $po->employee->middle_name ?? null,
                                $po->employee->last_name ?? null,
                            ])));
                        @endphp

                        {{-- Clickable Purchase Order Row (Colorized when collapsed) --}}
                        <tr class="po-row table-primary bg-opacity-25"
                            style="cursor: pointer;"
                            data-bs-toggle="collapse"
                            data-bs-target="#{{ $collapseId }}"
                            aria-expanded="false"
                            aria-controls="{{ $collapseId }}">
                            <td class="text-center">
                                <span class="badge rounded-pill text-bg-primary po-chevron-badge">▾</span>
                            </td>
                            <td class="fw-semibold text-primary">#{{ $po->stock_purchase_id }}</td>
                            <td>{{ optional($po->order_date)->format('Y-m-d') ?? $po->order_date }}</td>
                            <td class="fw-semibold">{{ $po->supplier->supplier_name ?? '—' }}</td>
                            <td>{{ $employeeFullName !== '' ? $employeeFullName : '—' }}</td>
                            <td class="text-center">
                                <span class="badge text-bg-info">{{ $po->details->count() }}</span>
                            </td>
                            <td class="text-end fw-semibold">
                                ₱{{ number_format((float) $po->total_cost, 2) }}
                            </td>
                        </tr>

                        {{-- Expandable Line Items --}}
                        <tr>
                            <td colspan="7" class="p-0 border-0">
                                <div class="collapse bg-light p-3" id="{{ $collapseId }}">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <span class="fw-semibold small text-uppercase text-muted">
                                            Delivery Line Items — Purchase Order #{{ $po->stock_purchase_id }}
                                        </span>
                                        <span class="small text-muted">
                                            Total Purchase Cost: <strong>₱{{ number_format((float) $po->total_cost, 2) }}</strong>
                                        </span>
                                    </div>

                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover bg-white border mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Detail ID</th>
                                                    <th>Product</th>
                                                    <th>Delivery Date</th>
                                                    <th class="text-end">Quantity Received</th>
                                                    <th class="text-end">Unit Cost</th>
                                                    <th class="text-end">Line Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse ($po->details as $detail)
                                                    @php
                                                        $lineSubtotal = (float) $detail->unit_cost * (int) $detail->quantity_received;
                                                    @endphp
                                                    <tr>
                                                        <td>#{{ $detail->stock_purchase_detail_id }}</td>
                                                        <td>{{ $detail->product->product_name ?? '—' }}</td>
                                                        <td>{{ optional($detail->delivery_date)->format('Y-m-d') ?? $detail->delivery_date }}</td>
                                                        <td class="text-end">{{ number_format((int) $detail->quantity_received) }}</td>
                                                        <td class="text-end">₱{{ number_format((float) $detail->unit_cost, 2) }}</td>
                                                        <td class="text-end fw-semibold">₱{{ number_format($lineSubtotal, 2) }}</td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="6" class="text-center text-muted py-3">
                                                            No delivery line items found for this purchase order.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-light">
                                                    <th colspan="5" class="text-end">Total Purchase Cost:</th>
                                                    <th class="text-end">₱{{ number_format((float) $po->total_cost, 2) }}</th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                @if(!empty($search ?? request('search')))
                                    No purchase orders matched "<strong>{{ $search ?? request('search') }}</strong>".
                                @else
                                    No purchase orders recorded yet. Click <strong>+ Receive Delivery</strong> to add one.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Receive Delivery Modal --}}
<div class="modal fade" id="receiveDeliveryModal" tabindex="-1" aria-labelledby="receiveDeliveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('stock.deliveries.store') }}" method="POST" class="modal-content">
            @csrf

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="receiveDeliveryModalLabel">Receive Delivery</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="supplier_id" class="form-label">Supplier <span class="text-danger">*</span></label>
                        <select name="supplier_id" id="supplier_id" class="form-select" required>
                            <option value="">Select Supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->supplier_id }}" @selected(old('supplier_id') == $supplier->supplier_id)>
                                    {{ $supplier->supplier_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="employee_id" class="form-label">Processed By <span class="text-danger">*</span></label>
                        <select name="employee_id" id="employee_id" class="form-select" required>
                            <option value="">Select Employee</option>
                            @foreach ($employees as $employee)
                                @php
                                    $empName = trim(implode(' ', array_filter([
                                        $employee->first_name,
                                        $employee->middle_name,
                                        $employee->last_name,
                                    ])));
                                @endphp
                                <option value="{{ $employee->employee_id }}" @selected(old('employee_id') == $employee->employee_id)>
                                    {{ $empName }}{{ $employee->role ? ' — ' . $employee->role : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="product_id" class="form-label">Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="product_id" class="form-select" required>
                            <option value="">Select Product</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->product_id }}" @selected(old('product_id') == $product->product_id)>
                                    {{ $product->product_name }} ({{ $product->category }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="unit_cost" class="form-label">Unit Cost <span class="text-danger">*</span></label>
                        <input type="number" name="unit_cost" id="unit_cost" step="0.01" min="0.01"
                               value="{{ old('unit_cost') }}" class="form-control" placeholder="0.00" required>
                    </div>

                    <div class="col-md-6">
                        <label for="quantity_received" class="form-label">Quantity Received <span class="text-danger">*</span></label>
                        <input type="number" name="quantity_received" id="quantity_received" step="1" min="1"
                               value="{{ old('quantity_received') }}" class="form-control" placeholder="0" required>
                    </div>

                    <div class="col-md-6">
                        <label for="delivery_date" class="form-label">Delivery Date <span class="text-danger">*</span></label>
                        <input type="date" name="delivery_date" id="delivery_date"
                               value="{{ old('delivery_date', now()->toDateString()) }}" class="form-control" required>
                    </div>

                    <div class="col-md-6">
                        <label for="expiration_date" class="form-label">Expiration Date</label>
                        <input type="date" name="expiration_date" id="expiration_date"
                               value="{{ old('expiration_date') }}" class="form-control">
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Delivery</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.querySelectorAll('.po-row').forEach((row) => {
        const targetSelector = row.getAttribute('data-bs-target');
        const collapseEl = targetSelector ? document.querySelector(targetSelector) : null;
        const badge = row.querySelector('.po-chevron-badge');

        if (!collapseEl) return;

        collapseEl.addEventListener('show.bs.collapse', () => {
            row.classList.remove('table-primary', 'bg-opacity-25');
            row.classList.add('table-active');
            if (badge) {
                badge.classList.remove('text-bg-primary');
                badge.classList.add('text-bg-dark');
                badge.textContent = '▴';
            }
        });

        collapseEl.addEventListener('hide.bs.collapse', () => {
            row.classList.remove('table-active');
            row.classList.add('table-primary', 'bg-opacity-25');
            if (badge) {
                badge.classList.remove('text-bg-dark');
                badge.classList.add('text-bg-primary');
                badge.textContent = '▾';
            }
        });
    });
</script>
@if ($errors->any())
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalEl = document.getElementById('receiveDeliveryModal');
        if (modalEl && window.bootstrap?.Modal) {
            new window.bootstrap.Modal(modalEl).show();
        }
    });
</script>
@endif
@endsection