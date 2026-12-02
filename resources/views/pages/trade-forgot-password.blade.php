@extends('layouts.site')

@section('title')
Forgot Trade Password | Azoogi
@endsection

@section('description')
Request a password reset link for your Azoogi Trade Portal account.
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
            <h1 class="h2">Forgot Password</h1>
            <p class="lead-copy">Enter your trade account email address and we will send you a password reset link.</p>

            @if (session('trade_status'))
                <div class="trade-alert">{{ session('trade_status') }}</div>
            @endif

            <form class="trade-form" method="post" action="{{ route('trade.password.email') }}" novalidate>
                @csrf
                <div class="form-group">
                    <label for="forgot-email">Email</label>
                    <input id="forgot-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
                    @error('email')
                        <p class="trade-error">{{ $message }}</p>
                    @enderror
                </div>

                <x-turnstile action="trade_forgot_password" />

                <button type="submit" class="btn primary">Send Reset Link</button>
            </form>
        </div>
    </div>
</section>
@endsection
