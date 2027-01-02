@extends('layout',['title'=>'Point of sale'])
@section('actions')<a href="#sale-panel" class="btn secondary mobile-only">Go to basket</a>@endsection
@section('content')
<div class="split pos-layout">
<section class="pos-products" aria-labelledby="pos-products-title">
    <div class="pos-search-head">
        <div class="section-heading"><div><h2 id="pos-products-title"><span class="workstep" aria-hidden="true">1</span>Find a product</h2><p class="helper">Search a drug or scan an exact barcode. Check strength and sale unit.</p></div><span class="tag neutral">FEFO picking</span></div>
        <div class="search-control"><x-icon name="search"/><input type="search" class="search" aria-label="Search or scan" placeholder="Drug name, generic name, SKU or barcode" autofocus autocomplete="off"></div>
        <div class="ops-scan-tools"><button type="button" class="secondary" id="focus-scanner"><x-icon name="search"/>Focus scanner <kbd>F2</kbd></button><button type="button" class="secondary" data-open="scan-camera">Camera / image scan</button></div>
        <details class="scanner-guide"><summary>Scanner setup & sale units</summary><p>USB/Bluetooth keyboard scanners: focus the search field and use an Enter suffix. One scan adds one configured sale unit. A barcode check digit does not verify medicine authenticity.</p></details>
        <p class="helper" data-result-count role="status"></p>
    </div>
    <div class="pos-catalog-list" role="region" aria-label="Available product catalog" tabindex="0">
    @forelse($products as $p)
        <div class="item catalog-item" data-filter data-product-id="{{ $p->id }}" data-search="{{ $p->name.' '.$p->sku.' '.$p->unit.' '.$p->generic_name.' '.$p->shelf.' '.implode(' ',$p->barcodes) }}">
            <i><x-icon name="pill"/></i><div><b>{{ $p->name }}</b><small>{{ $p->sku }} · {{ $p->unit }} · Shelf {{ $p->shelf ?? 'unassigned' }}</small>
            @if($p->generic_name)<small>{{ $p->generic_name }}</small>@endif
            <small>{{ number_format($p->stock) }} usable units @if($p->restricted)<span class="tag warn">Prescription</span>@endif</small>
            @if($p->restricted && !auth()->user()->allows('prescriptions.dispense'))<div class="product-policy">Authorized pharmacist or manager required</div>@elseif(!$p->stock)<div class="product-policy">No usable stock</div>@endif</div>
            <span class="product-price">{{ number_format($p->price) }} AFN</span><button type="button" class="add" data-product="{{ json_encode($p) }}" aria-label="Add {{ $p->name }}" @disabled(!$p->stock || ($p->restricted && !auth()->user()->allows('prescriptions.dispense')))>+</button>
        </div>
    @empty
        <div class="empty-state"><h3>No products available</h3><p>Add products and receive stock before starting a sale.</p></div>
    @endforelse
    </div>
</section>
<section class="cart" id="sale-panel" aria-labelledby="sale-panel-title">
    <div class="cart-title"><h2 id="sale-panel-title"><span class="workstep" aria-hidden="true">2</span>Current sale</h2><span class="tag neutral" data-cart-count>0 items</span></div>
    <p class="helper">Match the physical lots to the final receipt.</p><p id="cart-message" class="notice warn" role="status" hidden></p>
    <form action="/sales" id="sale" method="post">@csrf
        <input type="hidden" name="token" value="{{ old('token',(string)Str::uuid()) }}"><input type="hidden" name="expected">
        <div id="lines" data-old="{{ json_encode(old('items',[])) }}" role="region" aria-label="Sale basket" tabindex="0"></div>
        <div class="sale-payment">
            <div class="row cart-total"><h2>Total payable</h2><strong id="total">0 AFN</strong></div>
            @if(auth()->user()->allows('prescriptions.manage'))<label class="check"><input type="checkbox" id="include-rx" @checked(old('rx'))>Attach verified prescription reference</label>@endif
            <label hidden id="rx">Verified prescription reference<input name="rx" maxlength="80" value="{{ old('rx') }}" placeholder="Reference only, no patient details"></label>
            <div class="cash-label"><label for="cash-received">Cash received (AFN)</label><button type="button" class="secondary" id="exact-cash" disabled>Exact amount</button></div>
            <input id="cash-received" type="number" inputmode="numeric" required name="paid" min="1" max="1000000000000" step="1" value="{{ old('paid') }}" aria-describedby="change">
            <p id="change" aria-live="polite"></p><button id="checkout" disabled><x-icon name="circle-check"/>Review sale</button>
            <p class="helper">Review first. Nothing is posted until you confirm payment.</p>
        </div>
        <dialog id="review" aria-labelledby="review-title"><div class="row"><h2 id="review-title">Confirm payment</h2><button type="button" class="quiet" data-close aria-label="Close"><x-icon name="x"/></button></div><div id="basket-review"></div><p id="payment-summary"></p><div class="dialog-actions"><button type="button" class="secondary" data-close>Back to edit</button><button id="confirm-sale">Complete sale</button></div></dialog>
    </form>
</section>
</div>
<dialog id="scan-camera" class="ops-camera" aria-labelledby="scan-camera-title"><div class="row"><h2 id="scan-camera-title">Scan a medicine barcode</h2><button type="button" class="quiet" data-close aria-label="Close scanner"><x-icon name="x"/></button></div><p class="helper">Recognition runs in your browser. Images are not uploaded. A supported browser and HTTPS or localhost are required for camera scanning.</p><video id="scan-video" muted playsinline></video><output id="scan-status" role="status">Start the camera or choose a clear barcode image.</output><label>Barcode image<input id="scan-image" type="file" accept="image/*"></label><div class="dialog-actions"><button type="button" class="secondary" data-close>Cancel</button><button type="button" id="start-camera">Start camera</button></div></dialog>
@endsection
