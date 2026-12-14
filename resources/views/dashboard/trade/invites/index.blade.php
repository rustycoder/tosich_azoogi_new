@extends('layouts.dashboard')

@section('title', 'Trade Invitations')

@section('content')
<div class="dash-head">
    <div class="dash-head-title">
        <h1>Trade Invitations</h1>
        <div class="dash-head-actions">
            <a class="btn" href="{{ route('dashboard.trade.applications.index') }}">View Applications</a>
            <a class="btn" href="{{ route('dashboard.trade.guide') }}">Process Guide</a>
        </div>
    </div>
    <p class="dash-lead">Invite existing customers to click "Become a Trade Partner" and submit their trade registration.</p>
</div>

@if (session('status'))
    <div class="dash-card" style="margin-bottom:16px;border-color:rgba(103,208,78,.5);">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="dash-card" style="margin-bottom:16px;border-color:rgba(231,76,60,.5);">{{ session('error') }}</div>
@endif

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;margin-bottom:24px;align-items:start;">
    <div class="dash-card">
        <h2>Send Single Invitation</h2>
        <form class="dash-form" method="post" action="{{ route('dashboard.trade.invites.store') }}">
            @csrf
            <div class="dash-field">
                <label for="invite-email">Client Email *</label>
                <input id="invite-email" name="email" type="email" value="{{ old('email') }}" placeholder="client@company.com.au" required>
                @error('email')
                    <p class="login-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="dash-field">
                <label for="invite-name">Contact Name</label>
                <input id="invite-name" name="name" type="text" value="{{ old('name') }}" placeholder="e.g. Sam Sparks">
            </div>
            <div class="dash-field">
                <label for="invite-company">Company Name</label>
                <input id="invite-company" name="company_name" type="text" value="{{ old('company_name') }}" placeholder="e.g. Sparks Electrical Pty Ltd">
            </div>
            <div class="dash-actions">
                <button type="submit" class="btn primary">Send Invitation Email</button>
            </div>
        </form>
    </div>

    <div class="dash-card">
        <div>
            <h2>Bulk Invite (CSV)</h2>
            <p class="dash-lead" style="margin-top:8px;">
                Upload a CSV with columns: <code>email,name,company_name</code>. Existing trade users and pending applications are skipped automatically.
            </p>
        </div>
        <form class="dash-form" method="post" action="{{ route('dashboard.trade.invites.bulk') }}" enctype="multipart/form-data">
            @csrf
            <div class="dash-field">
                <label for="csv_file">CSV File *</label>
                <input id="csv_file" name="csv_file" type="file" accept=".csv,.txt" required>
                @error('csv_file')
                    <p class="login-error">{{ $message }}</p>
                @enderror
            </div>
            <div class="dash-actions">
                <button type="submit" class="btn">Upload &amp; Send Invites</button>
            </div>
        </form>
    </div>
</div>

@include('dashboard.partials.search', [
    'action' => route('dashboard.trade.invites.index'),
    'search' => $search,
    'placeholder' => 'Search invitations by email, name, or company',
])

<div class="dash-airtable-wrap">
    <table class="dash-airtable-table">
        <thead>
            <tr>
                <th scope="col" class="dash-sticky-col" style="min-width: 220px;">Email</th>
                <th scope="col" style="min-width: 200px;">Contact / Company</th>
                <th scope="col" style="min-width: 110px;">Status</th>
                <th scope="col" style="min-width: 150px;">Expires</th>
                <th scope="col" style="min-width: 180px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invitations as $invitation)
                <tr>
                    <td class="dash-sticky-col">
                        <span style="color:var(--dash-ink);font-size:13px;font-weight:500;">{{ $invitation->email }}</span>
                    </td>
                    <td>
                        <div style="font-size:13px;color:var(--dash-ink);">{{ $invitation->company_name ?: '—' }}</div>
                        <div style="font-size:12px;color:var(--dash-muted);">{{ $invitation->name ?: '—' }}</div>
                    </td>
                    <td>
                        <span class="dash-tag" style="font-size:11px;">{{ $invitation->statusLabel() }}</span>
                    </td>
                    <td>
                        <span style="font-size:12px;color:var(--dash-muted);">{{ $invitation->expires_at->format('d M Y') }}</span>
                    </td>
                    <td>
                        @if ($invitation->isSubmitted() && $invitation->application)
                            <a class="btn" href="{{ route('dashboard.trade.applications.show', $invitation->application) }}">View Application</a>
                        @elseif (! $invitation->isSubmitted())
                            <div style="display:flex;gap:8px;">
                                <form method="post" action="{{ route('dashboard.trade.invites.resend', $invitation) }}">
                                    @csrf
                                    <button type="submit" class="btn">Resend</button>
                                </form>
                                @if (! $invitation->isRevoked())
                                    <form method="post" action="{{ route('dashboard.trade.invites.revoke', $invitation) }}">
                                        @csrf
                                        <button type="submit" class="btn">Revoke</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">
                        <div class="dash-card dash-empty">No trade invitations sent yet.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($invitations->hasPages())
    <div style="margin-top:16px;">{{ $invitations->links() }}</div>
@endif
@endsection
