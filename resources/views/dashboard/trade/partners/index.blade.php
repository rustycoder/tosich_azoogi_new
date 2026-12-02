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
                    <td colspan="5">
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
