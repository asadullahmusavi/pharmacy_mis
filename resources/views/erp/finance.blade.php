@extends('layout', ['title' => 'Finance'])
@section('content')
<section><h2>Accounting controls</h2>
<p>Whole-AFN accrual ledger. Inventory uses moving-average cost; physical dispensing uses earliest expiry. Legacy sales remain in Sales reports, not in this ledger's pre-cutover profit.</p>
@if(!$settings->started_at)
<p class="notice">The ledger has not started. Initialize the current stock snapshot, review it, and enter counted opening cash. The first stock or cash transaction also initializes stock.</p>
<form method="post" action="/finance/open">@csrf<button>Initialize opening stock</button></form>
@else
<p>Ledger started: <strong>{{ $settings->started_at }}</strong>. Closed through: <strong>{{ $settings->closed_through ?: 'Not closed' }}</strong>.</p>
@endif
<p class="notice">Opening clearing is unverified. Historical supplier debts, receivables, tax and opening equity are not inferred. Have an accountant reconcile the opening position before relying on these reports.</p>
<p class="notice {{ $reconciled ? '' : 'bad' }}">Current inventory-value and payable reconciliation: {{ $reconciled ? 'Matched' : 'MISMATCH — investigate before further posting' }}.</p>
<form class="fields" method="get"><label>Profit period from<input name="from" type="date" value="{{ $from }}" required></label><label>Through / balance sheet as of<input name="to" type="date" value="{{ $to }}" max="{{ today()->toDateString() }}" required></label><button>Apply dates</button></form>
</section>
<section><h2>Profit and loss · {{ $from }} to {{ $to }}</h2>
<div class="table"><table><thead><tr><th>Measure</th><th>AFN</th></tr></thead><tbody>
<tr><td>Revenue</td><td>{{ number_format($revenue) }}</td></tr><tr><td>Cost of sales</td><td>{{ number_format($revenue - $gross) }}</td></tr>
<tr><td>Gross profit</td><td>{{ number_format($gross) }}</td></tr><tr><td>Stock losses, write-downs and operating expenses</td><td>{{ number_format($gross - $profit) }}</td></tr><tr><th>Net profit</th><th>{{ number_format($profit) }}</th></tr>
</tbody></table></div></section>
<section><h2>Balance sheet · {{ $to }}</h2>
<div class="table"><table><tbody>
<tr><th>Cash</th><td>{{ number_format($byCode[1000]->balance) }}</td><th>Inventory</th><td>{{ number_format($byCode[1200]->balance) }}</td></tr>
<tr><th>Total assets</th><td>{{ number_format($assets) }}</td><th>Liabilities</th><td>{{ number_format($liabilities) }}</td></tr>
<tr><th>Capital, drawings and opening clearing (net)</th><td>{{ number_format($equity) }}</td><th>Cumulative profit since cutover</th><td>{{ number_format($retained) }}</td></tr>
<tr><th>Assets minus liabilities, equity and cumulative profit</th><td colspan="3">{{ number_format($assets - $liabilities - $equity - $retained) }} AFN (must be zero)</td></tr>
</tbody></table></div></section>
<section><h2>Trial balance · inception through {{ $to }}</h2>
<div class="table"><table><thead><tr><th>Account</th><th>Cumulative debits</th><th>Cumulative credits</th><th>Closing debit</th><th>Closing credit</th></tr></thead><tbody>
@foreach($accounts as $a)<tr><td>{{ $a->code }} · {{ $a->name }}</td><td>{{ number_format($a->debit) }}</td><td>{{ number_format($a->credit) }}</td><td>{{ number_format(max(0,$a->balance)) }}</td><td>{{ number_format(max(0,-$a->balance)) }}</td></tr>@endforeach
<tr><th>Totals</th><th>{{ number_format($accounts->sum('debit')) }}</th><th>{{ number_format($accounts->sum('credit')) }}</th><th>{{ number_format($accounts->sum(fn($a)=>max(0,$a->balance))) }}</th><th>{{ number_format($accounts->sum(fn($a)=>max(0,-$a->balance))) }}</th></tr>
</tbody></table></div></section>
<section><h2>Current supplier payable ageing · {{ today()->toDateString() }}</h2><p>This is today's outstanding balance, independent of the report date filter.</p><div class="table"><table><thead><tr><th>Age past due</th><th>AFN</th></tr></thead><tbody>@foreach($ageing as $bucket=>$amount)<tr><td>{{ $bucket }}</td><td>{{ number_format($amount) }}</td></tr>@endforeach<tr><th>Total</th><th>{{ number_format(array_sum($ageing)) }}</th></tr></tbody></table></div></section>
<section><h2>Record cash movement</h2><p>Use Purchases to settle suppliers. Sales post cash automatically. Never record either a second time here.</p>
<form method="post" action="/finance/cash" class="fields">@csrf
<input type="hidden" name="token" value="{{ (string) Illuminate\Support\Str::uuid() }}">
<label>Type<select name="kind"><option value="expense">Operating expense</option><option value="capital">Owner capital introduced</option><option value="drawings">Owner drawings (not an expense)</option><option value="opening-cash">Counted opening cash — once only</option></select></label>
<label>Whole AFN<input type="number" name="amount" min="1" max="1000000000000" step="1" required></label><label>Reason / supporting document<input name="memo" minlength="3" maxlength="255" required></label><button>Post cash entry</button>
</form></section>
<section><h2>Cashbook · selected period</h2><div class="table"><table><thead><tr><th>Date / journal</th><th>Source / reference</th><th>Memo</th><th>Cash in</th><th>Cash out</th></tr></thead><tbody>
@forelse($cashbook as $j)<tr><td>{{ $j->posted_at }}<small>#{{ $j->id }}</small></td><td>{{ $j->source }}<small>{{ $j->reference }}</small></td><td>{{ $j->memo }}</td><td>{{ number_format($j->debit) }}</td><td>{{ number_format($j->credit) }}</td></tr>@empty<tr><td colspan="5">No cash entries in this period.</td></tr>@endforelse
</tbody></table></div>@include('pages', ['list' => $cashbook])</section>
<section><h2>General journal · latest 100 lines in selected period</h2><div class="table"><table><thead><tr><th>Journal / date</th><th>Source / reference</th><th>Account</th><th>Debit AFN</th><th>Credit AFN</th><th>Memo / user</th></tr></thead><tbody>
@forelse($journalEntries as $j)<tr><td>#{{ $j->id }}<small>{{ $j->posted_at }}</small></td><td>{{ $j->source }}<small>{{ $j->reference }}</small></td><td>{{ $j->account_code }} · {{ $j->name }}</td><td>{{ number_format($j->debit) }}</td><td>{{ number_format($j->credit) }}</td><td>{{ $j->memo }}<small>User #{{ $j->user_id }}</small></td></tr>@empty<tr><td colspan="6">No journal lines in this period.</td></tr>@endforelse
</tbody></table></div></section>
<section><h2>Close reviewed period</h2><p>Close only after reconciliation. This is an immutable audit marker; the application never allows backdated postings or editing posted journals. Closing does not generate year-end transfer journals.</p>
<form method="post" action="/finance/close" class="fields">@csrf<label>Closed through<input name="through" type="date" max="{{ today()->subDay()->toDateString() }}" required></label><button>Close period</button></form></section>
@endsection
