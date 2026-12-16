@extends('layouts.header')
@section('title', 'Employees')

@section('content')
<div class="container py-4">
    {{-- Page Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h4 fw-bold mb-1">Employee Management</h1>
            <p class="text-muted small mb-0">Register staff members, assign roles, and manage active personnel accounts.</p>
        </div>
        <span class="badge text-bg-light border px-3 py-2">
            Total Staff: <strong>{{ $employees->count() }}</strong>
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
        {{-- Left Column: Employee Registration Form --}}
        <div class="col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-0">Register Employee</h2>
                </div>
                <div class="card-body">
                    <form action="{{ route('employees.store') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">First Name <span class="text-danger">*</span></label>
                            <input type="text" name="first_name" value="{{ old('first_name') }}" class="form-control" placeholder="e.g. Juan" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Middle Name</label>
                            <input type="text" name="middle_name" value="{{ old('middle_name') }}" class="form-control" placeholder="Optional">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Last Name <span class="text-danger">*</span></label>
                            <input type="text" name="last_name" value="{{ old('last_name') }}" class="form-control" placeholder="e.g. Dela Cruz" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Role <span class="text-danger">*</span></label>
                            <input type="text" name="role" value="{{ old('role') }}" class="form-control" placeholder="e.g. Cashier" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Contact Number (11 Digits) <span class="text-danger">*</span></label>
                            <input type="text" name="contact_num" value="{{ old('contact_num') }}" class="form-control" placeholder="09123456789" maxlength="11" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Register Employee</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Right Column: Employee Directory Table --}}
        <div class="col-lg-8">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
                    <h2 class="h6 fw-bold mb-0">Personnel Directory</h2>
                    <form action="{{ route('employees.index') }}" method="GET" class="d-flex gap-2">
                        <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, role, phone...">
                        <button type="submit" class="btn btn-sm btn-primary">Search</button>
                        @if($search)
                            <a href="{{ route('employees.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Full Name</th>
                                <th>Role</th>
                                <th>Contact</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($employees as $emp)
                                <tr>
                                    <td class="fw-semibold">#{{ $emp->employee_id }}</td>
                                    <td>{{ $emp->first_name }} {{ $emp->middle_name }} {{ $emp->last_name }}</td>
                                    <td>{{ $emp->role }}</td>
                                    <td>{{ $emp->contact_num }}</td>
                                    <td>
                                        <span class="badge {{ $emp->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">
                                            {{ $emp->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editEmpModal{{ $emp->employee_id }}">Edit</button>
                                        @if($emp->is_active)
                                            <form action="{{ route('employees.deactivate', $emp->employee_id) }}" method="POST" class="d-inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Deactivate</button>
                                            </form>
                                        @else
                                            <form action="{{ route('employees.restore', $emp->employee_id) }}" method="POST" class="d-inline">
                                                @csrf @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No employees found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Edit Employee Modals --}}
@foreach($employees as $emp)
    <div class="modal fade" id="editEmpModal{{ $emp->employee_id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form action="{{ route('employees.update', $emp->employee_id) }}" method="POST" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Update Employee #{{ $emp->employee_id }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" name="first_name" value="{{ $emp->first_name }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Middle Name</label>
                        <input type="text" name="middle_name" value="{{ $emp->middle_name }}" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" name="last_name" value="{{ $emp->last_name }}" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <input type="text" name="role" value="{{ $emp->role }}" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label">Contact Number <span class="text-danger">*</span></label>
                        <input type="text" name="contact_num" value="{{ $emp->contact_num }}" class="form-control" maxlength="11" required>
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