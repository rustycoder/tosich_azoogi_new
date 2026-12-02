@extends('layouts.site')

@section('title')
Set Trade Password | Azoogi
@endsection

@section('description')
Set your password to activate your Azoogi Trade Portal login.
@endsection

@section('chrome', 'none')

@push('styles')
@include('pages.partials.trade-auth-styles')
@endpush

@section('content')
<section class="trade-screen">
    <a class="trade-back" href="{{ route('trade-login') }}">&larr; Trade Login</a>

    <div class="trade-inner is-narrow">
        <a href="/" class="brand" aria-label="Azoogi home">
            <img src="{{ asset('assets/logo_white.png') }}" alt="Azoogi">
        </a>

        <div class="trade-card">
            <div class="kicker">Account Approved</div>
            <h1 class="h2">Set Your Password</h1>

            @if ($application === null)
                <div class="trade-alert is-error">
                    This password setup link is invalid, has expired, or has already been used. You can log in or request a password reset at <a href="{{ route('trade-login') }}" style="color:var(--accent);">Trade Login</a>.
                </div>
            @else
                <p class="lead-copy">Welcome, <strong>{{ $application->name }}</strong>. Set a password below to activate your trade login.</p>

                @error('token')
                    <div class="trade-alert is-error">{{ $message }}</div>
                @enderror

                <form class="trade-form" method="post" action="{{ route('trade.setup.store', ['token' => $token]) }}" novalidate>
                    @csrf
                    <div class="form-group">
                        <label for="setup-email">Trade Login Email</label>
                        <input id="setup-email" type="email" value="{{ $application->email }}" readonly>
                    </div>

                    <div class="form-group">
                        <label for="setup-password">New Password *</label>
                        <input id="setup-password" name="password" type="password" required autocomplete="new-password">
                        @error('password')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="setup-password-confirm">Confirm Password *</label>
                        <input id="setup-password-confirm" name="password_confirmation" type="password" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn primary">Save Password &amp; Activate</button>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
