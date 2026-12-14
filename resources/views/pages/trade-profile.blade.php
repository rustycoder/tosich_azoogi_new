@extends('layouts.site')

@section('title')
Trade Profile | Azoogi
@endsection

@section('description')
View and manage your Azoogi Trade Partner profile.
@endsection

@section('topbarClass', 'solid')
@section('logo', 'logo_white.png')

@push('styles')
<style>
.trade-profile-wrap {
    padding: 150px 0 96px;
    min-height: 75vh;
}

.trade-profile-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
    gap: 24px;
    margin-top: 28px;
}

.trade-profile-card {
    background: var(--card-bg);
    border: 1px solid var(--line);
    border-radius: 8px;
    padding: 28px;
}

.trade-profile-card h2 {
    margin: 0 0 18px;
    font-size: 20px;
}

.trade-profile-dl {
    display: grid;
    grid-template-columns: 140px 1fr;
    gap: 12px 16px;
    margin: 0;
    font-size: 14px;
}

.trade-profile-dl dt {
    color: var(--muted);
}

.trade-profile-dl dd {
    margin: 0;
    color: var(--ink);
    font-weight: 500;
}

.trade-profile-form {
    display: grid;
    gap: 16px;
}

.trade-profile-form .form-group {
    display: grid;
    gap: 6px;
}

.trade-profile-form label {
    font-size: var(--fs-kicker);
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
}

.trade-profile-form input,
.trade-profile-form textarea {
    width: 100%;
    border: 1px solid var(--line);
    background: var(--bg);
    color: var(--ink);
    padding: 12px 14px;
    border-radius: 4px;
    font: inherit;
    font-size: 14px;
}

.trade-profile-form input:focus,
.trade-profile-form textarea:focus {
    outline: none;
    border-color: var(--accent);
}
</style>
@endpush

@section('content')
<section class="trade-profile-wrap">
    <div class="wrap-sm">
        <div class="kicker">Trade Portal</div>
        <h1 class="h2" style="margin-top:6px;">Welcome, {{ $user->name }}</h1>
        <p style="color:var(--muted);max-width:560px;">Manage your trade contact details and review your approved business account information.</p>

        <div class="trade-profile-grid">
            <div class="trade-profile-card">
                <h2>Business Details</h2>
                <dl class="trade-profile-dl">
                    <dt>Company</dt>
                    <dd>{{ $profile?->company_name ?? '—' }}</dd>

                    <dt>ABN / ACN</dt>
                    <dd>{{ $profile?->abn ?: '—' }}</dd>

                    <dt>Trade Type</dt>
                    <dd>{{ $profile?->trade_type?->label() ?? 'Trade Partner' }}</dd>

                    <dt>Login Email</dt>
                    <dd>{{ $user->email }}</dd>

                    <dt>Account Status</dt>
                    <dd style="color:var(--accent);">{{ $user->status->label() }}</dd>
                </dl>
            </div>

            <div class="trade-profile-card">
                <h2>Contact Details</h2>
                <form class="trade-profile-form" method="post" action="{{ route('trade.profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="form-group">
                        <label for="profile-name">Contact Name *</label>
                        <input id="profile-name" name="name" type="text" value="{{ old('name', $user->name) }}" required>
                        @error('name')
                            <span style="color:#e74c3c;font-size:12px;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="profile-phone">Phone *</label>
                        <input id="profile-phone" name="phone" type="tel" value="{{ old('phone', $profile?->phone) }}" required>
                        @error('phone')
                            <span style="color:#e74c3c;font-size:12px;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-group">
                        <label for="profile-address">Billing Address</label>
                        <textarea id="profile-address" name="billing_address" rows="2">{{ old('billing_address', $profile?->billing_address) }}</textarea>
                        @error('billing_address')
                            <span style="color:#e74c3c;font-size:12px;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div>
                        <button type="submit" class="btn primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
