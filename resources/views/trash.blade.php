@extends('layouts.header')

@section('title', 'Trash')

@section('content')

<div class="container">

    <h1 class="mb-4">Product Trash</h1>

    <a href="{{ route('products.index') }}"
       class="btn btn-primary mb-3">
        Back to Products
    </a>

    <table class="table table-bordered">

        <thead class="table-dark">
            <tr>
                <th>Product ID</th>
                <th>Product Name</th>
                <th>Category</th>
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

                        <form
                            action="{{ route('products.restore', $product->product_id) }}"
                            method="POST"
                            class="d-inline">

                            @csrf
                            @method('PATCH')

                            <button
                                type="submit"
                                class="btn btn-success btn-sm">

                                Restore

                            </button>

                        </form>

                        <form
                            action="{{ route('products.forceDelete', $product->product_id) }}"
                            method="POST"
                            class="d-inline">

                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="btn btn-danger btn-sm"
                                onclick="return confirm('Permanently delete this product?')">

                                Delete Permanently

                            </button>

                        </form>

                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="4" class="text-center">
                        Trash is empty.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@endsection