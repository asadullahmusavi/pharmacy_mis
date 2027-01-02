<section id="stock-planning" aria-labelledby="stock-planning-title">
<div class="section-heading"><div><h2 id="stock-planning-title">Stock planning</h2><p class="helper">Prioritized by empty stock, urgent replenishment, then expiry risk. Suggestions require a manual review.</p></div></div>
<div class="summary">
<div><small>Products to review for reorder</small><strong>{{ number_format($planningTotals['reorder']) }}</strong></div>
<div><small>Expired / blocked sale units</small><strong>{{ number_format($planningTotals['blocked']) }}</strong></div>
<div><small>Estimated unused units at expiry · 60 days</small><strong>{{ number_format($planningTotals['risk']) }}</strong></div>
<div><small>Products without sales · 30 complete days</small><strong>{{ number_format($planningTotals['inactive']) }}</strong></div>
</div>
<form method="get" action="/inventory#stock-planning" class="report-filter" style="margin-top:18px">
<label>Planning view<select name="plan_status"><option value="reorder" @selected($planStatus==='reorder')>Reorder review</option><option value="expiry" @selected($planStatus==='expiry')>Expired or expiring within 60 days</option><option value="inactive" @selected($planStatus==='inactive')>No sales in 30 complete days</option><option value="all" @selected($planStatus==='all')>All products by priority</option></select></label><button>Apply planning filter</button>
</form>
<div class="table"><table><thead><tr><th>Product / priority</th><th class="num">Usable / blocked</th><th class="num">Demand per day</th><th class="num">Estimated cover</th><th class="num">Target / suggested</th><th>Expiry watch</th></tr></thead><tbody>
@forelse($planning as $p)
<tr><td><b>{{ $p->name }}</b><small>{{ $p->sku }} · {{ $p->unit }}</small><span class="tag {{ in_array($p->priority,['out','urgent'])?'bad':($p->priority==='ok'?'':'warn') }}">{{ ['out'=>'Out of stock','urgent'=>'Urgent review','reorder'=>'Reorder review','expiry'=>'Expiry review','ok'=>'Within target'][$p->priority] }}</span></td>
<td class="num">{{ number_format($p->stock) }} / {{ number_format($p->blocked) }}</td>
<td class="num">{{ number_format($p->daily_demand,2) }}<small>{{ ucfirst($p->trend) }} · {{ $p->observed_days }} days observed</small></td>
<td class="num">{{ $p->coverage===null?'No demand estimate':$p->coverage.' days' }}</td>
<td class="num">{{ number_format($p->target) }} / <b>{{ number_format($p->suggested) }}</b><small>{{ number_format($p->safety_stock) }} buffer units</small></td>
<td>{{ $p->next_expiry ?? 'No usable batches' }}<small>{{ number_format($p->expiring_units) }} units due within 60 days</small><small>{{ number_format($p->expiry_risk) }} estimated unused at expiry</small></td></tr>
@empty<tr><td colspan="6" class="empty-state"><h3>No products match this planning view</h3><p>Select another view to inspect stock and expiry.</p></td></tr>@endforelse
</tbody></table></div>
@include('pages',['list'=>$planning])
<details class="form-block"><summary>How these suggestions are calculated</summary><p class="helper">Uses up to 30 completed Kabul days, with 60% weight on the recent 7-day average and 40% on the observed average. New products use history since their first receipt. The plan assumes {{ max(1,min(90,(int)config('inventory.lead_days',7))) }} days for supply and {{ max(1,min(90,(int)config('inventory.review_days',7))) }} days between reviews, plus a capped variability buffer. Your manual reorder level remains the minimum target.</p><p class="helper">Expected unused stock expiring during that planning period is excluded from estimated cover. Physical stock and accounting are not changed. Sales history does not measure lost sales during stockouts, pending supplier orders, promotions, or clinical needs. Confirm demand, supplier delivery times and shelf life before buying.</p></details>
</section>
