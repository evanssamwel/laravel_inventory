<nav class="auth-nav" aria-label="Account navigation">
    <div class="auth-nav-inner">
        <a class="auth-brand" href="{{ route('login') }}">
            <span class="auth-brand-mark" aria-hidden="true">LI</span>
            <span class="auth-brand-name">{{ config('app.name') }}</span>
        </a>
        <div class="auth-nav-links">
            <a class="auth-nav-link" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>
                Sign in
            </a>
            <a class="auth-nav-button" href="{{ route('register') }}">
                Create account
            </a>
        </div>
    </div>
</nav>
