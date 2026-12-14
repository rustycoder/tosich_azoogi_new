@extends('layouts.site')

@section('title')
Reset Trade Password | Azoogi
@endsection

@section('description')
Choose a new password for your Azoogi Trade Portal account.
@endsection

@section('chrome', 'none')

@push('styles')
@include('pages.partials.trade-auth-styles')
@endpush

@section('content')
<section class="trade-screen">
    <a class="trade-back" href="{{ route('trade-login') }}">&larr; Back to Trade Login</a>

    <div class="trade-inner is-narrow">
        <a href="/" class="brand" aria-label="Azoogi home">
            <img src="{{ asset('assets/logo_white.png') }}" alt="Azoogi">
        </a>

        <div class="trade-card">
            <div class="kicker">Trade Portal</div>
            <h1 class="h2">Reset Password</h1>

            @if (! $valid)
                <div class="trade-alert is-error">
                    This password reset link is invalid or has expired. Please <a href="{{ route('trade.password.request') }}" style="color:var(--accent);">request a new reset link</a>.
                </div>
            @else
                <p class="lead-copy">Enter a new password for <strong>{{ $email }}</strong>.</p>

                <form class="trade-form" method="post" action="{{ route('trade.password.update') }}" novalidate>
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="form-group">
                        <label for="reset-email">Email</label>
                        <input id="reset-email" name="email" type="email" value="{{ old('email', $email) }}" readonly>
                        @error('email')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="reset-password">New Password *</label>
                        <input id="reset-password" name="password" type="password" required autocomplete="new-password">
                        @error('password')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="reset-password-confirm">Confirm Password *</label>
                        <input id="reset-password-confirm" name="password_confirmation" type="password" required autocomplete="new-password">
                    </div>

                    <button type="submit" class="btn primary">Reset Password</button>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
