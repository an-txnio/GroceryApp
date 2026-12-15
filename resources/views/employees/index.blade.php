@extends('layouts.header')

@section('content')
<div class="row g-4">
    {{-- Left Column: Employee Registration Form --}}
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white fw-semibold">
                Register Employee (<code>AddEmployee</code>)
            </div>
            <div class="card-body">
                <form action="{{ route('employees.store') }}" method="POST">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" value="{{ old('first_name') }}" class="form-control" placeholder="e.g. Juan">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Middle Name</label>
                        <input type="text" name="middle_name" value="{{ old('middle_name') }}" class="form-control" placeholder="Optional">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" value="{{ old('last_name') }}" class="form-control" placeholder="e.g. Tamad">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Role *</label>
                        <input type="text" name="role" value="{{ old('role') }}" class="form-control" placeholder="e.g. Cashier">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact (11 Digits) *</label>
                        <input type="text" name="contact_num" value="{{ old('contact_num') }}" class="form-control" placeholder="09123456789">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Register Employee</button>
                </form>
            </div>
        </div>
    </div>

    {{-- Right Column: Employee Directory Table --}}
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h5 class="mb-0 fw-bold">Personnel Directory (<code>Employee_T</code>)</h5>
                <form action="{{ route('employees.index') }}" method="GET" class="d-flex gap-2">
                    <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, role, phone...">
                    <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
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
                                <td>{{ $emp->employee_id }}</td>
                                <td>{{ $emp->first_name }} {{ $emp->middle_name }} {{ $emp->last_name }}</td>
                                <td>{{ $emp->role }}</td>
                                <td>{{ $emp->contact_num }}</td>
                                <td>
                                    <span class="badge {{ $emp->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $emp->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editEmpModal{{ $emp->employee_id }}">Edit</button>
                                    @if($emp->is_active)
                                        <form action="{{ route('employees.deactivate', $emp->employee_id) }}" method="POST" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-outline-danger">Deactivate</button>
                                        </form>
                                    @else
                                        <form action="{{ route('employees.restore', $emp->employee_id) }}" method="POST" class="d-inline">
                                            @csrf @method('PATCH')
                                            <button class="btn btn-sm btn-outline-success">Restore</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted py-4">No employees found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Edit Employee Modals (Placed outside the table so background renders properly) --}}
@foreach($employees as $emp)
    <div class="modal fade" id="editEmpModal{{ $emp->employee_id }}" tabindex="-1">
        <div class="modal-dialog">
            <form action="{{ route('employees.update', $emp->employee_id) }}" method="POST" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title">Update Employee #{{ $emp->employee_id }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label">First Name</label>
                        <input type="text" name="first_name" value="{{ $emp->first_name }}" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Middle Name</label>
                        <input type="text" name="middle_name" value="{{ $emp->middle_name }}" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Last Name</label>
                        <input type="text" name="last_name" value="{{ $emp->last_name }}" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Role</label>
                        <input type="text" name="role" value="{{ $emp->role }}" class="form-control">
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_num" value="{{ $emp->contact_num }}" class="form-control">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection