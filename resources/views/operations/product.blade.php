@extends('layout',['title'=>'Manage drug'])
@section('content')
<div class="quick-links"><a href="/inventory">← Inventory</a>@if(auth()->user()->allows('inventory.archive'))<a href="/drug-recovery">Archive & deletion</a>@endif @if(auth()->user()->allows('stock.view'))<a href="/shelves">Shelf locations</a>@endif</div>
<section class="ops-hero"><div><div class="eyebrow">DRUG MASTER RECORD</div><h2>{{ $product->name }}</h2><p>{{ $product->sku }} · {{ $product->unit }} · {{ number_format($product->price) }} AFN</p></div><span class="tag {{ $product->archived_at?'bad':'' }}">{{ $product->archived_at?'Archived':'Active catalog' }}</span></section>
<div class="split equal"><section><h2>Identity & shelf</h2><p class="helper">Keep a separate SKU for every strength and sale unit. A batch-specific location overrides this default shelf.</p>
<form action="/inventory/{{ $product->id }}/metadata" method="post">@csrf
<label>Generic name / ingredient<input name="generic_name" value="{{ old('generic_name',$product->generic_name) }}" maxlength="150" placeholder="For search only; not clinical substitution"></label>
<label>Default shelf<select name="shelf_id"><option value="">Not assigned</option>@foreach($shelves as $s)<option value="{{ $s->id }}" @selected((string)old('shelf_id',$product->shelf_id)===(string)$s->id) @disabled(!$s->is_active && (int)$product->shelf_id!==(int)$s->id)>{{ $s->code }} · {{ $s->name }}{{ $s->is_active?'':' · inactive' }}</option>@endforeach</select></label>
<p class="helper">Shelf changes require the Manage shelves permission.</p><div class="form-actions"><span>@if($physical!==null){{ number_format($physical) }} physical units @endif</span><button>Save drug details</button></div></form></section>
<section><h2>Registered barcodes</h2><p class="helper">One scan adds ONE {{ $product->unit }}. Verify packaging before mapping a manufacturer barcode. No box-to-tablet conversion is inferred.</p>
@forelse($barcodes as $b)<div class="ops-code"><div><b>{{ $b->code }}</b><small>{{ $b->kind==='gtin'?'GTIN · checksum verified':'Internal identifier' }}</small></div>
@if(auth()->user()->allows('inventory.barcodes'))<details><summary>Remove mapping</summary><form action="/barcodes/{{ $b->id }}/remove" method="post" data-sensitive="Remove this barcode mapping">@csrf<label>Reason<input name="reason" required minlength="3" maxlength="150"></label><button class="secondary">Remove barcode</button></form></details>@endif</div>
@empty<p>No additional barcodes registered. The exact SKU still works.</p>@endforelse
@if(auth()->user()->allows('inventory.barcodes') && !$product->archived_at)
<form action="/inventory/{{ $product->id }}/barcodes" method="post" class="form-block">@csrf
<div class="fields form-grid-2"><label>Barcode type<select name="kind"><option value="gtin">GTIN / EAN / UPC</option><option value="internal" @selected(old('kind')==='internal')>Internal / Code 128 text</option></select></label><label>Barcode number<input name="code" value="{{ old('code') }}" required maxlength="60" autocomplete="off" spellcheck="false" placeholder="Keep leading zeroes"></label></div>
<label class="check"><input type="checkbox" name="confirm_unit" value="1" required>I verified that this code identifies one {{ $product->unit }} of this exact strength.</label><button>Register barcode</button></form>@endif
</section></div>
@if(auth()->user()->allows('inventory.archive'))
<section class="ops-danger"><h2>Archive, restore or delete</h2><p class="helper">Archive hides a drug from new sales while retaining its history. Physical stock must be zero. Permanent deletion is only available for never-used catalog entries; posted sales, purchases and losses are not deleted.</p>
<form action="/inventory/{{ $product->id }}/lifecycle" method="post" data-sensitive="Change this drug record">@csrf
<div class="fields form-grid-2"><label>Operation<select name="operation">@if($product->archived_at)<option value="restore">Restore to active catalog</option>@else<option value="archive">Archive drug (reversible)</option>@endif @if(auth()->user()->allows('inventory.delete'))<option value="delete">Permanently delete UNUSED entry</option>@endif</select></label><label>Type exact SKU to confirm<input name="confirm_sku" required maxlength="60" autocomplete="off" placeholder="{{ $product->sku }}"></label><label>Reason<input name="reason" required minlength="3" maxlength="150"></label><label>Your manager password<input name="actor_password" type="password" required autocomplete="current-password"></label></div><div class="form-actions"><p>Recorded in the audit log.</p><button class="secondary">Review record action</button></div></form></section>
@endif
@endsection
