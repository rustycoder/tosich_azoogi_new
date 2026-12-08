@extends('layouts.dashboard')

@section('title', 'Trade Partners')

@section('content')
<div class="dash-head">
    <div class="dash-head-title">
        <h1>Trade Partners</h1>
        <div class="dash-head-actions">
            <span class="dash-pill is-active">{{ $partners->total() }} Trade Partners</span>
            <a class="btn primary" href="{{ route('dashboard.trade.applications.index') }}">Review Applications</a>
        </div>
    </div>
    <p class="dash-lead">Approved trade partner accounts with access to the Azoogi Trade Portal.</p>
</div>

@include('dashboard.partials.search', [
    'action' => route('dashboard.trade.partners.index'),
    'search' => $search,
    'placeholder' => 'Search by company, contact name, email, or ABN',
])

<div class="dash-airtable-wrap">
    <table class="dash-airtable-table">
        <thead>
            <tr>
                <th scope="col" class="dash-sticky-col" style="min-width: 220px;">Company / Contact</th>
                <th scope="col" style="min-width: 200px;">Email &amp; Phone</th>
                <th scope="col" style="min-width: 140px;">Trade Type</th>
                <th scope="col" style="min-width: 260px;">Trade Terms (PO Checkout)</th>
                <th scope="col" style="width: 110px; text-align: center;">Status</th>
                <th scope="col" style="min-width: 170px;">Approved</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($partners as $partner)
                @php($profile = $partner->tradeProfile)
                <tr>
                    <td class="dash-sticky-col">
                        <div style="font-weight:600;color:var(--dash-ink);font-size:13px;">{{ $profile?->company_name ?? $partner->name }}</div>
                        <div style="font-size:12px;color:var(--dash-muted);">{{ $partner->name }}@if ($profile?->abn) &middot; ABN {{ $profile->abn }}@endif</div>
                    </td>
                    <td>
                        <div style="font-size:13px;color:var(--dash-ink);">{{ $partner->email }}</div>
                        <div style="font-size:12px;color:var(--dash-muted);">{{ $profile?->phone ?: '—' }}</div>
                    </td>
                    <td>
                        <span class="dash-tag" style="font-size:11px;">{{ $profile?->trade_type?->label() ?? 'Trade' }}</span>
                    </td>
                    <td>
                        <form method="post" action="{{ route('dashboard.trade.partners.update-terms', $partner) }}" style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            @csrf
                            @method('PUT')
                            <label style="display:inline-flex;align-items:center;gap:5px;font-size:12px;color:var(--dash-ink);cursor:pointer;">
                                <input type="checkbox" name="has_trade_terms" value="1" @checked($profile?->has_trade_terms)>
                                Enabled
                            </label>
                            <input type="text" name="payment_terms" value="{{ $profile?->payment_terms }}" placeholder="e.g. Net 30" style="width:95px;padding:4px 8px;border:1px solid var(--dash-line);border-radius:4px;background:var(--dash-fill);color:var(--dash-ink);font-size:12px;">
                            <button type="submit" class="btn" style="padding:4px 8px;font-size:11px;">Save</button>
                        </form>
                    </td>
                    <td style="text-align: center;">
                        @include('dashboard.partials.toggle', [
                            'url' => route('dashboard.trade.partners.toggle-status', $partner),
                            'on' => $partner->isActive(),
                            'label' => $partner->status->label(),
                            'onClass' => 'is-active',
                            'offClass' => 'is-inactive',
                        ])
                    </td>
                    <td>
                        <div style="font-size:12px;color:var(--dash-ink);">{{ $profile?->approved_at?->format('d M Y') ?? '—' }}</div>
                        @if ($profile?->approver)
                            <div style="font-size:11px;color:var(--dash-muted);">by {{ $profile->approver->name }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <div class="dash-card dash-empty">No approved trade partners yet.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($partners->hasPages())
    <div style="margin-top:16px;">{{ $partners->links() }}</div>
@endif
@endsection
