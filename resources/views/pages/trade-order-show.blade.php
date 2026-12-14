@extends('layouts.site')

@section('title')
Order {{ $order->order_number }} | Azoogi
@endsection

@section('description')
Trade order details and Purchase Order summary.
@endsection

@section('topbarClass', 'solid')
@section('logo', 'logo_white.png')

@section('content')
<section style="padding:150px 0 96px;min-height:75vh;">
    <div class="wrap-sm">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:24px;">
            <div>
                <div class="kicker">{{ $order->submission_mode->label() }} &middot; {{ $order->status->label() }}</div>
                <h1 class="h2" style="margin:6px 0 0;">Order {{ $order->order_number }}</h1>
            </div>
            <a class="btn" href="{{ route('trade.orders.index') }}">&larr; All Orders</a>
        </div>

        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;margin-bottom:24px;">
            <div style="border:1px solid var(--line);border-radius:8px;padding:22px;background:var(--card-bg);">
                <h2 style="margin:0 0 14px;font-size:17px;">PO &amp; Delivery</h2>
                <dl style="display:grid;grid-template-columns:130px 1fr;gap:10px 14px;margin:0;font-size:14px;">
                    <dt style="color:var(--muted);">Company</dt>
                    <dd style="margin:0;">{{ $order->company_name }}</dd>

                    <dt style="color:var(--muted);">PO Number</dt>
                    <dd style="margin:0;font-weight:600;">{{ $order->po_number ?: '—' }}</dd>

                    <dt style="color:var(--muted);">PO Document</dt>
                    <dd style="margin:0;">
                        @if ($order->hasPoDocument())
                            <a href="{{ route('trade.orders.po', $order) }}" style="color:var(--accent);">{{ $order->po_document_name ?: 'Download PO' }}</a>
                        @else
                            —
                        @endif
                    </dd>

                    <dt style="color:var(--muted);">Delivery</dt>
                    <dd style="margin:0;">{{ $order->delivery_address }}</dd>

                    <dt style="color:var(--muted);">Notes</dt>
                    <dd style="margin:0;">{{ $order->notes ?: '—' }}</dd>
                </dl>
            </div>
        </div>

        <div style="border:1px solid var(--line);border-radius:8px;overflow:hidden;background:var(--card-bg);">
            <table style="width:100%;border-collapse:collapse;font-size:14px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--line);text-align:left;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.08em;">
                        <th style="padding:12px 16px;">Product</th>
                        <th style="padding:12px 16px;">SKU</th>
                        <th style="padding:12px 16px;text-align:center;">Qty</th>
                        <th style="padding:12px 16px;text-align:right;">Unit Price</th>
                        <th style="padding:12px 16px;text-align:right;">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr style="border-bottom:1px solid var(--border-light);">
                            <td style="padding:12px 16px;font-weight:500;">{{ $item->product_name }}</td>
                            <td style="padding:12px 16px;color:var(--muted);">{{ $item->sku ?: '—' }}</td>
                            <td style="padding:12px 16px;text-align:center;">{{ $item->quantity }}</td>
                            <td style="padding:12px 16px;text-align:right;">{{ $item->unit_price !== null ? '$'.number_format((float) $item->unit_price, 2) : 'Quote' }}</td>
                            <td style="padding:12px 16px;text-align:right;font-weight:600;">{{ $item->line_total !== null ? '$'.number_format((float) $item->line_total, 2) : 'Quote' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" style="padding:14px 16px;text-align:right;color:var(--muted);">Estimated Subtotal (Ex-GST)</td>
                        <td style="padding:14px 16px;text-align:right;font-weight:700;font-size:16px;">
                            {{ (float) $order->subtotal > 0 ? '$'.number_format((float) $order->subtotal, 2).' AUD' : 'To be quoted' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
@endsection
