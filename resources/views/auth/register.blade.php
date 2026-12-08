@extends('layouts.app', ['class' => 'register-page', 'page' => 'Create account', 'contentClass' => 'register-page', 'section' => 'auth'])

@section('content')
    <section class="auth-card auth-card-wide" aria-labelledby="register-title">
        <div class="auth-heading">
            <p class="auth-eyebrow">Get started</p>
            <h1 id="register-title">Create your account</h1>
            <p class="auth-subtitle">Set up an account to start managing your inventory.</p>
        </div>

        <form class="auth-form" method="post" action="{{ route('register') }}">
            @csrf

            <div class="auth-field">
                <label for="name">Name</label>
                <input id="name" type="text" name="name" class="auth-input{{ $errors->has('name') ? ' is-invalid' : '' }}"
                    value="{{ old('name') }}" autocomplete="name" placeholder="Your name" required autofocus>
                @include('alerts.feedback', ['field' => 'name'])
            </div>

            <div class="auth-field">
                <label for="email">Email address</label>
                <input id="email" type="email" name="email" class="auth-input{{ $errors->has('email') ? ' is-invalid' : '' }}"
                    value="{{ old('email') }}" autocomplete="email" placeholder="you@example.com" required>
                @include('alerts.feedback', ['field' => 'email'])
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" class="auth-input{{ $errors->has('password') ? ' is-invalid' : '' }}"
                    autocomplete="new-password" placeholder="Create a password" required>
                @include('alerts.feedback', ['field' => 'password'])
            </div>

            <div class="auth-field">
                <label for="password-confirmation">Confirm password</label>
                <input id="password-confirmation" type="password" name="password_confirmation" class="auth-input"
                    autocomplete="new-password" placeholder="Enter your password again" required>
            </div>

            <div class="auth-form-actions">
                <button type="submit" class="auth-submit">Create account</button>
                <p class="auth-footnote">
                    Already have an account?
                    <a href="{{ route('login') }}">Sign in</a>
                </p>
            </div>
        </form>
    </section>
@endsection
