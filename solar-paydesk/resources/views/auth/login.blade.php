@extends('layouts.app')

@section('title', 'Sugs Lloyd Limited - Cash Approval Tracker')

@section('content')
<section class="login-wrap">
    <div class="login-card">
        <div class="login-head">
            <img src="{{ asset('images/sugs-lloyd-logo.png') }}" alt="Sugs Lloyd Limited">
            <h1>Cash Approval Tracker</h1>
            <p>Solar Projects — Sign in to continue</p>
        </div>
        <form method="POST" action="{{ route('login.store') }}" class="login-body">
            @csrf
            @if ($errors->has('login') || $errors->has('password'))
                <div class="login-error">{{ $errors->first('login') ?: $errors->first('password') }}</div>
            @endif
            <div class="field">
                <label for="login">Employee ID / User ID</label>
                <input id="login" name="login" value="{{ old('login') }}" placeholder="e.g. SL-001 or ADMIN" autocomplete="username" required autofocus>
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="login-btn">Sign In</button>
            <div class="login-hint">
                <strong>Demo credentials:</strong><br>
                Manager: <code>SL-001</code> / <code>ashish123</code> (Ashish Sadan)<br>
                Admin: <code>ADMIN</code> / <code>admin123</code><br>
                <em style="color:#94a3b8;">Manage users in Master Data → Employees after logging in as admin.</em>
            </div>
        </form>
    </div>
</section>
@endsection
