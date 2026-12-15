@extends('layouts.header')
@section('title', 'POS Terminal')

@section('content')

<div class="container">

    {{-- PAGE TITLE --}}
    <h1 class="mb-4">Point-of-Sale Terminal</h1>


    {{-- SUCCESS MESSAGE --}}
    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif


    {{-- VALIDATION ERRORS --}}
    @if($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>Please correct the following:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif


    <div class="row g-4">

        {{-- LEFT SIDE: FIND AND ADD PRODUCTS --}}
        <div class="col-lg-6">

            <div class="card">

                <div class="card-header fw-bold">Add Products</div>

                <div class="card-body">

                    {{-- 2.3 SEARCH BOX --}}
                    <form method="GET" action="{{ route('pos.index') }}" class="mb-3">

                        <label for="search" class="form-label">Search Product</label>

                        <div class="input-group">

                            <input
                                type="text"
                                name="search"
                                id="search"
                                class="form-control"
                                placeholder="Search product name or category"
                                value="{{ $search }}"
                                maxlength="100">

                            <button type="submit" class="btn btn-primary">Search</button>

                            @if($search !== '')
                                <a href="{{ route('pos.index') }}" class="btn btn-outline-secondary">Clear</a>
                            @endif

                        </div>

                    </form>


                    {{-- ADD TO CART FORM --}}
                    <form method="POST" action="{{ route('pos.cart.add') }}">

                        @csrf

                        <input type="hidden" name="search" value="{{ $search }}">

                        {{-- 2.4 PRODUCT SELECTOR --}}
                        <div class="mb-3">

                            <label for="product_id" class="form-label">
                                Product <span class="text-danger">*</span>
                            </label>

                            <select
                                name="product_id"
                                id="product_id"
                                class="form-select"
                                size="8"
                                required>

                                @forelse($products as $product)
                                    <option
                                        value="{{ $product->product_id }}"
                                        {{ old('product_id') == $product->product_id ? 'selected' : '' }}>
                                        {{ $product->product_name }}
                                        — ₱{{ number_format($product->unit_price, 2) }}
                                        (Stock: {{ $product->total_quantity }})
                                    </option>
                                @empty
                                    <option value="" disabled>No products found</option>
                                @endforelse

                            </select>

                        </div>


                        {{-- 2.5 QUANTITY INPUT --}}
                        <div class="mb-3">

                            <label for="quantity" class="form-label">
                                Quantity <span class="text-danger">*</span>
                            </label>

                            <input
                                type="number"
                                name="quantity"
                                id="quantity"
                                class="form-control"
                                value="{{ old('quantity', 1) }}"
                                min="1"
                                step="1"
                                required>

                        </div>


                        <button type="submit" class="btn btn-primary w-100">
                            Add to Cart
                        </button>

                    </form>

                </div>

            </div>

        </div>


        {{-- RIGHT SIDE: CART AND CHECKOUT --}}
        <div class="col-lg-6">

            <div class="card">

                <div class="card-header d-flex justify-content-between align-items-center">

                    <span class="fw-bold">Cart</span>

                    @if(count($cart['lines']))
                        <form method="POST" action="{{ route('pos.cart.clear') }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="search" value="{{ $search }}">
                            <button type="submit" class="btn btn-outline-secondary btn-sm">
                                Clear Cart
                            </button>
                        </form>
                    @endif

                </div>

                <div class="card-body">

                    {{-- CART TABLE --}}
                    <div class="table-responsive">

                        <table class="table table-bordered table-hover align-middle">

                            <thead class="table-dark">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Qty</th>
                                    <th class="text-end">Subtotal</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                @forelse($cart['lines'] as $line)

                                    <tr>
                                        <td>{{ $line['product']->product_name }}</td>
                                        <td class="text-end">₱{{ number_format($line['product']->unit_price, 2) }}</td>
                                        <td class="text-end">{{ $line['quantity'] }}</td>
                                        <td class="text-end">₱{{ number_format($line['subtotal'], 2) }}</td>
                                        <td>
                                            <form
                                                method="POST"
                                                action="{{ route('pos.cart.remove', $line['product']->product_id) }}">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="search" value="{{ $search }}">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    Remove
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                @empty

                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            Cart is empty
                                        </td>
                                    </tr>

                                @endforelse

                            </tbody>

                        </table>

                    </div>


                    {{-- TOTAL --}}
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fs-5 fw-bold">Total</span>
                        <span class="fs-4 fw-bold">₱{{ number_format($cart['total'], 2) }}</span>
                    </div>


                    <hr>


                    {{-- CHECKOUT FORM --}}
                    <form method="POST" action="{{ route('pos.checkout') }}">

                        @csrf

                        {{-- 2.1 CASHIER DROPDOWN --}}
                        <div class="mb-3">

                            <label for="employee_id" class="form-label">
                                Cashier <span class="text-danger">*</span>
                            </label>

                            <select
                                name="employee_id"
                                id="employee_id"
                                class="form-select @error('employee_id') is-invalid @enderror"
                                required>

                                <option value="" disabled {{ old('employee_id') ? '' : 'selected' }}>
                                    Select Cashier
                                </option>

                                @foreach($cashiers as $cashier)
                                    <option
                                        value="{{ $cashier->employee_id }}"
                                        {{ old('employee_id') == $cashier->employee_id ? 'selected' : '' }}>
                                        {{ $cashier->first_name }} {{ $cashier->last_name }}
                                    </option>
                                @endforeach

                            </select>

                            @error('employee_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                        </div>


                        {{-- 2.2 PAYMENT METHOD DROPDOWN --}}
                        <div class="mb-3">

                            <label for="payment_method" class="form-label">
                                Payment Method <span class="text-danger">*</span>
                            </label>

                            <select
                                name="payment_method"
                                id="payment_method"
                                class="form-select @error('payment_method') is-invalid @enderror"
                                required>

                                <option value="" disabled {{ old('payment_method') ? '' : 'selected' }}>
                                    Select Payment Method
                                </option>

                                @foreach($paymentMethods as $method)
                                    <option
                                        value="{{ $method }}"
                                        {{ old('payment_method') === $method ? 'selected' : '' }}>
                                        {{ $method }}
                                    </option>
                                @endforeach

                            </select>

                            @error('payment_method')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                        </div>


                        <button
                            type="submit"
                            class="btn btn-success w-100 btn-lg"
                            {{ count($cart['lines']) ? '' : 'disabled' }}>
                            Checkout
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

@endsection