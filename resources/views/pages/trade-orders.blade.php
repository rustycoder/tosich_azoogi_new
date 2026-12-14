@extends('layouts.site')

@section('title')
My Trade Orders | Azoogi
@endsection

@section('description')
View your submitted Azoogi trade purchase orders.
@endsection

@section('topbarClass', 'solid')
@section('logo', 'logo_white.png')

@section('content')
<section style="padding:150px 0 96px;min-height:75vh;">
    <div class="wrap-sm">
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:16px;margin-bottom:28px;">
            <div>
                <div class="kicker">Trade Portal</div>
                <h1 class="h2" style="margin:6px 0 0;">My Trade Orders</h1>
            </div>
            <a class="btn primary" href="{{ route('trade.checkout') }}">New Order / Checkout</a>
        </div>

        <div style="border:1px solid var(--line);border-radius:8px;overflow:hidden;background:var(--card-bg);">
            <table style="width:100%;border-collapse:collapse;font-size:14px;">
                <thead>
                    <tr style="border-bottom:1px solid var(--line);text-align:left;color:var(--muted);font-size:11px;text-transform:uppercase;letter-spacing:.08em;">
                        <th style="padding:12px 16px;">Order #</th>
                        <th style="padding:12px 16px;">PO Number</th>
                        <th style="padding:12px 16px;">Type</th>
                        <th style="padding:12px 16px;">Status</th>
                        <th style="padding:12px 16px;text-align:right;">Subtotal</th>
                        <th style="padding:12px 16px;text-align:right;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr style="border-bottom:1px solid var(--border-light);">
                            <td style="padding:14px 16px;font-weight:600;">
                                <a href="{{ route('trade.orders.show', $order) }}" style="color:var(--accent);">{{ $order->order_number }}</a>
                            </td>
                            <td style="padding:14px 16px;">{{ $order->po_number ?: ($order->hasPoDocument() ? 'PO Document' : '—') }}</td>
                            <td style="padding:14px 16px;">{{ $order->submission_mode->label() }}</td>
                            <td style="padding:14px 16px;">{{ $order->status->label() }}</td>
                            <td style="padding:14px 16px;text-align:right;font-weight:600;">
                                {{ (float) $order->subtotal > 0 ? '$'.number_format((float) $order->subtotal, 2) : 'Quote' }}
                            </td>
                            <td style="padding:14px 16px;text-align:right;color:var(--muted);">{{ $order->created_at?->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding:32px;text-align:center;color:var(--muted);">No trade orders placed yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orders->hasPages())
            <div style="margin-top:20px;">{{ $orders->links() }}</div>
        @endif
    </div>
</section>
@endsection
