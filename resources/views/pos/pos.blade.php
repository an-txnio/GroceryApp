@extends('layouts.header')
@section('title', 'POS Terminal')

@section('content')
<div class="py-2">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Point-of-Sale Terminal</h1>
        </div>
        <a href="{{ route('sales.index') }}" class="btn btn-outline-primary btn-sm">
            View Sales Log
        </a>
    </div>

    {{-- Validation Errors (Session success/error alerts are rendered in layouts.header) --}}
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        {{-- Left Column: Find and Add Products --}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Select Products</h2>
                </div>
                <div class="card-body">
                    {{-- Search Box --}}
                    <form method="GET" action="{{ route('pos.index') }}" class="mb-3">
                        <label for="search" class="form-label">Search Product</label>
                        <div class="input-group">
                            <input type="text" name="search" id="search" class="form-control"
                                   placeholder="Search product name or category" value="{{ $search }}" maxlength="100">
                            <button type="submit" class="btn btn-primary">Search</button>
                            @if($search !== '')
                                <a href="{{ route('pos.index') }}" class="btn btn-outline-secondary">Reset</a>
                            @endif
                        </div>
                    </form>

                    {{-- Add to Cart Form --}}
                    <form method="POST" action="{{ route('pos.cart.add') }}" class="pos-form">
                        @csrf
                        <input type="hidden" name="search" value="{{ $search }}">

                        <div class="mb-3">
                            <label for="product_id" class="form-label">
                                Product <span class="text-danger">*</span>
                            </label>
                            <select name="product_id" id="product_id" class="form-select" size="8" required>
                                @forelse($products as $product)
                                    @if(($product->is_active ?? 1) == 1)
                                        <option value="{{ $product->product_id }}" {{ old('product_id') == $product->product_id ? 'selected' : '' }}>
                                            {{ $product->product_name }} — ₱{{ number_format($product->unit_price, 2) }} (Stock: {{ $product->total_quantity }})
                                        </option>
                                    @endif
                                @empty
                                    <option value="" disabled>No active products found</option>
                                @endforelse
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="quantity" class="form-label">
                                Quantity <span class="text-danger">*</span>
                            </label>
                            <input type="number" name="quantity" id="quantity" class="form-control"
                                   value="{{ old('quantity', 1) }}" min="1" step="1" required>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            + Add to Cart
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right Column: Cart and Checkout --}}
        <div class="col-lg-6">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h2 class="h6 fw-bold mb-0">Current Cart</h2>
                    @if(count($cart['lines']))
                        <form method="POST" action="{{ route('pos.cart.clear') }}" class="pos-form">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="search" value="{{ $search }}">
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Clear Cart</button>
                        </form>
                    @endif
                </div>

                <div class="card-body">
                    <div class="table-responsive mb-3">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cart['lines'] as $line)
                                    <tr>
                                        <td class="fw-semibold">{{ $line['product']->product_name }}</td>
                                        <td class="text-end">₱{{ number_format($line['product']->unit_price, 2) }}</td>
                                        <td class="text-end">{{ $line['quantity'] }}</td>
                                        <td class="text-end fw-semibold">₱{{ number_format($line['subtotal'], 2) }}</td>
                                        <td class="text-end">
                                            <form method="POST" action="{{ route('pos.cart.remove', $line['product']->product_id) }}" class="pos-form">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="search" value="{{ $search }}">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">Cart is empty.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center bg-light rounded p-3 mb-3">
                        <span class="fw-bold">Total Amount</span>
                        <span class="h5 fw-bold text-primary mb-0">₱{{ number_format($cart['total'], 2) }}</span>
                    </div>

                    {{-- Checkout Form --}}
                    <form method="POST" action="{{ route('pos.checkout') }}" class="pos-form">
                        @csrf
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="employee_id" class="form-label">
                                    Cashier <span class="text-danger">*</span>
                                </label>
                                <select name="employee_id" id="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                                    <option value="" disabled {{ old('employee_id') ? '' : 'selected' }}>Select Cashier</option>
                                    @foreach($cashiers as $cashier)
                                        @if(($cashier->is_active ?? 1) == 1 && strtoupper(trim($cashier->role ?? 'CASHIER')) === 'CASHIER')
                                            <option value="{{ $cashier->employee_id }}" {{ old('employee_id') == $cashier->employee_id ? 'selected' : '' }}>
                                                {{ $cashier->first_name }} {{ $cashier->last_name }}
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                @error('employee_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label for="payment_method" class="form-label">
                                    Payment Method <span class="text-danger">*</span>
                                </label>
                                @php
                                    $validPaymentMethods = collect($paymentMethods ?? ['CASH', 'GCASH', 'MAYA'])
                                        ->map(fn($m) => strtoupper(trim($m)))
                                        ->filter(fn($m) => in_array($m, ['CASH', 'GCASH', 'MAYA']))
                                        ->unique()
                                        ->values();
                                @endphp
                                <select name="payment_method" id="payment_method" class="form-select @error('payment_method') is-invalid @enderror" required>
                                    <option value="" disabled {{ old('payment_method') ? '' : 'selected' }}>Select Payment</option>
                                    @foreach($validPaymentMethods as $method)
                                        <option value="{{ $method }}" {{ old('payment_method') === $method ? 'selected' : '' }}>
                                            {{ $method }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('payment_method')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success w-100" {{ count($cart['lines']) ? '' : 'disabled' }}>
                            Complete Checkout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form.pos-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) return;
            const submitBtn = form.querySelector('button[type="submit"]');
            if (!submitBtn) return;
            if (submitBtn.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }
            submitBtn.dataset.submitting = 'true';
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';
        });
    });
});
</script>
@endsection