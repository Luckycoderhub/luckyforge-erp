@extends('preview.shell')
@section('title', 'Sign In')
@section('content')
<main class="entry {{ $profiles ? '' : 'solo' }}">
    <section class="panel signin">
        <div class="art" aria-hidden="true">
            <svg viewBox="0 0 340 108" fill="none">
                <defs><pattern id="grid" width="48" height="24" patternUnits="userSpaceOnUse"><path d="M0 0L48 24M48 0L0 24" stroke="#afa9ff" opacity=".25"/></pattern></defs>
                <path fill="url(#grid)" d="M0 0h340v108H0z"/>
                @foreach(['#8171f8','#b1a5ff','#69efca'] as $i => $color)
                    <g transform="translate(243,{{ 78 - $i*22 }})"><path fill="{{ $color }}" d="M-53 0 0-26 53 0v9L0 35-53 9Z"/><path d="M-53 0 0 26 53 0v9L0 35-53 9Z" fill="#141f47" opacity=".36"/></g>
                @endforeach
                <path stroke="#69efca" stroke-width="2" d="M0 59 64 27 126 58 167 38"/><circle fill="#69efca" cx="167" cy="38" r="4"/>
            </svg>
        </div>
        <div class="inside">
            <small>ERP SECURE GATEWAY</small>
            <h1>Welcome back</h1>
            <p>Sign in to your workspace.</p>
            @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
            @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
            @if(isset($profiles['admin']))
                @include('preview.enter')
                <div class="divider">Staff sign-in</div>
            @endif
            <form method="post" id="login-form" action="{{ route('login.submit') }}">
                @csrf
                <label for="login-email">Email address</label>
                <input type="email" name="email" id="login-email" value="{{ old('email') }}" autocomplete="username" placeholder="name@company.com" required>
                <label for="login-password">Password</label>
                <input id="login-password" type="password" name="password" required autocomplete="current-password" placeholder="Enter password">
                <label class="remember"><input type="checkbox" name="remember" value="1"> Remember me</label>
                <button class="primary" id="login-submit-btn">Sign In to Portal <span aria-hidden="true">→</span></button>
            </form>
        </div>
    </section>
    @if($profiles)
        <section class="explore" aria-labelledby="explore-heading">
            <div class="badge">Interactive Demo</div>
            <h2 id="explore-heading">Explore LuckyForge ERP</h2>
            <p>Choose a role to experience the platform instantly.</p>
            <select class="choose" aria-label="Filter demo roles">
                <option value="">All demo roles</option>
                @foreach($profiles as $key => $profile)
                    <option value="{{ $key }}">{{ $profile['name'] }}</option>
                @endforeach
            </select>
            <div class="cards">
                @foreach($profiles as $key => $profile)
                    <article class="panel role">
                        <form action="{{ route('preview.enter') }}" method="post">
                            @csrf
                            <input type="hidden" name="role" value="{{ $key }}">
                            <button class="enter" aria-label="Enter as {{ $profile['name'] }}" data-role="{{ $key }}">
                                <span class="icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $profile['icon'] }}"/></svg></span>
                                <span><b>{{ $profile['name'] }}</b><span class="desc">{{ $profile['description'] }}</span></span>
                                <span class="arrow" aria-hidden="true">→</span>
                            </button>
                        </form>
                        <details>
                            <summary>Credentials</summary>
                            <p>{{ implode(' · ', array_column($profile['modules'], 'label')) }}</p>
                            @foreach(['email' => $profile['email'], 'password' => \App\Services\DemoCatalog::PASSWORD] as $label => $value)
                                <div class="copy"><code>{{ $value }}</code><button type="button" aria-label="Copy {{ $profile['name'] }} {{ $label }}" data-copy="{{ $value }}">Copy</button></div>
                            @endforeach
                        </details>
                    </article>
                @endforeach
            </div>
            <p class="note" aria-live="polite">Read-only workspace · Fictional company data</p>
        </section>
    @endif
</main>
@endsection
