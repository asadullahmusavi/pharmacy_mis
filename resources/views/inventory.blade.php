@extends('layout',['title'=>'Inventory'])
@if(auth()->user()->manager())
@section('actions')
<x-modal id="create" action="Add product" heading="Add a product">
<p class="helper">Use a distinct SKU for each strength and sale unit. Receive a batch after saving to make it available for sale.</p>
<form class="fields" method="post" action="/inventory">@csrf<input type="hidden" name="_dialog" value="create">
<label>SKU or barcode<input name="sku" required maxlength="60" placeholder="e.g. AF-1001"></label>
<label>Name and strength<input name="name" required maxlength="150" placeholder="e.g. Product name 500 mg"></label>
<label>Sale unit<input name="unit" placeholder="e.g. Strip of 10" maxlength="50" required></label>
@include('prices')
<button>Add product</button></form>
</x-modal>
@endsection
@endif
@section('content')
<div class="kpi-grid">
<x-kpi label="Catalog products" :value="number_format($products->count())" hint="All configured sale units" icon="boxes"/>
<x-kpi label="Available products" :value="number_format($products->where('stock','>',0)->count())" hint="With usable stock" icon="circle-check" tone="accent"/>
<x-kpi label="Low stock" :value="number_format($products->filter(fn($p)=>$p->stock>0 && $p->stock<=$p->minimum)->count())" hint="At or below reorder level" icon="package-plus" tone="warn"/>
<x-kpi label="Out of usable stock" :value="number_format($products->where('stock','<=',0)->count())" hint="Check batches before reordering" icon="boxes" tone="bad"/>
</div>
@if(auth()->user()->manager())<div class="quick-links"><a href="/purchases">Receive an invoice</a><a href="/stock">View batches & expiry</a><a href="/stock-ledger">Stock movements & value</a></div>@endif
<section>
<div class="section-heading"><div><h2>Product catalog</h2><p class="helper">Stock shown here excludes expired batches. Prices are per sale unit.</p></div><span class="tag neutral">{{ $products->count() }} products</span></div>
<div class="toolbar">
<div class="search-control"><x-icon name="search"/><input class="search" type="search" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Search name, SKU or unit" aria-label="Search products"></div>
<label class="check"><input id="low" type="checkbox" @checked(request('filter')==='low')> Low or empty stock</label><button type="button" class="quiet" data-clear-filters>Clear filters</button>
</div>
<div class="table table-scroll"><table><thead><tr><th scope="col">Product / SKU</th><th scope="col">Sale unit</th><th scope="col" class="num">Usable stock</th><th scope="col" class="num">Reorder at</th><th scope="col" class="num">Unit price</th><th scope="col">Sale policy</th>@if(auth()->user()->manager())<th scope="col">Action</th>@endif</tr></thead><tbody>
@forelse($products as $p)
<tr data-filter data-low="{{ (int)($p->stock <= $p->minimum) }}"><td><b>{{ $p->name }}</b><small>{{ $p->sku }}</small></td><td>{{ $p->unit }}</td>
<td class="num"><span class="tag {{ $p->stock<=0?'bad':($p->stock <= $p->minimum?'warn':'') }}">{{ number_format($p->stock) }}{{ $p->stock<=0?' · Empty':'' }}</span></td>
<td class="num">{{ number_format($p->minimum) }}</td><td class="num">{{ number_format($p->price) }} AFN</td><td><span class="tag {{ $p->restricted?'warn':'neutral' }}">{{ $p->restricted?'Prescription':'General sale' }}</span></td>
@if(auth()->user()->manager())
<td class="row-actions"><x-modal id="edit-{{ $p->id }}" action="Edit" :heading="$p->name"><p class="helper">Update the price, reorder point or sale policy. Existing receipts keep their recorded price.</p><form action="/inventory/{{ $p->id }}" method="post">@csrf<input type="hidden" name="_dialog" value="edit-{{ $p->id }}">@include('prices')<button>Save product</button></form></x-modal></td>
@endif
</tr>
@empty<tr><td colspan="{{ auth()->user()->manager()?7:6 }}" class="empty-state"><x-icon name="boxes"/><h3>Your catalog is empty</h3><p>Add your first product, then receive a supplier invoice to bring stock into the pharmacy.</p></td></tr>@endforelse
</tbody></table></div><div class="table-summary"><span data-result-count role="status"></span><span>Amounts in whole AFN</span></div>
</section>
@endsection
