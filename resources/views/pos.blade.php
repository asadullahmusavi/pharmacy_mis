@extends('layout',['title'=>'Point of sale'])
@section('content')
<div class="split">
<section><div class="row"><h2>Catalog</h2><input type="search" class="search" aria-label="Search or scan" placeholder="Search or scan SKU" autofocus></div>
@forelse($products as $p)
<div class="item" data-filter><i><x-icon name="pill"/></i><div><b>{{ $p->name }} {{ $p->restricted?'· Rx':'' }}</b><small>{{ $p->sku }} · {{ $p->unit }} · {{ $p->stock }} left</small></div>
<span>{{ $p->price }} AFN</span>
<button class="add" data-product="{{ json_encode($p) }}" aria-label="Add {{ $p->name }}" @disabled(!$p->stock || ($p->restricted && !auth()->user()->manager()))>+</button></div>
@empty<p>No products yet.</p>@endforelse</section>
<section class="cart"><h2>Current sale</h2>
<form action="/sales" id="sale" method="post">@csrf
<input type="hidden" name="token" value="{{ Str::uuid() }}">
<input type="hidden" name="expected">
<div id="lines" data-old="{{ json_encode(old('items',[])) }}"></div>
<div class="row"><h2>Total</h2><strong id="total">0 AFN</strong></div>
@if(auth()->user()->manager())
<label class="check"><input type="checkbox" id="include-rx" @checked(old('rx'))> Attach prescription</label>
@endif
<label hidden id="rx">Verified prescription reference<input name="rx" maxlength="80" value="{{ old('rx') }}" placeholder="Reference only, no patient details"></label>
<label>Cash received (AFN)<input type="number" required name="paid" min="1" max="1000000000000" value="{{ old('paid') }}"></label>
<p id="change" aria-live="polite"></p>
<button id="checkout" disabled><x-icon name="circle-check"/> Review sale</button>
<dialog id="review" aria-labelledby="review-title">
<div class="row"><h2 id="review-title">Confirm payment</h2><button type="button" class="quiet" data-close aria-label="Close"><x-icon name="x"/></button></div>
<div id="basket-review"></div>
<p id="payment-summary"></p>
<button id="confirm-sale">Complete sale</button>
</dialog>
</form></section></div>
@endsection
