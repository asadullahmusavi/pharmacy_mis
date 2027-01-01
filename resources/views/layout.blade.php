<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }} · Pharmacy MIS</title>
<link rel="stylesheet" href="/app.css">
<script defer src="/app.js"></script>
</head>
<body>
@auth
<aside>
<div class="brand"><i>+</i> Pharmacy <em>MIS</em></div>
<nav>
@foreach(['/' => ['Overview','layout-dashboard'],'/pos'=>['Point of sale','shopping-basket'],'/inventory'=>['Inventory','boxes'],'/stock'=>['Stock entries','package-plus'],'/suppliers'=>['Suppliers','truck'],'/sales'=>['Sales reports','receipt-text']] as $url=>[$label,$icon])
@continue(!auth()->user()->manager() && in_array($url,['/stock','/suppliers']))
<a href="{{ $url }}" class="{{ request()->is(ltrim($url,'/') ?: '/') ? 'active':'' }}"><x-icon :name="$icon"/>{{ $label }}</a>
@endforeach
</nav>
<form class="account" action="/logout" method="post">@csrf
<div><b>{{ auth()->user()->name }}</b><small>{{ ucfirst(auth()->user()->role) }}</small></div>
<button title="Sign out" aria-label="Sign out" class="quiet"><x-icon name="log-out"/></button></form>
</aside>
@endauth
<main>
@auth
<header><div><small><x-icon name="map-pin"/> Afghanistan &nbsp; / &nbsp; {{ now()->format('D, d M Y') }} · Kabul time</small><h1>{{ $title }}</h1></div>
@if(!request()->is('pos'))<a href="/pos" class="btn"><x-icon name="plus"/> New sale</a>@endif</header>
@endauth
@if($errors->any())<p class="notice bad" role="alert">{{ $errors->first() }}</p>@endif
@if(session('status'))<p class="notice">{{ session('status') }}</p>@endif
@yield('content')
</main></body></html>
