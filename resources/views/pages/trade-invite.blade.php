@extends('layouts.site')

@section('title')
Become a Trade Partner | Azoogi
@endsection

@section('description')
Complete your Azoogi Trade Partner registration.
@endsection

@section('chrome', 'none')

@push('styles')
@include('pages.partials.trade-auth-styles')
@endpush

@section('content')
<section class="trade-screen">
    <a class="trade-back" href="/">&larr; Back to home</a>

    <div class="trade-inner">
        <a href="/" class="brand" aria-label="Azoogi home">
            <img src="{{ asset('assets/logo_white.png') }}" alt="Azoogi">
        </a>

        <div class="trade-card">
            <div class="kicker">Trade Partner Invitation</div>
            <h1 class="h2">Become a Trade Partner</h1>

            @if ($invitation === null)
                <div class="trade-alert is-error">
                    This invitation link is invalid, has expired, or has already been submitted. Please contact our team or submit a new request on the <a href="{{ route('trade-login', ['tab' => 'apply']) }}" style="color:var(--accent);">Trade Portal page</a>.
                </div>
            @else
                <p class="lead-copy">Complete your business details below. Once submitted, our team will review and approve your trade account.</p>

                @error('token')
                    <div class="trade-alert is-error">{{ $message }}</div>
                @enderror

                <form class="trade-form" method="post" action="{{ route('trade.invite.store', ['token' => $token]) }}" novalidate>
                    @csrf
                    <div class="form-group">
                        <label for="invite-email">Email</label>
                        <input id="invite-email" type="email" value="{{ $invitation->email }}" readonly>
                    </div>

                    <div class="trade-form-row">
                        <div class="form-group">
                            <label for="invite-name">Full Name *</label>
                            <input id="invite-name" name="name" type="text" value="{{ old('name', $invitation->name) }}" required>
                            @error('name')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="invite-phone">Phone *</label>
                            <input id="invite-phone" name="phone" type="tel" value="{{ old('phone') }}" required>
                            @error('phone')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="trade-form-row">
                        <div class="form-group">
                            <label for="invite-company">Company / Business Name *</label>
                            <input id="invite-company" name="company_name" type="text" value="{{ old('company_name', $invitation->company_name) }}" required>
                            @error('company_name')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="form-group">
                            <label for="invite-abn">ABN / ACN</label>
                            <input id="invite-abn" name="abn" type="text" value="{{ old('abn') }}">
                            @error('abn')
                                <p class="trade-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="invite-trade-type">Trade Type *</label>
                        <select id="invite-trade-type" name="trade_type" required>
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
                        <label for="invite-address">Billing Address</label>
                        <input id="invite-address" name="billing_address" type="text" value="{{ old('billing_address') }}">
                        @error('billing_address')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="invite-notes">Notes</label>
                        <textarea id="invite-notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                        @error('notes')
                            <p class="trade-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn primary">Submit Registration</button>
                </form>
            @endif
        </div>
    </div>
</section>
@endsection
