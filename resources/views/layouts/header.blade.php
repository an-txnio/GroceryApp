<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Grocery Management System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4">
    <div class="container-fluid px-4 my-2">
        <a class="navbar-brand fw-bold" href="{{ route('pos.index') }}">Grocery Management System</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 align-items-lg-center gap-2">
                <li class="nav-item">
                    <a href="{{ route('pos.index') }}"
                       class="btn btn-sm px-3 fw-semibold {{ request()->routeIs('pos.*') ? 'btn-success text-white shadow-sm' : 'btn-outline-success' }}"
                       @if(request()->routeIs('pos.*')) aria-current="page" @endif>
                        <i class="bi bi-cash-register me-1"></i>POS Terminal
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('sales.index') }}"
                       class="nav-link {{ request()->routeIs('sales.*') ? 'active fw-semibold text-white' : '' }}"
                       @if(request()->routeIs('sales.*')) aria-current="page" @endif>
                        Sales Log
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('products.index') }}"
                       class="nav-link {{ request()->routeIs('products.*') ? 'active fw-semibold text-white' : '' }}"
                       @if(request()->routeIs('products.*')) aria-current="page" @endif>
                        Products
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('stock.index') }}"
                       class="nav-link {{ request()->routeIs('stock.*') ? 'active fw-semibold text-white' : '' }}"
                       @if(request()->routeIs('stock.*')) aria-current="page" @endif>
                        Stocks
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('employees.index') }}"
                       class="nav-link {{ request()->routeIs('employees.*') ? 'active fw-semibold text-white' : '' }}"
                       @if(request()->routeIs('employees.*')) aria-current="page" @endif>
                        Employees
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('suppliers.index') }}"
                       class="nav-link {{ request()->routeIs('suppliers.*') ? 'active fw-semibold text-white' : '' }}"
                       @if(request()->routeIs('suppliers.*')) aria-current="page" @endif>
                        Suppliers
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a href="{{ route('trash') }}"
                       class="nav-link {{ request()->routeIs('trash') ? 'active fw-semibold text-white' : '' }}"
                       @if(request()->routeIs('trash')) aria-current="page" @endif>
                        <i class="bi bi-trash me-1"></i>Trash
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<div class="container pb-5">
    {{-- SQL Trigger / Stored Procedure Feedback Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <strong>Success:</strong> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <strong>Database Exception:</strong> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @yield('content')
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>