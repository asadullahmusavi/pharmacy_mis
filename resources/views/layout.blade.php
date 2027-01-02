<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#087f75">
<title>@if($errors->any())Action needs attention · @endif{{ $title }} · Pharmacy MIS</title>
<link rel="preload" href="/inter.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="/app.css?v=3">
<link rel="stylesheet" href="/workspace.css?v=1">
<script defer src="/app.js?v=3"></script>
<script defer src="/workspace.js?v=1"></script>
</head>
<body class="{{ auth()->check() ? 'workspace':'guest' }}">
<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="loading" aria-hidden="true"></div>
@auth
@php
    $manager=auth()->user()->manager();
    $groups=[
        'Daily workspace'=>['/' => ['Overview','layout-dashboard'],'/pos'=>['Point of sale','shopping-cart'],'/sales'=>['Sales reports','chart-no-axes-combined'],'/inventory'=>['Inventory','boxes']],
        'Stock & purchasing'=>['/purchases'=>['Purchases','truck'],'/stock'=>['Batch register','package-plus'],'/stock-ledger'=>['Stock ledger','boxes'],'/suppliers'=>['Suppliers','truck']],
        'Finance & records'=>['/finance'=>['Finance','chart-no-axes-combined'],'/prescriptions'=>['Prescriptions','clipboard-list']]
    ];
    $initials=collect(explode(' ',auth()->user()->name))->filter()->take(2)->map(fn($n)=>mb_strtoupper(mb_substr($n,0,1)))->implode('');
    $descriptions=[
        ''=>'Your pharmacy at a glance. Review sales, stock health and items needing attention.',
        'pos'=>'Find a product, check the quantity, then review the payment before posting.',
        'inventory'=>'Manage your product catalog, sale units, prices and reorder levels.',
        'stock'=>'Trace every batch, monitor expiry and record documented stock withdrawals.',
        'stock-ledger'=>'Compare physical quantities with book stock and follow every movement.',
        'purchases'=>'Receive supplier invoices and manage outstanding payments in one place.',
        'finance'=>'Review performance, reconcile balances and record controlled cash movements.',
        'sales'=>'Review completed sales and reopen a receipt without creating another transaction.',
        'suppliers'=>'Keep supplier contact details ready for your next stock receipt.',
        'prescriptions'=>'Prepare and review dispensing copies against the original prescription.'
    ];
@endphp
<aside aria-label="Pharmacy workspace">
<x-brand/>
<button class="menu-toggle quiet" type="button" aria-expanded="false" aria-controls="navigation" aria-label="Toggle navigation"><x-icon name="menu"/></button>
<nav id="navigation" aria-label="Workspace">
@foreach($groups as $group=>$links)
@if($manager || $group==='Daily workspace')
<small>{{ $group }}</small>
@foreach($links as $url=>[$label,$icon])
<a href="{{ $url }}" @if(('/'.request()->segment(1)) === $url) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}</a>
@endforeach
@endif
@endforeach
</nav>
<div class="sidebar-note"><span class="status-dot"></span> Single-location register<small>AFN · Kabul time</small></div>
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
<div class="row"><h2 id="find-title">Where would you like to go?</h2><button type="button" class="quiet" data-close aria-label="Close search"><x-icon name="x"/></button></div>
<p class="helper">Find a page below or search the inventory by product name or SKU.</p>
<form action="/inventory" method="get">
<label><input autofocus name="q" type="search" maxlength="120" placeholder="Product name, SKU or page" aria-label="Product name, SKU or page"></label>
<button class="lookup"><x-icon name="search"/> Search</button>
</form>
<div id="matches"></div>
</dialog>
@endauth
<main id="main-content" tabindex="-1">
@auth
<header class="page-header">
<div><div class="eyebrow">PHARMACY WORKSPACE <span>/ {{ $title }}</span></div><h1>{{ $title }}</h1>
<p class="page-description">{{ $descriptions[request()->segment(1) ?? ''] ?? 'Review and manage your pharmacy records.' }}</p>
</div>
<div class="actions">
@yield('actions')
@if(!request()->is('pos'))<a href="/pos" class="btn"><x-icon name="plus"/> New sale <kbd>F2</kbd></a>@endif
</div>
</header>
@endauth
<p id="connection-warning" class="notice warn screen-only" role="status" hidden>Your browser reports no network connection. Check the server connection before submitting. Do not re-enter a payment until you have checked its history.</p>
@if($errors->any())
<div class="notice bad error-summary" id="form-errors" role="alert" tabindex="-1" data-errors="{{ json_encode($errors->messages()) }}">
<h2>Please review your entry</h2><p>Review the messages below before trying again. For an already-recorded sale, invoice or payment, check its history instead of creating a replacement.</p>
<ul>@foreach($errors->messages() as $key=>$messages)@foreach($messages as $message)<li data-error-key="{{ $key }}">{{ $message }}</li>@endforeach
@endforeach</ul>
</div>
@endif
@if(session('status'))<div role="status" class="notice success-notice"><x-icon name="circle-check"/><span>{{ session('status') }}</span></div>@endif
@yield('content')
@auth<footer class="workspace-footer">Pharmacy MIS <span>Whole AFN · Asia/Kabul · {{ now()->format('d M Y') }}</span></footer>@endauth
</main>
<dialog id="action-review" aria-labelledby="action-review-title" aria-describedby="action-review-note">
<div class="row"><h2 id="action-review-title">Review before posting</h2><button type="button" class="quiet" data-close aria-label="Close review"><x-icon name="x"/></button></div>
<p id="action-review-note">Check the details carefully. Posted financial and stock records cannot be edited here.</p>
<div id="action-review-details"></div>
<div class="dialog-actions"><button type="button" class="secondary" data-close>Back to edit</button><button type="button" id="action-post">Confirm and post</button></div>
</dialog>
<div id="ui-announcement" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
</body></html>
