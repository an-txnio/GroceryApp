@extends('layouts.header')
@section('title', 'Suppliers')

@section('content')
<div class="container py-4">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Supplier Management</h1>
            <p class="text-muted small mb-0">Register merchandise suppliers and maintain active vendor contact details.</p>
        </div>
        <span class="badge text-bg-light border px-3 py-2">
            Total Suppliers: <strong>{{ $suppliers->count() }}</strong>
        </span>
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
        {{-- Left Column: Supplier Registration Form --}}
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Register Supplier</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('suppliers.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Supplier Name <span class="text-danger">*</span></label>
                            <input type="text" name="supplier_name" value="{{ old('supplier_name') }}" class="form-control" placeholder="e.g. ABC Trading" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email_address" value="{{ old('email_address') }}" class="form-control" placeholder="abc@trading.com">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Number (11 Digits) <span class="text-danger">*</span></label>
                            <input type="text" name="contact_num" value="{{ old('contact_num') }}" class="form-control" placeholder="09123456789" maxlength="11" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address <span class="text-danger">*</span></label>
                            <input type="text" name="address" value="{{ old('address') }}" class="form-control" placeholder="e.g. Quezon City" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Register Supplier</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right Column: Supplier Directory Table --}}
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <h2 class="h6 fw-bold mb-0">Supplier Directory</h2>
                    <form action="{{ route('suppliers.index') }}" method="GET" class="d-flex gap-2">
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search supplier, email, address...">
                        <button type="submit" class="btn btn-sm btn-primary">Search</button>
                        @if($search)
                            <a href="{{ route('suppliers.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Supplier Name</th>
                                <th>Email</th>
                                <th>Contact</th>
                                <th>Address</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($suppliers as $sup)
                                <tr>
                                    <td class="fw-semibold">#{{ $sup->supplier_id }}</td>
                                    <td class="fw-semibold">{{ $sup->supplier_name }}</td>
                                    <td>{{ $sup->email_address ?? '—' }}</td>
                                    <td>{{ $sup->contact_num }}</td>
                                    <td>{{ $sup->address }}</td>
                                    <td>
                                        <span class="badge {{ $sup->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $sup->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editSupModal{{ $sup->supplier_id }}">Edit</button>
                                        @if($sup->is_active)
                                            <form action="{{ route('suppliers.deactivate', $sup->supplier_id) }}" method="POST" class="d-inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Deactivate</button>
                                            </form>
                                        @else
                                            <form action="{{ route('suppliers.restore', $sup->supplier_id) }}" method="POST" class="d-inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No suppliers found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Supplier Modals --}}
@foreach($suppliers as $sup)
    <div class="modal fade" id="editSupModal{{ $sup->supplier_id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('suppliers.update', $sup->supplier_id) }}" method="POST" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Update Supplier #{{ $sup->supplier_id }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" name="supplier_name" value="{{ $sup->supplier_name }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email_address" value="{{ $sup->email_address }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                        <input type="text" name="contact_num" value="{{ $sup->contact_num }}" class="form-control" maxlength="11" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Address <span class="text-danger">*</span></label>
                        <input type="text" name="address" value="{{ $sup->address }}" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection