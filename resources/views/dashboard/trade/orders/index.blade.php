@extends('layouts.dashboard')

@section('title', 'Trade Orders')

@section('content')
<div class="dash-head">
    <div class="dash-head-title">
        <h1>Trade Orders</h1>
        <div class="dash-head-actions">
            <span class="dash-pill is-active">{{ $orders->total() }} Orders</span>
        </div>
    </div>
    <p class="dash-lead">Purchase orders and sales cart submissions from trade-terms customers.</p>
</div>

<div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
    <a href="{{ route('dashboard.trade.orders.index', ['q' => $search]) }}" class="btn {{ $activeStatus === null ? 'primary' : '' }}">All</a>
    @foreach ($statuses as $statusOption)
        <a href="{{ route('dashboard.trade.orders.index', ['status' => $statusOption->value, 'q' => $search]) }}"
           class="btn {{ $activeStatus === $statusOption ? 'primary' : '' }}">
            {{ $statusOption->label() }}
        </a>
    @endforeach
</div>

@include('dashboard.partials.search', [
    'action' => route('dashboard.trade.orders.index'),
    'search' => $search,
    'placeholder' => 'Search by order #, PO #, company, or email',
])

<div class="dash-airtable-wrap">
    <table class="dash-airtable-table">
        <thead>
            <tr>
                <th scope="col" class="dash-sticky-col" style="min-width: 170px;">Order #</th>
                <th scope="col" style="min-width: 200px;">Company / Contact</th>
                <th scope="col" style="min-width: 150px;">PO Reference</th>
                <th scope="col" style="min-width: 120px;">Type</th>
                <th scope="col" style="min-width: 110px;">Status</th>
                <th scope="col" style="min-width: 120px; text-align: right;">Subtotal</th>
                <th scope="col" style="min-width: 150px;">Submitted</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($orders as $order)
                <tr>
                    <td class="dash-sticky-col">
                        @include('dashboard.partials.title-link', [
                            'href' => route('dashboard.trade.orders.show', $order),
                            'label' => $order->order_number,
                        ])
                        <div style="font-size:11.5px;color:var(--dash-muted);">{{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}</div>
                    </td>
                    <td>
                        <div style="font-size:13px;font-weight:600;color:var(--dash-ink);">{{ $order->company_name }}</div>
                        <div style="font-size:12px;color:var(--dash-muted);">{{ $order->contact_name }} &middot; {{ $order->email }}</div>
                    </td>
                    <td>
                        <span class="dash-code-badge">{{ $order->po_number ?: ($order->hasPoDocument() ? 'PO File' : '—') }}</span>
                    </td>
                    <td>
                        <span class="dash-tag" style="font-size:11px;">{{ $order->submission_mode->label() }}</span>
                    </td>
                    <td>
                        <span class="dash-pill {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
                    </td>
                    <td style="text-align: right; font-weight: 600;">
                        {{ (float) $order->subtotal > 0 ? '$'.number_format((float) $order->subtotal, 2) : 'Quote' }}
                    </td>
                    <td>
                        <span style="font-size:12px;color:var(--dash-muted);">{{ $order->created_at?->format('d M Y, H:i') }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">
                        <div class="dash-card dash-empty">No trade orders found.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($orders->hasPages())
    <div style="margin-top:16px;">{{ $orders->links() }}</div>
@endif
@endsection
