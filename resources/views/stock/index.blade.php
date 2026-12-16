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

{{-- Receive Delivery Modal (Multi-Product Batch with Shared Supplier, Processor & Delivery Date) --}}
<div class="modal fade" id="receiveDeliveryModal" tabindex="-1" aria-labelledby="receiveDeliveryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('stock.deliveries.store') }}" method="POST" id="receiveDeliveryForm" class="modal-content">
            @csrf

            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="receiveDeliveryModalLabel">Receive Delivery Batch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                {{-- Shared Delivery Metadata --}}
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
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

                    <div class="col-md-4">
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

                    <div class="col-md-4">
                        <label for="delivery_date" class="form-label">Delivery Date <span class="text-danger">*</span></label>
                        <input type="date" name="delivery_date" id="delivery_date"
                               value="{{ old('delivery_date', now()->toDateString()) }}" class="form-control" required>
                    </div>
                </div>

                {{-- Sales-Processing Style Product Search & Line Entry Bar --}}
                <div class="card bg-light border-0 mb-4">
                    <div class="card-body">
                        <div class="row g-2 align-items-end mb-3">
                            <div class="col-md-5">
                                <label for="product_search_input" class="form-label small fw-semibold mb-1">
                                    Search Product
                                </label>
                                <input type="text" id="product_search_input" class="form-control form-control-sm"
                                       placeholder="Type product name, ID, or category to filter...">
                            </div>

                            <div class="col-md-7">
                                <label for="picker_product_id" class="form-label small fw-semibold mb-1">
                                    Select Product <span class="text-danger">*</span>
                                </label>
                                <select id="picker_product_id" class="form-select form-select-sm">
                                    <option value="">Choose an active product...</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->product_id }}"
                                                data-name="{{ $product->product_name }}"
                                                data-category="{{ $product->category }}"
                                                data-price="{{ $product->unit_price }}"
                                                data-search="{{ strtolower($product->product_id . ' ' . $product->product_name . ' ' . $product->category) }}">
                                            #{{ $product->product_id }} — {{ $product->product_name }} ({{ $product->category }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label for="picker_unit_cost" class="form-label small fw-semibold mb-1">
                                    Unit Cost (₱) <span class="text-danger">*</span>
                                </label>
                                <input type="number" id="picker_unit_cost" step="0.01" min="0.01"
                                       class="form-control form-control-sm" placeholder="0.00">
                            </div>

                            <div class="col-md-3">
                                <label for="picker_quantity" class="form-label small fw-semibold mb-1">
                                    Quantity Received <span class="text-danger">*</span>
                                </label>
                                <input type="number" id="picker_quantity" step="1" min="1"
                                       class="form-control form-control-sm" placeholder="1" value="1">
                            </div>

                            <div class="col-md-3">
                                <label for="picker_expiration_date" class="form-label small fw-semibold mb-1">
                                    Expiration Date
                                </label>
                                <input type="date" id="picker_expiration_date" class="form-control form-control-sm">
                            </div>

                            <div class="col-md-3">
                                <button type="button" id="addDeliveryLineBtn" class="btn btn-sm btn-success w-100">
                                    + Add Product to Batch
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Selected Products Batch Table --}}
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle mb-0" id="deliveryLinesTable">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th class="text-end" style="width: 140px;">Unit Cost</th>
                                <th class="text-end" style="width: 130px;">Qty</th>
                                <th style="width: 155px;">Expiration Date</th>
                                <th class="text-end" style="width: 150px;">Line Subtotal</th>
                                <th class="text-center" style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="deliveryLinesBody">
                            @php
                                $oldItems = old('items', []);
                                $productMap = $products->keyBy('product_id');
                            @endphp
                            @foreach ($oldItems as $idx => $item)
                                @php
                                    $prod = $productMap->get((int) ($item['product_id'] ?? 0));
                                    $uCost = (float) ($item['unit_cost'] ?? 0);
                                    $qtyRec = (int) ($item['quantity_received'] ?? 0);
                                    $expDate = $item['expiration_date'] ?? '';
                                    $sub = round($uCost * $qtyRec, 2);
                                @endphp
                                @if($prod)
                                    <tr data-index="{{ $idx }}">
                                        <td>
                                            <span class="fw-semibold">{{ $prod->product_name }}</span>
                                            <div class="small text-muted">#{{ $prod->product_id }} · {{ $prod->category }}</div>
                                            <input type="hidden" name="items[{{ $idx }}][product_id]" value="{{ $prod->product_id }}">
                                        </td>
                                        <td>
                                            <input type="number" name="items[{{ $idx }}][unit_cost]" step="0.01" min="0.01"
                                                   value="{{ number_format($uCost, 2, '.', '') }}"
                                                   class="form-control form-control-sm text-end line-cost-input" required>
                                        </td>
                                        <td>
                                            <input type="number" name="items[{{ $idx }}][quantity_received]" step="1" min="1"
                                                   value="{{ $qtyRec }}"
                                                   class="form-control form-control-sm text-end line-qty-input" required>
                                        </td>
                                        <td>
                                            <input type="date" name="items[{{ $idx }}][expiration_date]"
                                                   value="{{ $expDate }}"
                                                   class="form-control form-control-sm line-exp-input">
                                        </td>
                                        <td class="text-end fw-semibold line-subtotal-cell">
                                            ₱{{ number_format($sub, 2) }}
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-line-btn">×</button>
                                        </td>
                                    </tr>
                                @endif
                            @endforeach
                            <tr id="emptyBatchRow" @if(count($oldItems)) style="display: none;" @endif>
                                <td colspan="6" class="text-center text-muted py-3">
                                    No products added to this delivery batch yet. Search and add products above.
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="4" class="text-end">Batch Total Cost:</th>
                                <th class="text-end fw-bold text-primary" id="batchTotalCostCell">₱0.00</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="saveDeliveryBatchBtn">Save Delivery</button>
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

    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('product_search_input');
        const productSelect = document.getElementById('picker_product_id');
        const unitCostInput = document.getElementById('picker_unit_cost');
        const qtyInput = document.getElementById('picker_quantity');
        const expInput = document.getElementById('picker_expiration_date');
        const addLineBtn = document.getElementById('addDeliveryLineBtn');
        const linesBody = document.getElementById('deliveryLinesBody');
        const emptyRow = document.getElementById('emptyBatchRow');
        const batchTotalCell = document.getElementById('batchTotalCostCell');
        const deliveryForm = document.getElementById('receiveDeliveryForm');

        const allOptions = Array.from(productSelect.options).filter((opt) => opt.value !== '');
        let lineCounter = linesBody.querySelectorAll('tr[data-index]').length;

        const formatPeso = (val) => '₱' + Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        const recalculateTotals = () => {
            let grandTotal = 0;
            linesBody.querySelectorAll('tr[data-index]').forEach((tr) => {
                const cost = parseFloat(tr.querySelector('.line-cost-input')?.value) || 0;
                const qty = parseInt(tr.querySelector('.line-qty-input')?.value, 10) || 0;
                const subtotal = cost * qty;
                grandTotal += subtotal;
                const subCell = tr.querySelector('.line-subtotal-cell');
                if (subCell) {
                    subCell.textContent = formatPeso(subtotal);
                }
            });

            if (batchTotalCell) {
                batchTotalCell.textContent = formatPeso(grandTotal);
            }

            const hasLines = linesBody.querySelectorAll('tr[data-index]').length > 0;
            if (emptyRow) {
                emptyRow.style.display = hasLines ? 'none' : '';
            }
        };

        searchInput.addEventListener('input', () => {
            const term = searchInput.value.trim().toLowerCase();
            let firstVisible = null;

            allOptions.forEach((opt) => {
                const haystack = opt.dataset.search || '';
                const match = term === '' || haystack.includes(term);
                opt.hidden = !match;
                if (match && !firstVisible) {
                    firstVisible = opt;
                }
            });

            if (productSelect.selectedOptions.length && productSelect.selectedOptions[0].hidden) {
                productSelect.value = firstVisible ? firstVisible.value : '';
            }
        });

        const attachRowEvents = (tr) => {
            tr.querySelector('.line-cost-input')?.addEventListener('input', recalculateTotals);
            tr.querySelector('.line-qty-input')?.addEventListener('input', recalculateTotals);
            tr.querySelector('.remove-line-btn')?.addEventListener('click', () => {
                tr.remove();
                recalculateTotals();
            });
        };

        linesBody.querySelectorAll('tr[data-index]').forEach(attachRowEvents);

        addLineBtn.addEventListener('click', () => {
            const selectedOpt = productSelect.selectedOptions[0];
            const productId = selectedOpt ? selectedOpt.value : '';
            const unitCost = parseFloat(unitCostInput.value);
            const qty = parseInt(qtyInput.value, 10);
            const expDate = expInput.value || '';

            if (!productId) {
                productSelect.focus();
                return;
            }
            if (!unitCost || unitCost <= 0) {
                unitCostInput.focus();
                return;
            }
            if (!qty || qty <= 0) {
                qtyInput.focus();
                return;
            }

            const idx = lineCounter++;
            const prodName = selectedOpt.dataset.name || selectedOpt.textContent;
            const prodCategory = selectedOpt.dataset.category || '';
            const subtotal = unitCost * qty;

            const tr = document.createElement('tr');
            tr.dataset.index = String(idx);
            tr.innerHTML = `
                <td>
                    <span class="fw-semibold">${prodName}</span>
                    <div class="small text-muted">#${productId}${prodCategory ? ' · ' + prodCategory : ''}</div>
                    <input type="hidden" name="items[${idx}][product_id]" value="${productId}">
                </td>
                <td>
                    <input type="number" name="items[${idx}][unit_cost]" step="0.01" min="0.01"
                           value="${unitCost.toFixed(2)}"
                           class="form-control form-control-sm text-end line-cost-input" required>
                </td>
                <td>
                    <input type="number" name="items[${idx}][quantity_received]" step="1" min="1"
                           value="${qty}"
                           class="form-control form-control-sm text-end line-qty-input" required>
                </td>
                <td>
                    <input type="date" name="items[${idx}][expiration_date]"
                           value="${expDate}"
                           class="form-control form-control-sm line-exp-input">
                </td>
                <td class="text-end fw-semibold line-subtotal-cell">
                    ${formatPeso(subtotal)}
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-line-btn">×</button>
                </td>
            `;

            linesBody.insertBefore(tr, emptyRow);
            attachRowEvents(tr);
            recalculateTotals();

            unitCostInput.value = '';
            qtyInput.value = '1';
            expInput.value = '';
            productSelect.focus();
        });

        deliveryForm?.addEventListener('submit', (event) => {
            const count = linesBody.querySelectorAll('tr[data-index]').length;
            if (count === 0) {
                event.preventDefault();
                productSelect.focus();
                return;
            }

            if (!deliveryForm.checkValidity()) return;
            const submitBtn = deliveryForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                if (submitBtn.dataset.submitting === 'true') {
                    event.preventDefault();
                    return;
                }
                submitBtn.dataset.submitting = 'true';
                submitBtn.disabled = true;
                submitBtn.textContent = 'Processing...';
            }
        });

        recalculateTotals();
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