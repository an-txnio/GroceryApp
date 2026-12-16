<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>G5 Inventory & POS System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-4">
    <div class="container-fluid px-4 my-2">
        <span class="navbar-brand fw-bold">G5 System</span>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1">
                <li class="nav-item">
                    <a class="nav-link" href="/products">Products</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/pos">POS Terminal</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('sales.index') }}"
                        class="nav-link {{ request()->routeIs('sales.*') ? 'active fw-semibold text-white' : '' }}">
                        Sales Log
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/purchases">Stocks</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('employees.index') }}"
                        class="nav-link {{ request()->routeIs('employees.*') ? 'active fw-semibold text-white' : '' }}">
                        Employees
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('suppliers.index') }}"
                        class="nav-link {{ request()->routeIs('suppliers.*') ? 'active fw-semibold text-white' : '' }}">
                        Suppliers
                    </a>
                </li>

                <i class="bi bi-trash"></i>
            </ul>

            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a href="{{ route('trash') }}"
                    class="nav-link {{ request()->routeIs('trash') ? 'active fw-semibold text-white' : '' }}">
                        Trash
                    </a>
                </li>
            </ul>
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