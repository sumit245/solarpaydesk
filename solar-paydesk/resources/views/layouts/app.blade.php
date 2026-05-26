<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Solar PayDesk')</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    <script src="{{ asset('assets/app.js') }}" defer></script>
</head>
<body class="@auth app @endauth">
@auth
    <header>
        <div class="header-inner">
            <a class="brand" href="{{ route('dashboard') }}">
                <img src="{{ asset('images/sugs-lloyd-logo.png') }}" alt="Sugs Lloyd Limited" class="logo-img">
                <span class="brand-text">
                    <strong>Cash Approval Tracker</strong>
                    <small>Solar Projects - Payment & Cash Flow</small>
                </span>
            </a>
            <nav class="tabs" aria-label="Primary navigation">
                <a class="tab {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
                <a class="tab {{ request()->routeIs('payment-requests.*') ? 'active' : '' }}" href="{{ route('payment-requests.index') }}">Entries</a>
                <a class="tab primary {{ request()->routeIs('payment-requests.create') ? 'active' : '' }}" href="{{ route('payment-requests.create') }}">+ New Request</a>
                <a class="tab {{ request()->routeIs('receipts.*') ? 'active' : '' }}" href="{{ route('receipts.index') }}">Payment Received</a>
                @if(auth()->user()->isAdmin())
                    <a class="tab {{ request()->routeIs('master.*') ? 'active' : '' }}" href="{{ route('master.index') }}">Master Data</a>
                @endif
            </nav>
            <div class="role-info">
                <span class="user-pill {{ auth()->user()->isAdmin() ? 'admin' : '' }}">
                    <span class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                    <span>{{ auth()->user()->name }} · {{ auth()->user()->employee_code }}</span>
                </span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-btn">Logout</button>
                </form>
            </div>
        </div>
    </header>
@endauth

<main>
    @if(session('status'))
        <div class="notice success">{{ session('status') }}</div>
    @endif
    @if(session('error'))
        <div class="notice error">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="notice error">{{ $errors->first() }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
