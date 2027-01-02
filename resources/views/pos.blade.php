@extends('layout',['title'=>'Point of sale'])
@section('actions')<a href="#sale-panel" class="btn secondary mobile-only">Go to basket</a>@endsection
@section('content')
<div class="split pos-layout">
<section>
<div class="section-heading"><div><h2>Find a product</h2><p class="helper">Scan an exact SKU and press Enter, or use + to add an item.</p></div><span class="tag neutral">FEFO picking</span></div>
<div class="search-control"><x-icon name="search"/><input type="search" class="search" aria-label="Search or scan" placeholder="Search name, unit or scan SKU" autofocus autocomplete="off"></div>
<p class="helper" data-result-count role="status"></p>
@forelse($products as $p)
<div class="item catalog-item" data-filter><i><x-icon name="pill"/></i>
<div><b>{{ $p->name }}</b><small>{{ $p->sku }} · {{ $p->unit }}</small><small>{{ number_format($p->stock) }} usable units @if($p->restricted)<span class="tag warn">Prescription</span>@endif</small>
@if($p->restricted && !auth()->user()->manager())<div class="product-policy">Manager verification required</div>@elseif(!$p->stock)<div class="product-policy">No usable stock</div>@endif</div>
<span class="product-price">{{ number_format($p->price) }} AFN</span>
<button type="button" class="add" data-product="{{ json_encode($p) }}" aria-label="Add {{ $p->name }}" @disabled(!$p->stock || ($p->restricted && !auth()->user()->manager()))>+</button>
</div>
@empty<div class="empty-state"><x-icon name="boxes"/><h3>No products available yet</h3><p>Add products and receive stock before starting a sale.</p><a class="btn secondary" href="/inventory">Open inventory</a></div>@endforelse
</section>
<section class="cart" id="sale-panel">
<div class="cart-title"><h2>Current sale</h2><span class="tag neutral" data-cart-count>0 items</span></div><p class="helper">Review the physical lots on the final receipt.</p>
<form action="/sales" id="sale" method="post">@csrf
<input type="hidden" name="token" value="{{ old('token', (string) Str::uuid()) }}"><input type="hidden" name="expected">
<div id="lines" data-old="{{ json_encode(old('items',[])) }}"></div>
<div class="row cart-total"><h2>Total payable</h2><strong id="total">0 AFN</strong></div>
@if(auth()->user()->manager())
<label class="check"><input type="checkbox" id="include-rx" @checked(old('rx'))> Attach verified prescription reference</label>
@endif
<label hidden id="rx">Verified prescription reference<input name="rx" maxlength="80" value="{{ old('rx') }}" placeholder="Reference only, no patient details"></label>
<div class="cash-label"><label for="cash-received">Cash received (AFN)</label><button type="button" class="secondary" id="exact-cash" disabled>Exact amount</button></div>
<input id="cash-received" type="number" inputmode="numeric" required name="paid" min="1" max="1000000000000" step="1" value="{{ old('paid') }}" placeholder="Enter cash tendered" aria-describedby="change">
<p id="change" aria-live="polite"></p>
<button id="checkout" disabled><x-icon name="circle-check"/> Review sale</button><p class="helper">Nothing is posted until you confirm the payment.</p>
<dialog id="review" aria-labelledby="review-title">
<div class="row"><h2 id="review-title">Confirm payment</h2><button type="button" class="quiet" data-close aria-label="Close"><x-icon name="x"/></button></div>
<p class="helper">Check the items and cash received. Complete this sale only once.</p>
<div id="basket-review"></div><p id="payment-summary"></p>
<div class="dialog-actions"><button type="button" class="secondary" data-close>Back to edit</button><button id="confirm-sale">Complete sale</button></div>
</dialog>
</form></section></div>
@endsection
