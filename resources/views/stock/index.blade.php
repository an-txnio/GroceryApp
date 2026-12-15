@extends('layouts.header')
@section('content')

<div class="container py-4">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 mb-1">Stock Purchase & Receiving</h1>
            <p class="text-muted small mb-0">
                Click any purchase order row to expand and inspect delivery line items, unit costs, and total purchase cost.
            </p>
        </div>
        <button type="button"
                class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#receiveDeliveryModal">
            + Receive Delivery
        </button>
    </div>

    {{-- Flash & Validation Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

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

    {{-- 4.2 Purchase Orders Table --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h2 class="h6 mb-0">4.2 Purchase Orders</h2>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered mb-0 align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th style="width: 44px;" class="text-center"></th>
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

                            {{-- Clickable Purchase Order Row --}}
                            <tr class="po-row"
                                data-bs-toggle="collapse"
                                data-bs-target="#{{ $collapseId }}"
                                aria-expanded="false"
                                aria-controls="{{ $collapseId }}">
                                <td class="text-center text-muted">
                                    <span class="chevron-icon">▾</span>
                                </td>
                                <td class="fw-semibold">#{{ $po->stock_purchase_id }}</td>
                                <td>{{ optional($po->order_date)->format('Y-m-d') ?? $po->order_date }}</td>
                                <td>{{ $po->supplier->supplier_name ?? '—' }}</td>
                                <td>{{ $employeeFullName !== '' ? $employeeFullName : '—' }}</td>
                                <td class="text-center">
                                    <span class="badge text-bg-secondary">{{ $po->details->count() }}</span>
                                </td>
                                <td class="text-end fw-semibold">
                                    {{ number_format((float) $po->total_cost, 2) }}
                                </td>
                            </tr>

                            {{-- Expandable Line Items Row --}}
                            <tr>
                                <td colspan="7" class="p-0 border-0">
                                    <div class="collapse line-items-panel p-3" id="{{ $collapseId }}">
                                        @php
                                            $supplierSpecId = 'supplier-spec-' . $po->stock_purchase_id;
                                        @endphp

                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                            <span class="fw-semibold small text-uppercase text-muted">
                                                Delivery Line Items — Purchase Order #{{ $po->stock_purchase_id }}
                                            </span>

                                            <div class="d-flex align-items-center gap-3">
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-secondary supplier-toggle-btn"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#{{ $supplierSpecId }}"
                                                        data-target="#{{ $supplierSpecId }}"
                                                        aria-expanded="false"
                                                        aria-controls="{{ $supplierSpecId }}">
                                                    Show Supplier Specifics
                                                </button>

                                                <span class="small text-muted">
                                                    Total Purchase Cost: <strong>{{ number_format((float) $po->total_cost, 2) }}</strong>
                                                </span>
                                            </div>
                                        </div>

                                        {{-- Collapsible / Unhidable Supplier Specifics Panel --}}
                                        <div class="collapse mb-3" id="{{ $supplierSpecId }}">
                                            <div class="card card-body bg-white border">
                                                <div class="d-flex justify-content-between align-items-center mb-2">
                                                    <strong class="small text-uppercase text-muted">Supplier Specifics</strong>
                                                    <span class="badge {{ ($po->supplier->is_active ?? false) ? 'text-bg-success' : 'text-bg-secondary' }}">
                                                        {{ ($po->supplier->is_active ?? false) ? 'Active' : 'Inactive' }}
                                                    </span>
                                                </div>
                                                <div class="row g-2 small">
                                                    <div class="col-md-4">
                                                        <span class="text-muted">Supplier Name:</span>
                                                        <div class="fw-semibold">{{ $po->supplier->supplier_name ?? '—' }}</div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <span class="text-muted">Contact Number:</span>
                                                        <div class="fw-semibold">{{ $po->supplier->contact_num ?? '—' }}</div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <span class="text-muted">Email Address:</span>
                                                        <div class="fw-semibold">{{ $po->supplier->email_address ?? '—' }}</div>
                                                    </div>
                                                    <div class="col-12">
                                                        <span class="text-muted">Address:</span>
                                                        <div class="fw-semibold">{{ $po->supplier->address ?? '—' }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-sm table-striped table-hover bg-white mb-0">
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
                                                            <td class="text-end">{{ number_format((float) $detail->unit_cost, 2) }}</td>
                                                            <td class="text-end fw-semibold">{{ number_format($lineSubtotal, 2) }}</td>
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
                                                        <th class="text-end">{{ number_format((float) $po->total_cost, 2) }}</th>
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
                                    No purchase orders recorded yet. Click <strong>+ Receive Delivery</strong> to add one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- 4.1 Receive Delivery Form Modal --}}
<div class="modal fade" id="receiveDeliveryModal" tabindex="-1" aria-labelledby="receiveDeliveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form action="{{ route('stock.deliveries.store') }}" method="POST" class="modal-content">
            @csrf

            <div class="modal-header">
                <h5 class="modal-title" id="receiveDeliveryModalLabel">4.1 Receive Delivery</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    {{-- Supplier Dropdown --}}
                    <div class="col-md-6">
                        <label for="supplier_id" class="form-label">
                            Supplier <span class="text-danger">*</span>
                        </label>
                        <select name="supplier_id" id="supplier_id" class="form-select" required>
                            <option value="">-- Select Supplier --</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->supplier_id }}" @selected(old('supplier_id') == $supplier->supplier_id)>
                                    {{ $supplier->supplier_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Employee Dropdown --}}
                    <div class="col-md-6">
                        <label for="employee_id" class="form-label">
                            Employee <span class="text-danger">*</span>
                        </label>
                        <select name="employee_id" id="employee_id" class="form-select" required>
                            <option value="">-- Select Employee --</option>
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

                    {{-- Product Dropdown --}}
                    <div class="col-12">
                        <label for="product_id" class="form-label">
                            Product <span class="text-danger">*</span>
                        </label>
                        <select name="product_id" id="product_id" class="form-select" required>
                            <option value="">-- Select Product --</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->product_id }}" @selected(old('product_id') == $product->product_id)>
                                    {{ $product->product_name }} ({{ $product->category }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Unit Cost --}}
                    <div class="col-md-6">
                        <label for="unit_cost" class="form-label">
                            Unit Cost <span class="text-danger">*</span>
                        </label>
                        <input type="number"
                               name="unit_cost"
                               id="unit_cost"
                               step="0.01"
                               min="0.01"
                               value="{{ old('unit_cost') }}"
                               class="form-control"
                               placeholder="0.00"
                               required>
                    </div>

                    {{-- Quantity Received --}}
                    <div class="col-md-6">
                        <label for="quantity_received" class="form-label">
                            Quantity Received <span class="text-danger">*</span>
                        </label>
                        <input type="number"
                               name="quantity_received"
                               id="quantity_received"
                               step="1"
                               min="1"
                               value="{{ old('quantity_received') }}"
                               class="form-control"
                               placeholder="0"
                               required>
                    </div>

                    {{-- Delivery Date --}}
                    <div class="col-md-6">
                        <label for="delivery_date" class="form-label">
                            Delivery Date <span class="text-danger">*</span>
                        </label>
                        <input type="date"
                               name="delivery_date"
                               id="delivery_date"
                               value="{{ old('delivery_date', now()->toDateString()) }}"
                               class="form-control"
                               required>
                    </div>

                    {{-- Expiration Date --}}
                    <div class="col-md-6">
                        <label for="expiration_date" class="form-label">
                            Expiration Date
                        </label>
                        <input type="date"
                               name="expiration_date"
                               id="expiration_date"
                               value="{{ old('expiration_date') }}"
                               class="form-control">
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

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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