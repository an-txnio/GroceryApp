@extends('layouts.header')
@section('title', 'Product Trash')

@section('content')
<div class="container py-4">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Product Trash</h1>
            <p class="text-muted small mb-0">Restore archived products to the catalog or permanently remove them.</p>
        </div>
        <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">
            ← Back to Products
        </a>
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

    {{-- Trash Table Card --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white py-3">
            <h2 class="h6 fw-bold mb-0">Archived Products</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                        <tr>
                            <td class="fw-semibold">#{{ $product->product_id }}</td>
                            <td class="fw-semibold">{{ $product->product_name }}</td>
                            <td>{{ $product->category }}</td>
                            <td class="text-end text-nowrap">
                                <form action="{{ route('products.restore', $product->product_id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn btn-outline-success btn-sm">Restore</button>
                                </form>

                                <form action="{{ route('products.forceDelete', $product->product_id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm"
                                            onclick="return confirm('Permanently delete this product?')">
                                        Delete Permanently
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">Trash is empty.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection