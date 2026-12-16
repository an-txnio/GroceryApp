@extends('layouts.header')
@section('title', 'Products')

@section('content')
<div class="py-2">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Product Catalog Management</h1>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                + Add Product
            </button>
        </div>
    </div>

    {{-- Catalog Card --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <form method="GET" action="{{ route('products.index') }}">
                <div class="row g-2 align-items-center">
                    <div class="col-md-4">
                        <input type="text" name="search" class="form-control form-control-sm"
                               placeholder="Search Product ID or Product Name..."
                               value="{{ request('search') }}" maxlength="100">
                    </div>

                    <div class="col-md-2">
                        <select name="sort" class="form-select form-select-sm">
                            <option value="">Sort By</option>
                            <option value="id_asc" {{ request('sort') == 'id_asc' ? 'selected' : '' }}>Product ID (Ascending)</option>
                            <option value="id_desc" {{ request('sort') == 'id_desc' ? 'selected' : '' }}>Product ID (Descending)</option>
                            <option value="stock_asc" {{ request('sort') == 'stock_asc' ? 'selected' : '' }}>Stock Low to High</option>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <select name="category" class="form-select form-select-sm">
                            <option value="">All Categories</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" {{ request('category') == $category ? 'selected' : '' }}>
                                    {{ $category }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-2">
                        <select name="filter" class="form-select form-select-sm">
                            <option value="">All Stock</option>
                            <option value="low_stock" {{ request('filter') == 'low_stock' ? 'selected' : '' }}>Low Stock</option>
                            <option value="out_of_stock" {{ request('filter') == 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                        </select>
                    </div>

                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100">Apply</button>
                        @if(request()->filled('search') || request()->filled('category') || request()->filled('filter') || request()->filled('sort'))
                            <a href="{{ route('products.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th class="text-end">Unit Price</th>
                        <th class="text-center">Stock Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td class="fw-semibold">#{{ $product->product_id }}</td>
                            <td class="fw-semibold">{{ $product->product_name }}</td>
                            <td>{{ $product->category }}</td>
                            <td class="text-end">₱{{ number_format($product->unit_price, 2) }}</td>
                            <td class="text-center">
                                @if($product->total_quantity == 0)
                                    <span class="badge text-bg-danger">Out of Stock</span>
                                @elseif($product->total_quantity <= 20)
                                    <span class="badge text-bg-warning">{{ $product->total_quantity }} — Low Stock</span>
                                @else
                                    <span class="badge text-bg-success">{{ $product->total_quantity }}</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-warning btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#editProduct{{ $product->product_id }}">
                                    Edit
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm"
                                        data-bs-toggle="modal" data-bs-target="#deleteProduct{{ $product->product_id }}">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                No products found. Try adjusting your filters or add a new product.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
            <div class="card-footer bg-white py-3">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</div>

{{-- Add Product Modal --}}
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('products.store') }}" method="POST" id="addProductForm" class="product-form">
                @csrf
                <input type="hidden" name="form_source" value="add">

                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="addProductModalLabel">Add Product</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <p class="text-muted small">Fields marked with <span class="text-danger">*</span> are required. Unit price is calculated automatically from unit cost and markup multiplier.</p>

                    @if($errors->any() && old('form_source') == 'add')
                        <div class="alert alert-danger" role="alert">
                            <strong>Please correct the following:</strong>
                            <ul class="mb-0 mt-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="add_category" class="form-label">Category <span class="text-danger">*</span></label>
                        <select name="category" id="add_category"
                                class="form-select @if(old('form_source') == 'add') @error('category') is-invalid @enderror @endif" required>
                            <option value="" disabled {{ old('form_source') == 'add' && old('category') ? '' : 'selected' }}>Select Category</option>
                            @foreach($categories as $category)
                                <option value="{{ $category }}" {{ old('form_source') == 'add' && old('category') == $category ? 'selected' : '' }}>
                                    {{ $category }}
                                </option>
                            @endforeach
                        </select>
                        @if(old('form_source') == 'add')
                            @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="add_product_name" class="form-label">Product Name <span class="text-danger">*</span></label>
                        <input type="text" name="product_name" id="add_product_name"
                               class="form-control @if(old('form_source') == 'add') @error('product_name') is-invalid @enderror @endif"
                               value="{{ old('form_source') == 'add' ? old('product_name') : '' }}"
                               maxlength="100" placeholder="Enter product name" required>
                        <div class="form-text">Maximum of 100 characters.</div>
                        @if(old('form_source') == 'add')
                            @error('product_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="add_markup_perc" class="form-label">Markup Multiplier <span class="text-danger">*</span></label>
                        <input type="number" name="markup_perc" id="add_markup_perc"
                               class="form-control @if(old('form_source') == 'add') @error('markup_perc') is-invalid @enderror @endif"
                               value="{{ old('form_source') == 'add' ? old('markup_perc') : '' }}"
                               min="1.00" max="9.99" step="0.01" placeholder="Example: 1.20" required>
                        <div class="form-text">Enter a multiplier between 1.00 and 9.99 (validated by TR_Product_In_Validate).</div>
                        @if(old('form_source') == 'add')
                            @error('markup_perc')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" {{ $categories->isEmpty() ? 'disabled' : '' }}>Save Product</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit & Delete Modals --}}
@foreach($products as $product)
    @php
        $latestCost = $product->latest_purchase_unit_cost !== null
            ? (float) $product->latest_purchase_unit_cost
            : null;
        $initialMarkup = (old('form_source') == 'edit' && old('editing_product_id') == $product->product_id)
            ? (float) old('markup_perc', $product->markup_perc)
            : (float) $product->markup_perc;
        $previewPrice = $latestCost !== null
            ? round($latestCost * $initialMarkup, 2)
            : round((float) $product->unit_price, 2);
    @endphp

    <div class="modal fade" id="editProduct{{ $product->product_id }}" tabindex="-1" aria-labelledby="editProductLabel{{ $product->product_id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="{{ route('products.update', $product->product_id) }}" method="POST" class="product-form">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="form_source" value="edit">
                    <input type="hidden" name="editing_product_id" value="{{ $product->product_id }}">

                    <div class="modal-header">
                        <h5 class="modal-title fw-bold" id="editProductLabel{{ $product->product_id }}">Edit Product #{{ $product->product_id }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>

                    <div class="modal-body">
                        @if($errors->any() && old('form_source') == 'edit' && old('editing_product_id') == $product->product_id)
                            <div class="alert alert-danger" role="alert">
                                <strong>Please correct the following:</strong>
                                <ul class="mb-0 mt-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="edit_category_{{ $product->product_id }}" class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category" id="edit_category_{{ $product->product_id }}" class="form-select" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category }}"
                                        {{ (old('form_source') == 'edit' && old('editing_product_id') == $product->product_id ? old('category') == $category : $product->category == $category) ? 'selected' : '' }}>
                                        {{ $category }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="edit_name_{{ $product->product_id }}" class="form-label">Product Name <span class="text-danger">*</span></label>
                            <input type="text" name="product_name" id="edit_name_{{ $product->product_id }}" class="form-control"
                                   value="{{ old('form_source') == 'edit' && old('editing_product_id') == $product->product_id ? old('product_name') : $product->product_name }}"
                                   maxlength="100" required>
                        </div>

                        <div class="mb-3">
                            <label for="edit_markup_{{ $product->product_id }}" class="form-label">Markup Multiplier <span class="text-danger">*</span></label>
                            <input type="number" name="markup_perc" id="edit_markup_{{ $product->product_id }}"
                                   class="form-control edit-markup-input"
                                   data-latest-cost="{{ $latestCost !== null ? number_format($latestCost, 2, '.', '') : '' }}"
                                   data-preview-target="#edit_price_preview_{{ $product->product_id }}"
                                   value="{{ old('form_source') == 'edit' && old('editing_product_id') == $product->product_id ? old('markup_perc') : $product->markup_perc }}"
                                   min="1.00" max="9.99" step="0.01" required>
                        </div>

                        <div class="mb-0">
                            <label class="form-label">Computed Unit Price (Auto-Generated)</label>
                            <input type="text" id="edit_price_preview_{{ $product->product_id }}"
                                   class="form-control bg-light"
                                   value="₱{{ number_format($previewPrice, 2) }}" readonly tabindex="-1">
                            <div class="form-text">
                                @if($latestCost !== null)
                                    Latest Unit Cost: ₱{{ number_format($latestCost, 2) }} × Markup Multiplier
                                @else
                                    No stock purchase cost recorded yet; updates once stock is received.
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('delete-modal', ['product' => $product])
@endforeach

<div id="modalValidationData"
     data-has-errors="{{ $errors->any() ? 'true' : 'false' }}"
     data-form-source="{{ old('form_source', '') }}"
     data-editing-product-id="{{ old('editing_product_id', '') }}"
     hidden>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.edit-markup-input').forEach(function (input) {
        const previewEl = input.dataset.previewTarget
            ? document.querySelector(input.dataset.previewTarget)
            : null;
        const latestCost = parseFloat(input.dataset.latestCost);

        if (!previewEl || Number.isNaN(latestCost)) return;

        const updatePreview = function () {
            const markup = parseFloat(input.value);
            if (!Number.isNaN(markup) && markup > 0) {
                previewEl.value = '₱' + (latestCost * markup).toFixed(2);
            }
        };

        input.addEventListener('input', updatePreview);
        input.addEventListener('change', updatePreview);
    });

    document.querySelectorAll('.product-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) return;
            const submitButton = form.querySelector('button[type="submit"]');
            if (!submitButton) return;
            if (submitButton.disabled) {
                event.preventDefault();
                return;
            }
            submitButton.disabled = true;
            submitButton.textContent = 'Processing...';
        });
    });

    const validationData = document.getElementById('modalValidationData');
    if (!validationData || validationData.dataset.hasErrors !== 'true') return;

    const formSource = validationData.dataset.formSource;
    const editingProductId = validationData.dataset.editingProductId;
    const modalId = formSource === 'add'
        ? 'addProductModal'
        : (formSource === 'edit' && editingProductId ? 'editProduct' + editingProductId : null);

    if (modalId && window.bootstrap) {
        const modalElement = document.getElementById(modalId);
        if (modalElement) {
            bootstrap.Modal.getOrCreateInstance(modalElement).show();
        }
    }
});
</script>
@endsection