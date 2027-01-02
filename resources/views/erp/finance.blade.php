@extends('layout', ['title' => 'Finance'])
@section('content')
@php $retryCash=old('_form')==='cash'; @endphp
@if(!$settings->started_at)
<section><div class="section-heading"><div><h2>Start your finance ledger</h2><p class="helper">Initialize current stock, review the opening value, then enter independently counted opening cash.</p></div></div>
<p class="notice warn">Historical cash, supplier debts and equity are not inferred. Opening clearing needs accountant review.</p><form method="post" action="/finance/open">@csrf<button>Initialize opening stock</button></form></section>
@endif
<div class="control-banner"><div><span class="status-dot"></span><strong>Ledger {{ $settings->started_at ? 'initialized' : 'not initialized' }}</strong><small>{{ $settings->started_at ?: 'No opening stock snapshot yet' }} · Closed through {{ $settings->closed_through ?: 'not closed' }}</small></div><span class="tag {{ $reconciled ? '' : 'bad' }}">{{ $reconciled ? 'Current inventory & payables matched' : 'Reconciliation mismatch — investigate' }}</span></div>
<section class="screen-only"><div class="section-heading"><div><h2>Reporting period</h2><p class="helper">Profit uses the date range. Balance sheet and cash balance use the end date. Supplier ageing is always current.</p></div></div>
<form class="report-filter" method="get"><label>From<input name="from" type="date" value="{{ $from }}" required></label><label>Through / as of<input name="to" type="date" value="{{ $to }}" max="{{ today()->toDateString() }}" required></label><button>Apply period</button></form>
</section>
<div class="kpi-grid">
<x-kpi label="Sales revenue" :value="number_format($revenue)" :hint="$from.' to '.$to" icon="chart-no-axes-combined" :currency="true"/>
<x-kpi label="Gross profit" :value="number_format($gross)" hint="Revenue less cost of sales · selected period" icon="chart-no-axes-combined" :currency="true"/>
<x-kpi label="Net profit" :value="number_format($profit)" hint="After recorded expenses · selected period" icon="chart-no-axes-combined" :currency="true" :tone="$profit < 0 ? 'bad' : 'accent'"/>
<x-kpi label="Cash on hand" :value="number_format($byCode[1000]->balance)" :hint="'Book balance as of '.$to" icon="clipboard-list" :currency="true"/>
</div>
<div class="quick-links"><a href="#financial-statements">Financial statements</a><a href="#cash-entry">Record cash movement</a><a href="#supplier-ageing">Supplier ageing</a><a href="#cashbook">Cashbook</a><a href="#trial-balance">Trial balance</a><a href="#general-journal">General journal</a><a href="#period-close">Period controls</a></div>
<div class="split equal" id="financial-statements">
<section class="report-card"><div class="section-heading"><div><h2>Profit & loss</h2><span class="finance-scope">{{ $from }} to {{ $to }} · AFN</span></div></div>
<div class="table"><table><thead><tr><th scope="col">Measure</th><th scope="col" class="num">AFN</th></tr></thead><tbody>
<tr><td>Revenue</td><td class="num">{{ number_format($revenue) }}</td></tr><tr><td>Cost of sales</td><td class="num">{{ number_format($revenue-$gross) }}</td></tr>
<tr><td><b>Gross profit</b></td><td class="num"><b>{{ number_format($gross) }}</b></td></tr><tr><td>Stock losses, write-downs & operating expenses</td><td class="num">{{ number_format($gross-$profit) }}</td></tr><tr class="total-row"><td>Net profit</td><td class="num">{{ number_format($profit) }}</td></tr>
</tbody></table></div><p class="helper">Only transactions since ledger initialization. Legacy sales remain in Sales reports.</p></section>
<section class="report-card"><div class="section-heading"><div><h2>Balance sheet</h2><span class="finance-scope">As of {{ $to }} · AFN</span></div></div>
<div class="table"><table><thead><tr><th scope="col">Account group</th><th scope="col" class="num">AFN</th></tr></thead><tbody>
<tr><td>Cash on hand</td><td class="num">{{ number_format($byCode[1000]->balance) }}</td></tr><tr><td>Inventory</td><td class="num">{{ number_format($byCode[1200]->balance) }}</td></tr>
<tr><td><b>Total assets</b></td><td class="num"><b>{{ number_format($assets) }}</b></td></tr><tr><td>Liabilities</td><td class="num">{{ number_format($liabilities) }}</td></tr><tr><td>Capital, drawings & opening clearing</td><td class="num">{{ number_format($equity) }}</td></tr><tr><td>Cumulative profit since cutover</td><td class="num">{{ number_format($retained) }}</td></tr>
<tr class="total-row"><td>Accounting equation difference<small>Assets − liabilities − equity − cumulative profit</small></td><td class="num">{{ number_format($assets-$liabilities-$equity-$retained) }}</td></tr>
</tbody></table></div></section>
</div>
<div class="cashflow-grid">
<section id="cash-entry"><div class="section-heading"><div><h2>Record a cash movement</h2><p class="helper">Sales post cash automatically. Settle supplier invoices in Purchases, not here.</p></div></div>
<form method="post" action="/finance/cash">@csrf<input type="hidden" name="_form" value="cash"><input type="hidden" name="token" value="{{ $retryCash ? old('token', (string) Illuminate\Support\Str::uuid()) : (string) Illuminate\Support\Str::uuid() }}">
<div class="fields form-grid-2">
<label>Movement type<select name="kind">@foreach(['expense'=>'Operating expense','capital'=>'Owner capital introduced','drawings'=>'Owner drawings — not an expense','opening-cash'=>'Counted opening cash — once only'] as $key=>$label)<option value="{{ $key }}" @selected($retryCash && old('kind')===$key)>{{ $label }}</option>@endforeach</select></label>
<label>Amount (whole AFN)<input type="number" inputmode="numeric" name="amount" min="1" max="1000000000000" step="1" value="{{ $retryCash ? old('amount') : '' }}" required></label>
<label class="span-all">Reason / supporting document<input name="memo" value="{{ $retryCash ? old('memo') : '' }}" placeholder="Describe the movement and reference its supporting document" minlength="3" maxlength="255" required></label>
</div><div class="form-actions"><p>Posting date is today's Kabul date.</p><button>Review cash entry</button></div>
</form></section>
<section id="supplier-ageing"><div class="section-heading"><div><h2>Supplier payable ageing</h2><span class="finance-scope">Current balances · {{ today()->toDateString() }}</span></div></div><div class="table"><table><thead><tr><th scope="col">Age past due</th><th scope="col" class="num">AFN</th></tr></thead><tbody>
@foreach($ageing as $bucket=>$amount)<tr><td>{{ $bucket }}</td><td class="num">{{ number_format($amount) }}</td></tr>@endforeach
<tr class="total-row"><td><b>Total outstanding</b></td><td class="num"><b>{{ number_format(array_sum($ageing)) }}</b></td></tr></tbody></table></div><p class="helper">Independent of the reporting period above.</p><a href="/purchases">Review invoices & pay suppliers →</a></section>
</div>
<section id="cashbook"><div class="section-heading"><div><h2>Cashbook</h2><span class="finance-scope">{{ $from }} to {{ $to }} · {{ number_format($cashbook->total()) }} entries</span></div></div>
<div class="table"><table><thead><tr><th scope="col">Date / journal</th><th scope="col">Source / reference</th><th scope="col">Memo</th><th scope="col" class="num">Cash in AFN</th><th scope="col" class="num">Cash out AFN</th></tr></thead><tbody>
@forelse($cashbook as $j)<tr><td>{{ $j->posted_at }}<small>Journal #{{ $j->id }}</small></td><td>{{ $j->source }}<small>{{ $j->reference }}</small></td><td>{{ $j->memo }}</td><td class="num">{{ number_format($j->debit) }}</td><td class="num">{{ number_format($j->credit) }}</td></tr>
@empty<tr><td colspan="5" class="empty-state"><h3>No cash movements in this period</h3><p>Change the date range or record a supported cash transaction.</p></td></tr>@endforelse
</tbody></table></div>@include('pages', ['list' => $cashbook])</section>
<details class="panel" id="trial-balance"><summary>Trial balance · inception through {{ $to }}</summary><p class="helper">All amounts are whole AFN. Closing debit and credit totals should match.</p>
<div class="table"><table><thead><tr><th scope="col">Account</th><th scope="col" class="num">Cumulative debits</th><th scope="col" class="num">Cumulative credits</th><th scope="col" class="num">Closing debit</th><th scope="col" class="num">Closing credit</th></tr></thead><tbody>
@foreach($accounts as $a)<tr><td>{{ $a->code }} · {{ $a->name }}</td><td class="num">{{ number_format($a->debit) }}</td><td class="num">{{ number_format($a->credit) }}</td><td class="num">{{ number_format(max(0,$a->balance)) }}</td><td class="num">{{ number_format(max(0,-$a->balance)) }}</td></tr>@endforeach
<tr class="total-row"><th>Totals</th><td class="num">{{ number_format($accounts->sum('debit')) }}</td><td class="num">{{ number_format($accounts->sum('credit')) }}</td><td class="num">{{ number_format($accounts->sum(fn($a)=>max(0,$a->balance))) }}</td><td class="num">{{ number_format($accounts->sum(fn($a)=>max(0,-$a->balance))) }}</td></tr>
</tbody></table></div></details>
<details class="panel" id="general-journal"><summary>General journal · latest 100 lines in selected period</summary><div class="table"><table><thead><tr><th scope="col">Journal / date</th><th scope="col">Source / reference</th><th scope="col">Account</th><th scope="col" class="num">Debit AFN</th><th scope="col" class="num">Credit AFN</th><th scope="col">Memo / user</th></tr></thead><tbody>
@forelse($journalEntries as $j)<tr><td>#{{ $j->id }}<small>{{ $j->posted_at }}</small></td><td>{{ $j->source }}<small>{{ $j->reference }}</small></td><td>{{ $j->account_code }} · {{ $j->name }}</td><td class="num">{{ number_format($j->debit) }}</td><td class="num">{{ number_format($j->credit) }}</td><td>{{ $j->memo }}<small>User #{{ $j->user_id }}</small></td></tr>@empty<tr><td colspan="6" class="empty-state">No journal lines in this period.</td></tr>@endforelse
</tbody></table></div></details>
<details class="panel" id="period-close" @if(old('_form')==='close') open @endif><summary>Period controls & opening-balance notes</summary>
<p class="notice warn">Opening clearing is unverified. Historical supplier debts, receivables, tax and opening equity are not inferred. Reconcile the opening position with an accountant before relying on these reports.</p>
<p class="helper">Close only after reconciliation. Closure is forward-only; this screen cannot reopen a period or generate year-end transfer journals.</p>
<form method="post" action="/finance/close" class="fields">@csrf<input type="hidden" name="_form" value="close"><label>Close through<input name="through" type="date" value="{{ old('_form')==='close' ? old('through') : '' }}" max="{{ today()->subDay()->toDateString() }}" required></label><button class="secondary">Review period closure</button></form>
</details>
@endsection
