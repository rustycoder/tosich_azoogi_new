@extends('layouts.dashboard')

@section('title', 'Review Trade Application')

@section('content')
<div class="dash-head">
    <div class="dash-head-title">
        <h1>{{ $application->company_name }}</h1>
        <div class="dash-head-actions">
            <span class="dash-pill {{ $application->status->badgeClass() }}">{{ $application->status->label() }}</span>
            <a class="btn" href="{{ route('dashboard.trade.applications.index') }}">&larr; Back to Applications</a>
        </div>
    </div>
    <p class="dash-lead">Submitted {{ $application->created_at?->format('d M Y, H:i') }} via {{ $application->source->label() }}.</p>
</div>

@if (session('status'))
    <div class="dash-card" style="margin-bottom:16px;border-color:rgba(103,208,78,.5);">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="dash-card" style="margin-bottom:16px;border-color:rgba(231,76,60,.5);">{{ session('error') }}</div>
@endif

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;">
    <div class="dash-card" style="padding:24px;">
        <h2 style="margin-top:0;font-size:16px;color:var(--dash-ink);">Applicant Details</h2>
        <dl style="display:grid;grid-template-columns:140px 1fr;gap:10px 16px;font-size:14px;margin:16px 0 0;">
            <dt style="color:var(--dash-muted);">Contact Name</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $application->name }}</dd>

            <dt style="color:var(--dash-muted);">Email</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $application->email }}</dd>

            <dt style="color:var(--dash-muted);">Phone</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $application->phone }}</dd>

            <dt style="color:var(--dash-muted);">Company</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $application->company_name }}</dd>

            <dt style="color:var(--dash-muted);">ABN / ACN</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $application->abn ?: '—' }}</dd>

            <dt style="color:var(--dash-muted);">Trade Type</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $application->trade_type->label() }}</dd>

            <dt style="color:var(--dash-muted);">Billing Address</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $application->billing_address ?: '—' }}</dd>

            <dt style="color:var(--dash-muted);">Applicant Notes</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $application->notes ?: '—' }}</dd>
        </dl>
    </div>

    <div class="dash-card" style="padding:24px;">
        <h2 style="margin-top:0;font-size:16px;color:var(--dash-ink);">Review &amp; Decision</h2>

        @if ($application->isPending())
            <p style="font-size:13px;color:var(--dash-muted);line-height:1.6;">
                Approving creates an active Trade Partner account and emails a password setup link to <strong>{{ $application->email }}</strong>.
            </p>

            <form method="post" action="{{ route('dashboard.trade.applications.approve', $application) }}" style="display:grid;gap:12px;margin-bottom:20px;">
                @csrf
                <div class="dash-field">
                    <label for="approve-notes">Internal Review Notes (Optional)</label>
                    <textarea id="approve-notes" name="review_notes" rows="2" placeholder="e.g. Verified existing customer card in MYOB / Xero"></textarea>
                </div>
                <button type="submit" class="btn primary">Approve &amp; Send Password Setup Email</button>
            </form>

            <hr style="border:0;border-top:1px solid var(--dash-line);margin:16px 0;">

            <form method="post" action="{{ route('dashboard.trade.applications.reject', $application) }}" style="display:grid;gap:12px;">
                @csrf
                <div class="dash-field">
                    <label for="reject-notes">Decline Reason / Notes</label>
                    <textarea id="reject-notes" name="review_notes" rows="2" placeholder="Reason for declining (included if notifying applicant)"></textarea>
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:var(--dash-ink);">
                    <input type="checkbox" name="notify_applicant" value="1">
                    Send decline notification email to applicant
                </label>
                <button type="submit" class="btn">Decline Application</button>
            </form>
        @else
            <dl style="display:grid;grid-template-columns:140px 1fr;gap:10px 16px;font-size:14px;margin:16px 0 0;">
                <dt style="color:var(--dash-muted);">Decision</dt>
                <dd style="margin:0;color:var(--dash-ink);">{{ $application->status->label() }}</dd>

                <dt style="color:var(--dash-muted);">Reviewed By</dt>
                <dd style="margin:0;color:var(--dash-ink);">{{ $application->reviewer?->name ?? '—' }}</dd>

                <dt style="color:var(--dash-muted);">Reviewed At</dt>
                <dd style="margin:0;color:var(--dash-ink);">{{ $application->reviewed_at?->format('d M Y, H:i') ?? '—' }}</dd>

                <dt style="color:var(--dash-muted);">Review Notes</dt>
                <dd style="margin:0;color:var(--dash-ink);">{{ $application->review_notes ?: '—' }}</dd>

                @if ($application->isApproved())
                    <dt style="color:var(--dash-muted);">Password Setup</dt>
                    <dd style="margin:0;color:var(--dash-ink);">
                        @if ($application->password_set_at)
                            Completed on {{ $application->password_set_at->format('d M Y, H:i') }}
                        @else
                            Pending password setup (link expires {{ $application->setup_token_expires_at?->format('d M Y') }})
                        @endif
                    </dd>
                @endif
            </dl>
        @endif
    </div>
</div>
@endsection
