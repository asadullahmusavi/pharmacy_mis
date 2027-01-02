@extends('print.layout',['documentTitle'=>'Sales receipt #'.$sale->id,'documentType'=>'SALES RECEIPT','reference'=>'SAL-'.str_pad($sale->id,6,'0',STR_PAD_LEFT),'backUrl'=>'/sales/'.$sale->id])
@section('document')
<div class="document-meta"><div><small>Sale date</small><b>{{ $sale->sold }}</b></div><div><small>Served by</small><b>{{ $sale->staff }}</b></div><div><small>Payment</small><b>Paid · Cash</b></div></div>
<table class="document-table"><thead><tr><th>Item / batch</th><th class="number">Qty</th><th class="number">Unit AFN</th><th class="number">Total AFN</th></tr></thead><tbody>
@foreach($lines as $line)<tr><td><b>{{ $line->name }}</b><small>{{ $line->unit }} · Lot {{ $line->lot }} · Expiry {{ $line->expiry }}</small></td><td class="number">{{ number_format($line->qty) }}</td><td class="number">{{ number_format($line->price) }}</td><td class="number">{{ number_format($line->qty*$line->price) }}</td></tr>@endforeach
</tbody></table>
<div class="document-totals"><div class="grand"><span>Sale total</span><b>{{ number_format($sale->total) }} AFN</b></div><div><span>Cash received</span><b>{{ number_format($sale->paid) }} AFN</b></div><div><span>Change returned</span><b>{{ number_format($sale->paid-$sale->total) }} AFN</b></div><div><span>Outstanding</span><b>0 AFN</b></div></div>
<div class="signature-grid"><div>Prepared by: {{ $sale->staff }}<span>Signature</span></div><div>{{ $profile['signatory']??'Authorized by' }}<span>Signature / pharmacy stamp, where applicable</span></div></div>
<p class="document-note">This cash receipt records the sale only. It is not a new prescription or a refill authorization.</p>
@endsection
