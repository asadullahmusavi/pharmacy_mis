@extends('layout',['title'=>'Inventory'])
@section('content')
@if(auth()->user()->manager())
<section><details @if(!$products->count()) open @endif><summary>+ Add product</summary>
<form class="fields" method="post">@csrf
<label>SKU or barcode<input name="sku" required></label><label>Name and strength<input name="name" required></label>
<label>Sale unit<input name="unit" placeholder="Strip of 10" required></label>
@include('prices')
<button>Add product</button></form></details></section>
@endif
<section><div class="row"><h2>Products ({{ $products->count() }})</h2><input class="search" type="search" placeholder="Search name or SKU" aria-label="Search products"></div>
<div class="table"><table><thead><tr><th>Product</th><th>Unit</th><th>Usable stock</th><th>Reorder at</th><th>Price</th><th>Policy</th></tr></thead><tbody>
@forelse($products as $p)
<tr data-filter><td><b>{{ $p->name }}</b><small>{{ $p->sku }}</small></td><td>{{ $p->unit }}</td><td><span class="tag {{ $p->stock <= $p->minimum?'warn':'' }}">{{ $p->stock }}</span></td>
<td>{{ $p->minimum }}</td><td>{{ number_format($p->price) }} AFN</td><td>{{ $p->restricted?'Rx':'General' }}
@if(auth()->user()->manager())
<details><summary>Edit</summary><form action="/inventory/{{ $p->id }}" method="post">@csrf @include('prices')<button>Save</button></form></details>
@endif</td></tr>
@empty<tr><td colspan="6">Add a product, then receive a batch in Stock entries.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
