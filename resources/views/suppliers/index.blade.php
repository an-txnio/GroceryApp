@extends('layouts.header')

@section('content')
<div class="row g-4">
    {{-- Left Column: Supplier Registration Form --}}
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-dark text-white fw-semibold">
                Register Supplier (<code>AddSupplier</code>)
            </div>
            <div class="card-body">
                <form action="{{ route('suppliers.store') }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">Supplier Name *</label>
                        <input type="text" name="supplier_name" value="{{ old('supplier_name') }}" class="form-control" placeholder="e.g. ABC Trading">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Email Address</label>
                        <input type="text" name="email_address" value="{{ old('email_address') }}" class="form-control" placeholder="abc@trading.com">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Contact (11 Digits) *</label>
                        <input type="text" name="contact_num" value="{{ old('contact_num') }}" class="form-control" placeholder="09123456789">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address *</label>
                        <input type="text" name="address" value="{{ old('address') }}" class="form-control" placeholder="e.g. Quezon City">
                    </div>
                    <button type="submit" class="btn btn-dark w-100">Register Supplier</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Right Column: Supplier Directory Table --}}
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0 fw-bold">Supplier Directory (<code>Supplier_T</code>)</h5>
                <form action="{{ route('suppliers.index') }}" method="GET" class="d-flex gap-2">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search supplier, email, address...">
                    <button type="submit" class="btn btn-sm btn-outline-dark">Search</button>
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
                                <td>{{ $sup->supplier_id }}</td>
                                <td>{{ $sup->supplier_name }}</td>
                                <td>{{ $sup->email_address ?? 'N/A' }}</td>
                                <td>{{ $sup->contact_num }}</td>
                                <td>{{ $sup->address }}</td>
                                <td>
                                    <span class="badge {{ $sup->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $sup->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editSupModal{{ $sup->supplier_id }}">Edit</button>
                                    @if($sup->is_active)
                                        <form action="{{ route('suppliers.deactivate', $sup->supplier_id) }}" method="POST" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-outline-danger">Deactivate</button>
                                        </form>
                                    @else
                                        <form action="{{ route('suppliers.restore', $sup->supplier_id) }}" method="POST" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-outline-success">Restore</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-4">No suppliers found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Edit Supplier Modals (Placed outside the table so background renders properly) --}}
@foreach($suppliers as $sup)
    <div class="modal fade" id="editSupModal{{ $sup->supplier_id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('suppliers.update', $sup->supplier_id) }}" method="POST" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Update Supplier #{{ $sup->supplier_id }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">Supplier Name</label>
                        <input type="text" name="supplier_name" value="{{ $sup->supplier_name }}" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Email Address</label>
                        <input type="text" name="email_address" value="{{ $sup->email_address }}" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_num" value="{{ $sup->contact_num }}" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Address</label>
                        <input type="text" name="address" value="{{ $sup->address }}" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-dark">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection