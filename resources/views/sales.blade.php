<div class="table sales-table"><table><thead><tr><th>Bill</th><th>Date & time</th><th>Staff</th><th>Payment</th><th>Total</th></tr></thead><tbody>
@forelse($sales as $sale)
<tr><td><a href="/sales/{{ $sale->id }}">#{{ str_pad($sale->id,5,'0',STR_PAD_LEFT) }}</a></td>
<td>{{ \Carbon\Carbon::parse($sale->sold)->format(request()->is('/')?'M j, H:i':'M j, Y · H:i') }}</td>
<td>{{ $sale->name }}</td><td><span class="tag">Cash</span></td><td><b>{{ number_format($sale->total) }} AFN</b></td></tr>
@empty<tr><td colspan="5">No sales recorded.</td></tr>@endforelse
</tbody></table></div>
