<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · Pharmacy MIS</title>
<link rel="preload" href="/inter.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/app.css?v=3">
<script defer src="/app.js?v=3"></script>
</head>
<body class="{{ auth()->check() ? 'workspace':'guest' }}">
<div class="loading" aria-hidden="true"></div>
@auth
@php
    $manager=auth()->user()->manager();
    $groups=[
        'Workspace'=>['/' => ['Overview','layout-dashboard'],'/pos'=>['Point of sale','shopping-cart'],'/sales'=>['Sales reports','chart-no-axes-combined']],
        'Management'=>['/inventory'=>['Inventory','boxes'],'/stock'=>['Stock entries','package-plus'],'/stock-ledger'=>['Stock ledger','boxes'],'/purchases'=>['Purchases','truck'],'/finance'=>['Finance','chart-no-axes-combined'],'/suppliers'=>['Suppliers','truck'],'/prescriptions'=>['Prescriptions','clipboard-list']]
    ];
    $initials=collect(explode(' ',auth()->user()->name))->filter()->take(2)->map(fn($n)=>mb_strtoupper(mb_substr($n,0,1)))->implode('');
@endphp
<aside>
<x-brand/>
<button class="menu-toggle quiet" type="button" aria-expanded="false" aria-controls="navigation" aria-label="Navigation"><x-icon name="menu"/></button>
<nav id="navigation" aria-label="Workspace">
@foreach($groups as $group=>$links)
<small>{{ $group }}</small>
@foreach($links as $url=>[$label,$icon])
@continue(!$manager && in_array($url,['/stock','/stock-ledger','/purchases','/finance','/suppliers','/prescriptions']))
<a href="{{ $url }}" @if(('/'.request()->segment(1)) === $url) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}</a>
@endforeach
@endforeach
</nav>
<form class="account" action="/logout" method="post">@csrf
<i class="avatar">{{ $initials }}</i>
<div><b>{{ auth()->user()->name }}</b><small>{{ ucfirst(auth()->user()->role) }}</small></div>
<button title="Sign out" aria-label="Sign out" class="quiet"><x-icon name="log-out"/></button>
</form>
</aside>
<div class="topbar">
<button class="finder" data-open="find" aria-label="Search workspace"><x-icon name="search"/><span>Search products or pages</span><kbd>Ctrl K</kbd></button>
<div class="local"><x-icon name="clock-3"/> Kabul <time>{{ now()->format('H:i') }}</time></div>
<a class="alerts" href="/#expiry" title="Expiry watch" aria-label="View expiry alerts"><x-icon name="bell"/></a>
</div>
<dialog id="find" aria-labelledby="find-title">
<div class="row"><h2 id="find-title">Search workspace</h2><button class="quiet" data-close aria-label="Close"><x-icon name="x"/></button></div>
<form action="/inventory" method="get">
<label><input autofocus name="q" type="search" maxlength="120" placeholder="Product name, SKU or page" aria-label="Product name, SKU or page"></label>
<button class="lookup"><x-icon name="search"/> Search inventory</button>
</form>
<div id="matches"></div>
</dialog>
@endauth
<main>
@auth
<header>
<div><h1>{{ $title }}</h1>
@if(request()->is('/'))<small><x-icon name="calendar-days"/> {{ now()->format('l, F j, Y') }}</small>@endif
</div>
<div class="actions">
@yield('actions')
@if(!request()->is('pos'))<a href="/pos" class="btn"><x-icon name="plus"/> New sale</a>@endif
</div>
</header>
@endauth
@if($errors->any())<p class="notice bad" role="alert">{{ $errors->first() }}</p>@endif
@if(session('status'))<p role="status" class="notice">{{ session('status') }}</p>@endif
@yield('content')
</main></body></html>
