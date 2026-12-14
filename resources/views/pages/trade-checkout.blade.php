@extends('layouts.site')

@section('title')
Trade Checkout &amp; PO Submission | Azoogi
@endsection

@section('description')
Review your trade cart, enter a Purchase Order number or upload a PO document, and finalize your order.
@endsection

@section('topbarClass', 'solid')
@section('logo', 'logo_white.png')

@push('styles')
<style>
.trade-checkout-wrap {
    padding: 150px 0 96px;
    min-height: 75vh;
}

.trade-checkout-grid {
    display: grid;
    grid-template-columns: 1.25fr 1fr;
    gap: 28px;
    margin-top: 28px;
    align-items: start;
}

.trade-box {
    background: var(--card-bg);
    border: 1px solid var(--line);
    border-radius: 8px;
    padding: 26px;
}

.trade-box h2 {
    margin: 0 0 18px;
    font-size: 19px;
}

.trade-cart-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13.5px;
    font-variant-numeric: tabular-nums;
}

.trade-cart-table th {
    text-align: left;
    padding: 8px 8px 10px;
    font-size: 11px;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
    border-bottom: 1px solid var(--line);
}

.trade-cart-table td {
    padding: 12px 8px;
    border-bottom: 1px solid var(--border-light);
    vertical-align: middle;
}

.trade-cart-qty {
    width: 72px;
    padding: 6px 8px;
    border: 1px solid var(--line);
    border-radius: 4px;
    background: var(--bg);
    color: var(--ink);
    font: inherit;
    font-size: 13px;
}

.trade-checkout-form {
    display: grid;
    gap: 16px;
}

.trade-checkout-form .form-group {
    display: grid;
    gap: 6px;
}

.trade-checkout-form label {
    font-size: var(--fs-kicker);
    letter-spacing: .08em;
    text-transform: uppercase;
    color: var(--muted);
}

.trade-checkout-form input[type="text"],
.trade-checkout-form input[type="tel"],
.trade-checkout-form input[type="file"],
.trade-checkout-form textarea {
    width: 100%;
    border: 1px solid var(--line);
    background: var(--bg);
    color: var(--ink);
    padding: 11px 13px;
    border-radius: 4px;
    font: inherit;
    font-size: 14px;
}

.trade-checkout-actions {
    display: grid;
    gap: 10px;
    margin-top: 6px;
}

.trade-checkout-actions .btn {
    justify-content: center;
    width: 100%;
}

.trade-error {
    color: #e74c3c;
    font-size: 12px;
    margin: 0;
}

@media (max-width: 900px) {
    .trade-checkout-grid {
        grid-template-columns: 1fr;
    }
}
</style>
@endpush

@section('content')
<section class="trade-checkout-wrap">
    <div class="wrap">
        <div class="kicker">Trade Terms Checkout</div>
        <h1 class="h2" style="margin-top:6px;">Trade Cart &amp; PO Checkout</h1>
        <p style="color:var(--muted);max-width:620px;">
            Review your items below, enter a Purchase Order number or upload your PO document, and finalize your order — or email the cart directly to <a href="mailto:sales@azoogi.com" style="color:var(--accent);">sales@azoogi.com</a>.
        </p>

        @if ($errors->any())
            <div style="margin-top:16px;padding:14px 16px;border-radius:6px;border:1px solid rgba(231,76,60,.45);background:rgba(231,76,60,.08);font-size:13.5px;">
                {{ $errors->first() }}
            </div>
        @endif

        <form id="trade-checkout-form" class="trade-checkout-grid" method="post" action="{{ route('trade.checkout.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="submission_mode" id="submission-mode-input" value="{{ old('submission_mode', $defaultMode) }}">

            <div class="trade-box">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;">
                    <h2 style="margin:0;">Order Items</h2>
                    <a href="{{ url('/products') }}" style="font-size:12px;color:var(--accent);">+ Add more products</a>
                </div>

                <div id="trade-cart-empty" hidden style="padding:28px 0;text-align:center;color:var(--muted);">
                    Your trade cart is empty. <a href="{{ url('/products') }}" style="color:var(--accent);">Browse products</a> to add items.
                </div>

                <div id="trade-cart-table-wrap">
                    <table class="trade-cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Qty</th>
                                <th style="text-align:right;">Unit (AUD)</th>
                                <th style="text-align:right;">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="trade-cart-tbody"></tbody>
                    </table>

                    <div style="display:flex;justify-content:space-between;align-items:center;padding-top:16px;font-size:15px;">
                        <span style="color:var(--muted);">Estimated Subtotal (Ex-GST)</span>
                        <strong id="trade-cart-subtotal">$0.00</strong>
                    </div>
                </div>
            </div>

            <div class="trade-box">
                <h2>Account &amp; PO Details</h2>
                <div class="trade-checkout-form">
                    <div style="padding:12px 14px;border:1px solid var(--border-light);border-radius:6px;font-size:13px;color:var(--muted);">
                        <div>Account: <strong style="color:var(--ink);">{{ $profile?->company_name ?? $user->name }}</strong></div>
                        @if ($profile?->payment_terms)
                            <div>Terms: <strong style="color:var(--ink);">{{ $profile->payment_terms }}</strong></div>
                        @endif
                    </div>

                    <div class="form-group">
                        <label for="checkout-contact">Contact Name *</label>
                        <input id="checkout-contact" name="contact_name" type="text" value="{{ old('contact_name', $user->name) }}" required>
                        @error('contact_name')<p class="trade-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="checkout-phone">Phone *</label>
                        <input id="checkout-phone" name="phone" type="tel" value="{{ old('phone', $profile?->phone) }}" required>
                        @error('phone')<p class="trade-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="checkout-delivery">Delivery Address *</label>
                        <textarea id="checkout-delivery" name="delivery_address" rows="2" required>{{ old('delivery_address', $profile?->billing_address) }}</textarea>
                        @error('delivery_address')<p class="trade-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="checkout-po-number">PO Number (Required unless uploading PO document)</label>
                        <input id="checkout-po-number" name="po_number" type="text" value="{{ old('po_number') }}" placeholder="e.g. PO-2026-1042">
                        @error('po_number')<p class="trade-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="checkout-po-doc">Upload PO Document (PDF, Image, Word — Max 10 MB)</label>
                        <input id="checkout-po-doc" name="po_document" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        @error('po_document')<p class="trade-error">{{ $message }}</p>@enderror
                    </div>

                    <div class="form-group">
                        <label for="checkout-notes">Order Notes</label>
                        <textarea id="checkout-notes" name="notes" rows="2" placeholder="Delivery instructions, project reference, or special requests">{{ old('notes') }}</textarea>
                    </div>

                    <div class="trade-checkout-actions">
                        <button type="submit" class="btn primary" data-submit-mode="po_order">Finalize PO Order</button>
                        <button type="submit" class="btn --outline" data-submit-mode="sales_email">Email Cart to sales@azoogi.com Instead</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var STORAGE_KEY = 'azoogi_quote_items';
    var tbody = document.getElementById('trade-cart-tbody');
    var tableWrap = document.getElementById('trade-cart-table-wrap');
    var emptyBox = document.getElementById('trade-cart-empty');
    var subtotalEl = document.getElementById('trade-cart-subtotal');
    var form = document.getElementById('trade-checkout-form');
    var modeInput = document.getElementById('submission-mode-input');

    document.querySelectorAll('[data-submit-mode]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (modeInput) {
                modeInput.value = btn.getAttribute('data-submit-mode');
            }
        });
    });

    function readCart() {
        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            var parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function writeCart(items) {
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
            window.dispatchEvent(new CustomEvent('quote:changed'));
        } catch (e) {}
    }

    function resolveUnitPrice(product, qty) {
        var tiers = product && Array.isArray(product.default_tiers) ? product.default_tiers : [];
        if (tiers.length === 0) return null;
        var price = parseFloat(tiers[0].unit_price) || 0;
        tiers.forEach(function (t) {
            if (qty >= (parseInt(t.min_qty, 10) || 1)) {
                price = parseFloat(t.unit_price) || price;
            }
        });
        return price;
    }

    function render(detailsMap) {
        var cart = readCart();
        if (cart.length === 0) {
            if (tableWrap) tableWrap.hidden = true;
            if (emptyBox) emptyBox.hidden = false;
            return;
        }
        if (tableWrap) tableWrap.hidden = false;
        if (emptyBox) emptyBox.hidden = true;

        var subtotal = 0;
        var hasPrice = false;
        tbody.innerHTML = '';

        cart.forEach(function (entry, idx) {
            var key = String(entry.id || '').trim();
            var qty = Math.max(1, parseInt(entry.qty, 10) || 1);
            var info = detailsMap[key.toLowerCase()] || {};
            var name = info.name || key;
            var sku = info.sku || key;
            var unit = resolveUnitPrice(info, qty);
            var line = unit !== null ? unit * qty : null;
            if (line !== null) {
                subtotal += line;
                hasPrice = true;
            }

            var tr = document.createElement('tr');
            tr.innerHTML = ''
                + '<td>'
                +   '<div style="font-weight:600;color:var(--ink);">' + escapeHtml(name) + '</div>'
                +   '<div style="font-size:12px;color:var(--muted);">SKU: ' + escapeHtml(sku) + '</div>'
                +   '<input type="hidden" name="items[' + idx + '][product_id]" value="' + escapeAttr(info.db_id || info.id || key) + '">'
                +   '<input type="hidden" name="items[' + idx + '][product_name]" value="' + escapeAttr(name) + '">'
                +   '<input type="hidden" name="items[' + idx + '][sku]" value="' + escapeAttr(sku) + '">'
                + '</td>'
                + '<td><input class="trade-cart-qty" type="number" min="1" name="items[' + idx + '][quantity]" value="' + qty + '" data-cart-idx="' + idx + '"></td>'
                + '<td style="text-align:right;">' + (unit !== null ? '$' + unit.toFixed(2) : 'Quote') + '</td>'
                + '<td style="text-align:right;font-weight:600;">' + (line !== null ? '$' + line.toFixed(2) : 'Quote') + '</td>'
                + '<td style="text-align:right;"><button type="button" data-remove-idx="' + idx + '" style="background:none;border:0;color:var(--muted);cursor:pointer;font-size:16px;" aria-label="Remove">&times;</button></td>';
            tbody.appendChild(tr);
        });

        subtotalEl.textContent = hasPrice ? '$' + subtotal.toFixed(2) : 'To be quoted';

        tbody.querySelectorAll('[data-cart-idx]').forEach(function (input) {
            input.addEventListener('change', function () {
                var i = parseInt(input.getAttribute('data-cart-idx'), 10);
                var items = readCart();
                if (items[i]) {
                    items[i].qty = Math.max(1, parseInt(input.value, 10) || 1);
                    writeCart(items);
                    render(detailsMap);
                }
            });
        });

        tbody.querySelectorAll('[data-remove-idx]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var i = parseInt(btn.getAttribute('data-remove-idx'), 10);
                var items = readCart();
                items.splice(i, 1);
                writeCart(items);
                render(detailsMap);
            });
        });
    }

    function escapeHtml(s) {
        return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function escapeAttr(s) {
        return escapeHtml(s).replace(/'/g, '&#39;');
    }

    var cart = readCart();
    var ids = cart.map(function (c) { return c.id; }).filter(Boolean);
    var url = window.AZOOGI_QUOTE && window.AZOOGI_QUOTE.productsUrl;

    if (ids.length > 0 && url) {
        fetch(url + '?ids=' + encodeURIComponent(ids.join(',')), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var map = {};
                (data.products || []).forEach(function (p) {
                    if (p.id) map[String(p.id).toLowerCase()] = p;
                    if (p.sku) map[String(p.sku).toLowerCase()] = p;
                });
                render(map);
            })
            .catch(function () { render({}); });
    } else {
        render({});
    }
})();
</script>
@endpush
