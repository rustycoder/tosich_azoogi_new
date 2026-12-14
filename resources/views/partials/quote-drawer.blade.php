<div class="quote-overlay" data-quote-close></div>
<aside class="quote-drawer" id="quote-drawer" role="dialog" aria-labelledby="quote-drawer-title" aria-hidden="true">
  <div class="quote-drawer-head">
    <h2 id="quote-drawer-title"{!! cms_style($quoteMeta, 'drawer.title') !!}>
      {{ ($canPlaceTradeOrder ?? false) ? 'Trade Cart' : $quoteMeta->get('drawer.title', 0, 'Quote List') }}
    </h2>
    <button type="button" class="quote-drawer-close" data-quote-close aria-label="{{ $quoteMeta->get('drawer.close', 0, 'Close quote list') }}">&times;</button>
  </div>
  <div class="quote-drawer-body" data-quote-list="drawer"></div>
  <div class="quote-drawer-foot" @if ($canPlaceTradeOrder ?? false) style="display:grid;gap:8px;" @endif>
    @if ($canPlaceTradeOrder ?? false)
      <a href="{{ route('trade.checkout') }}" class="btn primary" data-quote-submit>Proceed to PO Checkout</a>
      <a href="{{ route('trade.checkout', ['mode' => 'sales_email']) }}" class="btn --outline" data-quote-submit>Email sales@azoogi.com</a>
    @else
      <a href="{{ url('/request-a-quote') }}" class="btn primary" data-quote-submit{!! cms_style($quoteMeta, 'drawer.submit') !!}>{{ $quoteMeta->get('drawer.submit', 0, 'Request a Quote') }}</a>
    @endif
  </div>
</aside>
