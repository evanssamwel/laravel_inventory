@extends('layouts.app', ['class' => 'login-page', 'page' => 'Sign in', 'contentClass' => 'login-page', 'section' => 'auth'])

@section('content')
    <section class="auth-card" aria-labelledby="login-title">
        <div class="auth-heading">
            <p class="auth-eyebrow">Inventory management</p>
            <h1 id="login-title">Welcome back</h1>
            <p class="auth-subtitle">Sign in to manage your products, sales, and stock.</p>
        </div>

        <form class="auth-form" method="post" action="{{ route('login') }}">
            @csrf

            <div class="auth-field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" class="auth-input{{ $errors->has('email') ? ' is-invalid' : '' }}"
                    value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required autofocus>
                @include('alerts.feedback', ['field' => 'email'])
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" class="auth-input{{ $errors->has('password') ? ' is-invalid' : '' }}"
                    autocomplete="current-password" placeholder="Enter your password" required>
                @include('alerts.feedback', ['field' => 'password'])
            </div>

            <div class="auth-form-actions">
                <button type="submit" class="auth-submit">Sign in</button>
                <p class="auth-footnote">
                    New to {{ config('app.name') }}?
                    <a href="{{ route('register') }}">Create an account</a>
                </p>
            </div>
        </form>
    </section>
@endsection
