<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><meta name="theme-color" content="#15634b">
<title>@if($errors->any())Action needs attention · @endif{{ $title }} · Pharmacy MIS</title>
<link rel="preload" href="/inter.woff2" as="font" type="font/woff2" crossorigin><link rel="stylesheet" href="/app.css?v=3"><link rel="stylesheet" href="/workspace.css?v=1"><link rel="stylesheet" href="/controls.css?v=1"><link rel="stylesheet" href="/experience.css?v=2">
<link rel="stylesheet" href="/bento.css?v=1" media="screen"><link rel="stylesheet" href="/operations.css?v=1" media="screen"><link rel="stylesheet" href="/desktop.css?v=1" media="screen">
<script defer src="/app.js?v=5"></script>@if(request()->is('pos'))<script defer src="/sales-cart.js?v=2"></script>@endif<script defer src="/workspace.js?v=1"></script><script defer src="/controls.js?v=1"></script><script defer src="/experience.js?v=1"></script><script defer src="/operations.js?v=1"></script><script defer src="/desktop.js?v=1"></script>
<noscript><style>@media screen{.workspace #navigation{display:block!important}.workspace .menu-toggle{display:none!important}}</style></noscript>
</head><body class="{{ auth()->check()?'workspace':'guest' }}" data-density="comfortable">
<a class="skip-link" href="#main-content">Skip to main content</a><div class="loading" aria-hidden="true"></div>
@auth
@php
$groups=[
'Daily workspace'=>['/'=>['Overview','layout-dashboard',null],'/pos'=>['Point of sale','shopping-cart','sales.create'],'/sales'=>['Sales reports','chart-no-axes-combined','sales.view'],'/inventory'=>['Inventory','boxes','inventory.view']],
'Stock & purchasing'=>['/purchases'=>['Purchases','truck','purchases.view'],'/stock'=>['Batch register','package-plus','stock.view'],'/shelves'=>['Shelves & locations','boxes','stock.view'],'/stock-losses'=>['Damaged & lost stock','package','stock.view'],'/stock-ledger'=>['Stock ledger','boxes','stock.view'],'/suppliers'=>['Suppliers','truck','suppliers.view'],'/drug-recovery'=>['Archive & deletion','clipboard-list','inventory.archive']],
'Finance & records'=>['/finance'=>['Finance','chart-no-axes-combined','finance.view'],'/prescriptions'=>['Prescriptions','clipboard-list','prescriptions.manage'],'/notifications'=>['Notifications','bell',null]],
'People & access'=>['/staff'=>['Staff & permissions','clipboard-list','users.manage'],'/roles'=>['Roles & permissions','clipboard-list','roles.manage'],'/attendance'=>['Attendance','clock-3','attendance.self'],'/access-audit'=>['Access audit','clipboard-list','audit.view']],
'Administration'=>['/prescription-templates'=>['Template studio','printer','settings.manage'],'/print-settings'=>['Print settings','printer','settings.manage']]];
$initials=collect(explode(' ',auth()->user()->name))->filter()->take(2)->map(fn($n)=>mb_strtoupper(mb_substr($n,0,1)))->implode('');
$workspaceSection='Workspace';
foreach($groups as $groupName=>$groupLinks) {
    if(array_key_exists('/'.request()->segment(1),$groupLinks)) { $workspaceSection=$groupName; break; }
}
@endphp
<aside aria-label="Pharmacy workspace"><x-brand/><button class="menu-toggle quiet" type="button" aria-expanded="false" aria-controls="navigation" aria-label="Toggle navigation"><x-icon name="menu"/></button>
<nav id="navigation" aria-label="Workspace">@include('desktop-navigation')</nav>
<div class="sidebar-note">Single-location register<small>Whole AFN · Kabul time</small></div>
<form class="account" action="/logout" method="post">@csrf<i class="avatar">{{ $initials }}</i><div><b>{{ auth()->user()->name }}</b><small>{{ App\Services\Access::ROLES[auth()->user()->profile()] ?? 'Restricted' }}</small></div><button title="Sign out" aria-label="Sign out" class="quiet"><x-icon name="log-out"/></button></form>
</aside>
<div class="topbar"><button type="button" class="finder" data-open="find" aria-label="Search workspace" aria-keyshortcuts="Control+k Meta+k"><x-icon name="search"/><span>Search drugs, stock or pages</span><kbd>Ctrl K</kbd></button><div class="local"><x-icon name="clock-3"/>Kabul <time>{{ now()->format('H:i') }}</time></div>
<button type="button" class="desktop-tool secondary" data-open="desktop-display" data-desktop-client hidden aria-label="Display settings"><x-icon name="layout-dashboard"/><span class="desktop-tool-label">View</span></button>
<button type="button" class="desktop-tool secondary" data-open="desktop-help" data-desktop-client hidden aria-label="Keyboard help"><span class="desktop-question" aria-hidden="true">?</span><span class="desktop-tool-label">Help</span></button>
<button type="button" id="notification-bell" class="notification-bell" aria-haspopup="dialog" aria-controls="notification-panel" aria-expanded="false" aria-label="Notifications"><x-icon name="bell"/><span id="notification-badge" hidden>0</span></button></div>
<dialog id="find" aria-labelledby="find-title" aria-describedby="finder-keyboard-tip"><div class="row"><h2 id="find-title">Find a page or product</h2><button type="button" class="quiet" data-close aria-label="Close search"><x-icon name="x"/></button></div>
@if(auth()->user()->allows('inventory.view'))<form action="/inventory" method="get"><label><input autofocus name="q" type="search" maxlength="120" placeholder="Drug name, generic name, SKU or page" aria-label="Product name, SKU or page"></label><button class="lookup">Search</button></form>@else<form action="/" method="get"><label><input name="q" type="search" placeholder="Find an available page" aria-label="Find an available page"></label><button class="lookup">Home</button></form>@endif
<p id="finder-keyboard-tip" class="helper">Use Tab or arrow keys to explore results. Enter opens the selected link; Esc returns to your work.</p>
@if(auth()->user()->allows('inventory.view'))<h3>Medicines in your inventory</h3><p id="drug-search-status" class="helper" role="status">Search name, generic name, SKU, barcode or shelf.</p><div id="drug-matches" class="ops-drug-results" data-can-sell="{{ (int)auth()->user()->allows('sales.create') }}"></div>@endif
<h3>Workspace pages</h3><div id="matches"></div></dialog>
<dialog id="notification-panel" aria-labelledby="notification-title"><div class="row"><h2 id="notification-title">Notifications</h2><button type="button" class="quiet" data-close aria-label="Close notifications"><x-icon name="x"/></button></div>
<div class="notice-tabs"><button type="button" data-notice-filter="all" aria-pressed="true">All</button><button type="button" data-notice-filter="unread" aria-pressed="false">Unread</button><button type="button" class="quiet" id="notice-read-all">Mark all read</button></div>
<p id="notice-message" class="helper" role="status">Loading your inbox…</p><div id="notice-list" aria-busy="false"></div><a class="inbox-footer" href="/notifications">See all notifications →</a>
</dialog><div id="notice-toast" class="notice-toast" role="status" hidden></div>
@include('desktop-tools')
@endauth
<main id="main-content" tabindex="-1">
@auth<header class="page-header"><div><div class="eyebrow">{{ $workspaceSection }}</div><h1>{{ $title }}</h1><p class="page-description">{{ App\Services\Access::ROLES[auth()->user()->profile()] ?? 'Restricted' }} · {{ now()->format('D, d M Y') }}</p></div><div class="actions">@yield('actions')@if(!request()->is('pos') && auth()->user()->allows('sales.create'))<a href="/pos" class="btn"><x-icon name="plus"/>New sale <kbd>F2</kbd></a>@endif</div></header>@endauth
<p id="connection-warning" class="notice warn screen-only" role="status" hidden>Connection appears offline. Check transaction history before retrying a payment.</p>
@if($errors->any())<div class="notice bad error-summary" id="form-errors" role="alert" tabindex="-1" data-errors="{{ json_encode($errors->messages()) }}"><h2>Please review your entry</h2><p>Check the messages below. For an already-recorded transaction, check history before retrying.</p><ul>
@foreach($errors->messages() as $key=>$messages)
@foreach($messages as $message)<li data-error-key="{{ $key }}">{{ $message }}</li>@endforeach
@endforeach
</ul></div>@endif
@if(session('status'))<div role="status" class="notice success-notice"><x-icon name="circle-check"/><span>{{ session('status') }}</span></div>@endif
@yield('content')
@auth<footer class="workspace-footer">Pharmacy MIS<span>Whole AFN · Asia/Kabul · {{ now()->format('d M Y') }}</span></footer>@endauth
</main>
<dialog id="action-review" aria-labelledby="action-review-title" aria-describedby="action-review-note"><div class="row"><h2 id="action-review-title">Review before posting</h2><button type="button" class="quiet" data-close aria-label="Close review"><x-icon name="x"/></button></div><p id="action-review-note">Check the details carefully. Posted financial and stock records cannot be edited here.</p><div id="action-review-details"></div><div class="dialog-actions"><button type="button" class="secondary" data-close>Back to edit</button><button type="button" id="action-post">Confirm and post</button></div></dialog>
<dialog id="ops-confirm" aria-labelledby="ops-confirm-title"><h2 id="ops-confirm-title">Review action</h2><p id="ops-confirm-text"></p><p class="helper">Confirm only after checking the selected record and its details.</p><div class="dialog-actions"><button type="button" class="secondary" data-close>Back to edit</button><button type="button" id="ops-confirm-post">Confirm action</button></div></dialog>
<div id="ui-announcement" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>
</body></html>
