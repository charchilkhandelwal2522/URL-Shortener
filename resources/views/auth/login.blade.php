@extends('layouts.app')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
@endpush

@section('content')
    <div class="login-page">
        <div class="login-shell">
            <div class="login-brand-bar">
                <span class="brand-badge">&gt;URL&lt;</span>
                <span class="login-brand-name">Sembark URL Shortner</span>
            </div>

            <div class="login-card">
                <h1 class="login-title">Log In</h1>

                <div class="login-form-wrap">
                    <p class="login-note">Tester note: for this assignment demo, all users currently use password <strong>password</strong>.</p>
                    <form action="{{ route('login') }}" method="POST">
                        @csrf
                        <label>Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" placeholder="e.g. sample@example.com" required>

                        <label>Password</label>
                        <input type="password" name="password" placeholder="**********" required>

                        <button class="login-btn" type="submit">Login</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
