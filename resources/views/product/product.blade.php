@extends('layouts.header')
@section('title', 'Products')

@section('content')

<div class="container">

    {{-- PAGE TITLE AND ADD PRODUCT BUTTON --}}
    <div class="d-flex justify-content-between align-items-center gap-2 mb-4">

        <h1 class="mb-0">Product Catalog Management</h1>

        <button
            type="button"
            class="btn btn-success flex-shrink-0"
            data-bs-toggle="modal"
            data-bs-target="#addProductModal">
            + Add Product
        </button>

    </div>


    {{-- SEARCH AND FILTERS --}}
    <form method="GET" action="{{ route('products.index') }}">

        <div class="row g-2 mb-3">

            {{-- SEARCH --}}
            <div class="col-md-4">

                <input
                    type="text"
                    name="search"
                    class="form-control"
                    placeholder="Search product name or category"
                    aria-label="Search products"
                    value="{{ request('search') }}"
                    maxlength="100">

            </div>


            {{-- SORT --}}
            <div class="col-md-2">

                <select
                    name="sort"
                    class="form-select"
                    aria-label="Sort products">

                    <option value="">Sort By</option>

                    <option
                        value="stock_asc"
                        {{ request('sort') == 'stock_asc' ? 'selected' : '' }}>
                        Stock Low to High
                    </option>

                </select>

            </div>


            {{-- CATEGORY FILTER --}}
            <div class="col-md-2">

                <select
                    name="category"
                    class="form-select"
                    aria-label="Filter by category">

                    <option value="">All Categories</option>

                    @foreach($categories as $category)

                        <option
                            value="{{ $category }}"
                            {{ request('category') == $category ? 'selected' : '' }}>
                            {{ $category }}
                        </option>

                    @endforeach

                </select>

            </div>


            {{-- STOCK FILTER --}}
            <div class="col-md-2">

                <select
                    name="filter"
                    class="form-select"
                    aria-label="Filter by stock">

                    <option value="">All Stock</option>

                    <option
                        value="low_stock"
                        {{ request('filter') == 'low_stock' ? 'selected' : '' }}>
                        Low Stock
                    </option>

                    <option
                        value="out_of_stock"
                        {{ request('filter') == 'out_of_stock' ? 'selected' : '' }}>
                        Out of Stock
                    </option>

                </select>

            </div>


            {{-- APPLY BUTTON --}}
            <div class="col-md-2">

                <button
                    type="submit"
                    class="btn btn-primary w-100">
                    Apply
                </button>

            </div>

        </div>


        {{-- CLEAR FILTERS --}}
        @if(request()->filled('search') ||
            request()->filled('category') ||
            request()->filled('filter') ||
            request()->filled('sort'))

            <div class="mb-3">

                <a
                    href="{{ route('products.index') }}"
                    class="btn btn-outline-secondary btn-sm">
                    Clear Filters
                </a>

            </div>

        @endif

    </form>


    {{-- PRODUCT TABLE --}}
    <div class="table-responsive">

        <table class="table table-bordered table-hover align-middle">

            <thead class="table-dark">

                <tr>
                    <th>Product ID</th>
                    <th>Product Name</th>
                    <th>Category</th>
                    <th>Unit Price</th>
                    <th>Total Quantity</th>
                    <th>Actions</th>
                </tr>

            </thead>


            <tbody>

                @forelse($products as $product)

                    <tr>

                        <td>{{ $product->product_id }}</td>

                        <td>{{ $product->product_name }}</td>

                        <td>{{ $product->category }}</td>

                        <td>
                            ₱{{ number_format($product->unit_price, 2) }}
                        </td>


                        {{-- STOCK STATUS --}}
                        <td>

                            @if($product->total_quantity == 0)

                                <span class="badge bg-danger">
                                    Out of Stock
                                </span>

                            @elseif($product->total_quantity <= 20)

                                <span class="badge bg-warning text-dark">
                                    {{ $product->total_quantity }} - Low Stock
                                </span>

                            @else

                                <span class="badge bg-success">
                                    {{ $product->total_quantity }}
                                </span>

                            @endif

                        </td>


                        {{-- ACTION BUTTONS --}}
                        <td>

                            <div class="d-flex flex-wrap gap-2">

                                {{-- EDIT BUTTON --}}
                                <button
                                    type="button"
                                    class="btn btn-warning btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editProduct{{ $product->product_id }}">
                                    Edit
                                </button>


                                {{-- DELETE BUTTON --}}
                                <button
                                    type="button"
                                    class="btn btn-danger btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#deleteProduct{{ $product->product_id }}">
                                    Delete
                                </button>

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6" class="text-center py-4">

                            <p class="text-muted mb-2">
                                No products found.
                            </p>

                            <small class="text-muted">
                                Try changing your search or filters,
                                or add a new product.
                            </small>

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>


    {{-- PAGINATION --}}
    <div class="mt-3">
        {{ $products->links() }}
    </div>

</div>



{{-- ADD PRODUCT MODAL --}}
<div
    class="modal fade"
    id="addProductModal"
    tabindex="-1"
    aria-labelledby="addProductModalLabel"
    aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content">

            <form
                action="{{ route('products.store') }}"
                method="POST"
                id="addProductForm"
                class="product-form">

                @csrf

                <input type="hidden" name="form_source" value="add">


                <div class="modal-header">

                    <h5 class="modal-title" id="addProductModalLabel">
                        Add Product
                    </h5>

                    <button
                        type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Close">
                    </button>

                </div>


                <div class="modal-body">

                    <p class="text-muted small">
                        Fields marked with
                        <span class="text-danger">*</span>
                        are required.
                    </p>


                    {{-- ADD FORM VALIDATION ERRORS --}}
                    @if($errors->any() && old('form_source') == 'add')

                        <div class="alert alert-danger" role="alert">

                            <strong>Please correct the following:</strong>

                            <ul class="mb-0 mt-2">

                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach

                            </ul>

                        </div>

                    @endif


                    {{-- CATEGORY --}}
                    <div class="mb-3">

                        <label for="add_category" class="form-label">
                            Category <span class="text-danger">*</span>
                        </label>

                        <select
                            name="category"
                            id="add_category"
                            class="form-select @if(old('form_source') == 'add') @error('category') is-invalid @enderror @endif"
                            required>

                            <option value="" disabled
                                {{ old('form_source') == 'add' && old('category') ? '' : 'selected' }}>
                                Select Category
                            </option>

                            @foreach($categories as $category)

                                <option
                                    value="{{ $category }}"
                                    {{ old('form_source') == 'add' && old('category') == $category ? 'selected' : '' }}>
                                    {{ $category }}
                                </option>

                            @endforeach

                        </select>

                        @if(old('form_source') == 'add')
                            @error('category')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        @endif

                        @if($categories->isEmpty())

                            <div class="text-danger small mt-1">
                                No categories are available.
                                A category must be created before adding a product.
                            </div>

                        @endif

                    </div>


                    {{-- PRODUCT NAME --}}
                    <div class="mb-3">

                        <label for="add_product_name" class="form-label">
                            Product Name <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            name="product_name"
                            id="add_product_name"
                            class="form-control @if(old('form_source') == 'add') @error('product_name') is-invalid @enderror @endif"
                            value="{{ old('form_source') == 'add' ? old('product_name') : '' }}"
                            maxlength="100"
                            placeholder="Enter product name"
                            required>

                        <div class="form-text">
                            Maximum of 100 characters.
                        </div>

                        @if(old('form_source') == 'add')
                            @error('product_name')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        @endif

                    </div>


                    {{-- MARKUP --}}
                    <div class="mb-3">

                        <label for="add_markup_perc" class="form-label">
                            Markup Value <span class="text-danger">*</span>
                        </label>

                        <input
                            type="number"
                            name="markup_perc"
                            id="add_markup_perc"
                            class="form-control @if(old('form_source') == 'add') @error('markup_perc') is-invalid @enderror @endif"
                            value="{{ old('form_source') == 'add' ? old('markup_perc') : '' }}"
                            min="0"
                            max="9.99"
                            step="0.01"
                            placeholder="Example: 1.20"
                            required>

                        @if(old('form_source') == 'add')
                            @error('markup_perc')
                                <div class="invalid-feedback">
                                    {{ $message }}
                                </div>
                            @enderror
                        @endif

                        <div class="form-text">
                            Enter a value between 0.00 and 9.99.
                        </div>

                    </div>


                    <div class="alert alert-info small mb-0">
                        Unit price and stock quantity are managed
                        automatically through the inventory system.
                    </div>

                </div>


                <div class="modal-footer">

                    <button
                        type="button"
                        class="btn btn-secondary"
                        data-bs-dismiss="modal">
                        Cancel
                    </button>

                    <button
                        type="submit"
                        class="btn btn-success"
                        {{ $categories->isEmpty() ? 'disabled' : '' }}>
                        Save Product
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>



{{-- EDIT PRODUCT MODALS --}}
@foreach($products as $product)

    <div
        class="modal fade"
        id="editProduct{{ $product->product_id }}"
        tabindex="-1"
        aria-labelledby="editProductLabel{{ $product->product_id }}"
        aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form
                    action="{{ route('products.update', $product->product_id) }}"
                    method="POST"
                    class="product-form">

                    @csrf
                    @method('PUT')

                    <input type="hidden" name="form_source" value="edit">

                    <input
                        type="hidden"
                        name="editing_product_id"
                        value="{{ $product->product_id }}">


                    <div class="modal-header">

                        <h5
                            class="modal-title"
                            id="editProductLabel{{ $product->product_id }}">
                            Edit Product
                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Close">
                        </button>

                    </div>


                    <div class="modal-body">

                        <p class="text-muted small">
                            Fields marked with
                            <span class="text-danger">*</span>
                            are required.
                        </p>


                        {{-- EDIT VALIDATION ERRORS --}}
                        @if($errors->any() &&
                            old('form_source') == 'edit' &&
                            old('editing_product_id') == $product->product_id)

                            <div class="alert alert-danger" role="alert">

                                <strong>Please correct the following:</strong>

                                <ul class="mb-0 mt-2">

                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach

                                </ul>

                            </div>

                        @endif


                        {{-- CATEGORY --}}
                        <div class="mb-3">

                            <label
                                for="edit_category_{{ $product->product_id }}"
                                class="form-label">
                                Category <span class="text-danger">*</span>
                            </label>

                            <select
                                name="category"
                                id="edit_category_{{ $product->product_id }}"
                                class="form-select"
                                required>

                                @foreach($categories as $category)

                                    <option
                                        value="{{ $category }}"
                                        {{
                                            (
                                                old('form_source') == 'edit' &&
                                                old('editing_product_id') == $product->product_id
                                                    ? old('category') == $category
                                                    : $product->category == $category
                                            ) ? 'selected' : ''
                                        }}>
                                        {{ $category }}
                                    </option>

                                @endforeach

                            </select>

                        </div>


                        {{-- PRODUCT NAME --}}
                        <div class="mb-3">

                            <label
                                for="edit_name_{{ $product->product_id }}"
                                class="form-label">
                                Product Name <span class="text-danger">*</span>
                            </label>

                            <input
                                type="text"
                                name="product_name"
                                id="edit_name_{{ $product->product_id }}"
                                class="form-control"
                                value="{{
                                    old('form_source') == 'edit' &&
                                    old('editing_product_id') == $product->product_id
                                        ? old('product_name')
                                        : $product->product_name
                                }}"
                                maxlength="100"
                                required>

                            <div class="form-text">
                                Maximum of 100 characters.
                            </div>

                        </div>


                        {{-- MARKUP --}}
                        <div class="mb-3">

                            <label
                                for="edit_markup_{{ $product->product_id }}"
                                class="form-label">
                                Markup Value <span class="text-danger">*</span>
                            </label>

                            <input
                                type="number"
                                name="markup_perc"
                                id="edit_markup_{{ $product->product_id }}"
                                class="form-control"
                                value="{{
                                    old('form_source') == 'edit' &&
                                    old('editing_product_id') == $product->product_id
                                        ? old('markup_perc')
                                        : $product->markup_perc
                                }}"
                                min="0"
                                max="9.99"
                                step="0.01"
                                required>

                            <div class="form-text">
                                Enter a value between 0.00 and 9.99.
                            </div>

                        </div>

                    </div>


                    <div class="modal-footer">

                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                            Cancel
                        </button>

                        <button
                            type="submit"
                            class="btn btn-primary">
                            Save Changes
                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    {{-- INCLUDE DELETE CONFIRMATION MODAL --}}
    @include('delete-modal', ['product' => $product])

@endforeach



{{-- FORM VALIDATION AND MODAL HANDLING --}}

<div
    id="modalValidationData"
    data-has-errors="{{ $errors->any() ? 'true' : 'false' }}"
    data-form-source="{{ old('form_source', '') }}"
    data-editing-product-id="{{ old('editing_product_id', '') }}"
    hidden>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    // Prevent accidental double submissions
    document.querySelectorAll('.product-form').forEach(function (form) {

        form.addEventListener('submit', function (event) {

            if (!form.checkValidity()) {
                return;
            }

            const submitButton = form.querySelector(
                'button[type="submit"]'
            );

            if (!submitButton) {
                return;
            }

            if (submitButton.disabled) {
                event.preventDefault();
                return;
            }

            submitButton.disabled = true;
            submitButton.textContent = 'Processing...';

        });

    });


    // Get validation information from Blade
    const validationData = document.getElementById(
        'modalValidationData'
    );

    if (!validationData) {
        return;
    }

    const hasErrors = validationData.dataset.hasErrors === 'true';

    const formSource = validationData.dataset.formSource;

    const editingProductId = validationData.dataset.editingProductId;


    // Only reopen a modal if validation failed
    if (!hasErrors) {
        return;
    }

    let modalId = null;


    // Add Product validation errors
    if (formSource === 'add') {

        modalId = 'addProductModal';

    }


    // Edit Product validation errors
    else if (formSource === 'edit' && editingProductId) {

        modalId = 'editProduct' + editingProductId;

    }


    // Open the correct modal
    if (modalId && window.bootstrap) {

        const modalElement = document.getElementById(modalId);

        if (modalElement) {

            const modal = bootstrap.Modal.getOrCreateInstance(
                modalElement
            );

            modal.show();

        }

    }

});
</script>

@endsection
