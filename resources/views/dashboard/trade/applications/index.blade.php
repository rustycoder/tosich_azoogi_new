@extends('layouts.dashboard')

@section('title', 'Trade Applications')

@section('content')
<div class="dash-head">
    <div class="dash-head-title">
        <h1>Trade Applications</h1>
        <div class="dash-head-actions">
            <a class="btn" href="{{ route('dashboard.trade.guide') }}">Process Guide</a>
            <a class="btn primary" href="{{ route('dashboard.trade.invites.index') }}">Invite Client</a>
        </div>
    </div>
    <p class="dash-lead">Review and approve trade registrations from invited clients and public requests.</p>
</div>

<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
    @foreach ($statuses as $statusOption)
        <a href="{{ route('dashboard.trade.applications.index', ['status' => $statusOption->value, 'q' => $search]) }}"
           class="btn {{ $activeStatus === $statusOption ? 'primary' : '' }}">
            {{ $statusOption->label() }} ({{ $counts[$statusOption->value] ?? 0 }})
        </a>
    @endforeach
</div>

@include('dashboard.partials.search', [
    'action' => route('dashboard.trade.applications.index'),
    'search' => $search,
    'placeholder' => 'Search by company, contact name, email, or ABN',
])

<div class="dash-airtable-wrap">
    <table class="dash-airtable-table">
        <thead>
            <tr>
                <th scope="col" class="dash-sticky-col" style="min-width: 220px;">Company / Applicant</th>
                <th scope="col" style="min-width: 200px;">Email &amp; Phone</th>
                <th scope="col" style="min-width: 140px;">Trade Type</th>
                <th scope="col" style="min-width: 110px;">Source</th>
                <th scope="col" style="min-width: 110px;">Status</th>
                <th scope="col" style="min-width: 160px;">Submitted</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($applications as $application)
                <tr>
                    <td class="dash-sticky-col">
                        @include('dashboard.partials.title-link', [
                            'href' => route('dashboard.trade.applications.show', $application),
                            'label' => $application->company_name,
                        ])
                        <div style="font-size:12px;color:var(--dash-muted);margin-top:2px;">
                            {{ $application->name }}@if ($application->abn) &middot; ABN {{ $application->abn }}@endif
                        </div>
                    </td>
                    <td>
                        <div style="font-size:13px;color:var(--dash-ink);">{{ $application->email }}</div>
                        <div style="font-size:12px;color:var(--dash-muted);">{{ $application->phone }}</div>
                    </td>
                    <td>
                        <span class="dash-tag" style="font-size:11px;">{{ $application->trade_type->label() }}</span>
                    </td>
                    <td>
                        <span class="dash-tag {{ $application->source === \App\Enums\TradeApplicationSource::Invite ? 'is-primary' : '' }}" style="font-size:11px;">
                            {{ $application->source->label() }}
                        </span>
                    </td>
                    <td>
                        <span class="dash-pill {{ $application->status->badgeClass() }}">{{ $application->status->label() }}</span>
                    </td>
                    <td>
                        <span style="font-size:12px;color:var(--dash-muted);">{{ $application->created_at?->format('d M Y, H:i') }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">
                        <div class="dash-card dash-empty">No {{ strtolower($activeStatus->label()) }} trade applications found.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($applications->hasPages())
    <div style="margin-top:16px;">{{ $applications->links() }}</div>
@endif
@endsection
