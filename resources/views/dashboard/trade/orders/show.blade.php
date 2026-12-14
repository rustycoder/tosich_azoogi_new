@extends('layouts.dashboard')

@section('title', 'Order '.$order->order_number)

@section('content')
<div class="dash-head">
    <div class="dash-head-title">
        <h1>{{ $order->order_number }}</h1>
        <div class="dash-head-actions">
            <span class="dash-pill {{ $order->status->badgeClass() }}">{{ $order->status->label() }}</span>
            <a class="btn" href="{{ route('dashboard.trade.orders.index') }}">&larr; Back to Orders</a>
        </div>
    </div>
    <p class="dash-lead">{{ $order->company_name }} &middot; {{ $order->submission_mode->label() }} &middot; {{ $order->created_at?->format('d M Y, H:i') }}</p>
</div>

@if (session('status'))
    <div class="dash-card" style="margin-bottom:16px;border-color:rgba(103,208,78,.5);">{{ session('status') }}</div>
@endif

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:20px;margin-bottom:20px;">
    <div class="dash-card">
        <h2>Customer &amp; PO Details</h2>
        <dl style="display:grid;grid-template-columns:130px 1fr;gap:10px 16px;font-size:14px;margin:0;">
            <dt style="color:var(--dash-muted);">Company</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $order->company_name }}</dd>

            <dt style="color:var(--dash-muted);">Contact</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $order->contact_name }} ({{ $order->email }} &middot; {{ $order->phone }})</dd>

            <dt style="color:var(--dash-muted);">PO Number</dt>
            <dd style="margin:0;color:var(--dash-ink);font-weight:600;">{{ $order->po_number ?: '—' }}</dd>

            <dt style="color:var(--dash-muted);">PO Document</dt>
            <dd style="margin:0;">
                @if ($order->hasPoDocument())
                    <a href="{{ route('dashboard.trade.orders.po', $order) }}" class="btn" style="padding:4px 10px;font-size:12px;">
                        Download {{ $order->po_document_name ?: 'PO Document' }}
                    </a>
                @else
                    <span style="color:var(--dash-muted);">—</span>
                @endif
            </dd>

            <dt style="color:var(--dash-muted);">Delivery</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $order->delivery_address }}</dd>

            <dt style="color:var(--dash-muted);">Notes</dt>
            <dd style="margin:0;color:var(--dash-ink);">{{ $order->notes ?: '—' }}</dd>
        </dl>
    </div>

    <div class="dash-card">
        <h2>Order Status</h2>
        <form class="dash-form" method="post" action="{{ route('dashboard.trade.orders.update-status', $order) }}">
            @csrf
            @method('PATCH')
            <div class="dash-field">
                <label for="order-status">Status</label>
                <select id="order-status" name="status">
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($order->status === $statusOption)>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="dash-actions">
                <button type="submit" class="btn primary">Update Status</button>
            </div>
        </form>
        @if ($order->reviewer)
            <p style="font-size:12px;color:var(--dash-muted);margin:0;">Last updated by {{ $order->reviewer->name }} on {{ $order->reviewed_at?->format('d M Y, H:i') }}</p>
        @endif
    </div>
</div>

<div class="dash-airtable-wrap">
    <table class="dash-airtable-table">
        <thead>
            <tr>
                <th scope="col" class="dash-sticky-col" style="min-width: 220px;">Product</th>
                <th scope="col" style="min-width: 140px;">SKU</th>
                <th scope="col" style="width: 90px; text-align: center;">Qty</th>
                <th scope="col" style="width: 130px; text-align: right;">Unit Price</th>
                <th scope="col" style="width: 130px; text-align: right;">Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td class="dash-sticky-col" style="font-weight:500;">{{ $item->product_name }}</td>
                    <td><span class="dash-code-badge">{{ $item->sku ?: '—' }}</span></td>
                    <td style="text-align:center;">{{ $item->quantity }}</td>
                    <td style="text-align:right;">{{ $item->unit_price !== null ? '$'.number_format((float) $item->unit_price, 2) : 'Quote' }}</td>
                    <td style="text-align:right;font-weight:600;">{{ $item->line_total !== null ? '$'.number_format((float) $item->line_total, 2) : 'Quote' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
