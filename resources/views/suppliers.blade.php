@extends('layout',['title'=>'Suppliers'])
@section('content')
@section('actions')
<x-modal id="supplier" action="+ Add supplier" heading="New supplier">
<form method="post" class="fields">@csrf<input type="hidden" name="_dialog" value="supplier">
<label>Business name<input name="name" required></label><label>City<input name="city" placeholder="Kabul" required></label>
<label>Afghan phone (optional)<input name="phone" type="tel" placeholder="+937XXXXXXXX"></label><button>Add supplier</button>
</form></x-modal>
@endsection
<section><div class="row"><h2>Directory</h2><input class="search" type="search" aria-label="Search suppliers" placeholder="Search suppliers"></div>
@forelse($suppliers as $s)
<div class="item" data-filter><i><x-icon name="truck"/></i><div><b>{{ $s->name }}</b><small>{{ $s->city }}</small></div><span>{{ $s->phone }}</span></div>
@empty<p>No suppliers yet.</p>@endforelse</section>
@endsection
