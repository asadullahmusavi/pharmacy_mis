@extends('layout',['title'=>'Inventory'])
@section('content')
@if(auth()->user()->manager())
@section('actions')
<x-modal id="create" action="+ Add product" heading="New product">
<form class="fields" method="post">@csrf<input type="hidden" name="_dialog" value="create">
<label>SKU or barcode<input name="sku" required></label><label>Name and strength<input name="name" required></label>
<label>Sale unit<input name="unit" placeholder="Strip of 10" required></label>
@include('prices')
<button>Add product</button></form></x-modal>
@endsection
@endif
<section><div class="row"><h2>Products ({{ $products->count() }})</h2><label class="check"><input id="low" type="checkbox" @checked(request('filter')==='low')> Low or empty</label><input class="search" type="search" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Search name or SKU" aria-label="Search products"></div>
<div class="table"><table><thead><tr><th>Product</th><th>Unit</th><th>Usable stock</th><th>Reorder at</th><th>Price</th><th>Policy</th></tr></thead><tbody>
@forelse($products as $p)
<tr data-filter data-low="{{ (int)($p->stock <= $p->minimum) }}"><td><b>{{ $p->name }}</b><small>{{ $p->sku }}</small></td><td>{{ $p->unit }}</td><td><span class="tag {{ $p->stock <= $p->minimum?'warn':'' }}">{{ $p->stock }}</span></td>
<td>{{ $p->minimum }}</td><td>{{ number_format($p->price) }} AFN</td><td>{{ $p->restricted?'Rx':'General' }}
@if(auth()->user()->manager())
<x-modal id="edit-{{ $p->id }}" action="Edit" :heading="$p->name"><form action="/inventory/{{ $p->id }}" method="post">@csrf<input type="hidden" name="_dialog" value="edit-{{ $p->id }}"> @include('prices')<button>Save</button></form></x-modal>
@endif</td></tr>
@empty<tr><td colspan="6">Add a product, then receive a batch in Stock entries.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
