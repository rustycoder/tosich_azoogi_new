@extends('layouts.site')

@section('title')
Trade Portal — Login & Registration | Azoogi
@endsection

@section('description')
Sign in to the Azoogi Trade Portal or request a trade partner account.
@endsection

@section('chrome', 'none')

@push('styles')
@include('pages.partials.trade-auth-styles')
@endpush

@section('content')
@php
    $showApplyTab = $activeTab === 'apply'
        || $errors->hasAny(['name', 'phone', 'company_name', 'abn', 'trade_type', 'billing_address', 'notes', 'cf-turnstile-response']);
@endphp
<section class="trade-screen">
    <a class="trade-back" href="/">&larr; Back to home</a>

    <div class="trade-inner">
        <a href="/" class="brand" aria-label="Azoogi home">
            <img src="{{ asset('assets/logo_white.png') }}" alt="Azoogi">
        </a>

        <div class="trade-card">
            <div class="trade-tabs" role="tablist">
                <button type="button" class="trade-tab-btn {{ ! $showApplyTab ? 'is-active' : '' }}" data-trade-tab="signin" role="tab" aria-selected="{{ ! $showApplyTab ? 'true' : 'false' }}">
                    Trade Sign In
                </button>
                <button type="button" class="trade-tab-btn {{ $showApplyTab ? 'is-active' : '' }}" data-trade-tab="apply" role="tab" aria-selected="{{ $showApplyTab ? 'true' : 'false' }}">
                    Request Trade Account
                </button>
            </div>

            @if (session('trade_status'))
                <div class="trade-alert">{{ session('trade_status') }}</div>
            @endif

            <div data-trade-panel="signin" @if ($showApplyTab) hidden @endif>
                <div class="kicker">Trade Portal</div>
                <h1 class="h2">Sign in</h1>
                <p class="lead-copy">Access your approved Azoogi trade account.</p>

                <form class="trade-form" method="post" action="{{ route('login.store') }}" novalidate>
                    @csrf
                    <div class="form-group">
                        <label for="signin-email">Email</label>
                        <input id="signin-email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username">
                        @if (! $showApplyTab)
                            @error('email')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="form-group">
                        <label for="signin-password">Password</label>
                        <input id="signin-password" name="password" type="password" required autocomplete="current-password">
                        @error('password')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="trade-form-foot">
                        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;font-size:13px;color:var(--muted);">
                            <input type="checkbox" name="remember" style="accent-color:var(--accent);">
                            Remember me
                        </label>
                        <a href="{{ route('trade.password.request') }}">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn primary">Sign in</button>
                </form>
            </div>

            <div data-trade-panel="apply" @if (! $showApplyTab) hidden @endif>
                <div class="kicker">New Trade Partner</div>
                <h2 class="h2">Request Trade Access</h2>
                <p class="lead-copy">Submit your business details below. Once approved by our team, you will receive an email to set your password.</p>

                <form class="trade-form" method="post" action="{{ route('trade.apply.store') }}" novalidate>
                    @csrf
                    <div class="trade-form-row">
                        <div class="form-group">
                            <label for="apply-name">Full Name *</label>
                            <input id="apply-name" name="name" type="text" value="{{ old('name') }}" required>
                            @error('name')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="apply-phone">Phone *</label>
                            <input id="apply-phone" name="phone" type="tel" value="{{ old('phone') }}" required>
                            @error('phone')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="apply-email">Work Email *</label>
                        <input id="apply-email" name="email" type="email" value="{{ old('email') }}" required>
                        @if ($showApplyTab)
                            @error('email')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="trade-form-row">
                        <div class="form-group">
                            <label for="apply-company">Company / Business Name *</label>
                            <input id="apply-company" name="company_name" type="text" value="{{ old('company_name') }}" required>
                            @error('company_name')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="apply-abn">ABN / ACN</label>
                            <input id="apply-abn" name="abn" type="text" value="{{ old('abn') }}">
                            @error('abn')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="apply-trade-type">Trade Type *</label>
                        <select id="apply-trade-type" name="trade_type" required>
                            <option value="">Select trade type</option>
                            @foreach ($tradeTypes as $type)
                                <option value="{{ $type->value }}" @selected(old('trade_type') === $type->value)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                        @error('trade_type')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="apply-address">Billing Address</label>
                        <input id="apply-address" name="billing_address" type="text" value="{{ old('billing_address') }}">
                        @error('billing_address')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="apply-notes">Notes / Existing Account Reference</label>
                        <textarea id="apply-notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-turnstile action="trade_apply" />

                    <button type="submit" class="btn primary">Submit Trade Application</button>
                </form>
            </div>
        </div>

        <div class="trade-meta">
            Need help? <a href="tel:1300641261">1300 641 261</a>
            &nbsp;&middot;&nbsp;
            <a href="mailto:{{ config('mail.sales_address') }}">{{ config('mail.sales_address') }}</a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-trade-tab]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var target = btn.getAttribute('data-trade-tab');
        document.querySelectorAll('[data-trade-tab]').forEach(function (item) {
            var active = item.getAttribute('data-trade-tab') === target;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('[data-trade-panel]').forEach(function (panel) {
            panel.hidden = panel.getAttribute('data-trade-panel') !== target;
        });
    });
});
</script>
@endpush
