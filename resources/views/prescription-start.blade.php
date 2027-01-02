@extends('layout',['title'=>'Create a prescription copy'])
@section('content')
<div class="row tools"><a href="/prescriptions">← Prescription register</a><a class="btn secondary" href="/prescriptions/examples">Try a filled example</a></div>
<section><h2>Choose the sale</h2><p>This links a copy to medicines already sold. It does not charge the patient again or reduce stock again.</p>
<form method="get" action="/prescriptions/start" class="fields"><label for="bill-search">Find bill number<input type="number" min="1" name="bill" id="bill-search" value="{{ request('bill') }}" placeholder="For example: 3"></label><button type="submit">Find bill</button><a href="/prescriptions/start">Show recent sales</a></form>
@if($sales->isNotEmpty())
<form method="post" action="/prescriptions/start">@csrf
<label for="copy-sale">Sale <select id="copy-sale" name="sale_id" required><option value="">Select one of the latest 100 accessible sales</option>@foreach($sales as $sale)<option value="{{ $sale->id }}" @selected((string)old('sale_id',request('bill'))===(string)$sale->id)>Bill #{{ $sale->id }} · {{ $sale->sold }}{{ isset($existing[$sale->id])?' · Copy already exists — open it':'' }}</option>@endforeach</select></label>
<details class="panel" @if(old('reference') || $errors->has('reference')) open @endif><summary>Add an original reference <span class="helper">Optional — otherwise an internal code is automatic</span></summary><label for="copy-reference">Original prescription reference <small>Optional. Copy its non-identifying reference, or leave blank for an automatic LOCAL-SALE code. Do not use a patient name, phone number or national ID.</small><input id="copy-reference" name="reference" maxlength="80" value="{{ old('reference') }}" placeholder="Leave blank to generate an internal reference"></label></details>
<p><button type="submit">Open prescription form</button></p>
</form>
@else<p class="notice warn">No matching accessible sale with dispensed medicines was found. Check the bill number or record a sale first. A cashier can only use their own sales.</p>@endif
</section>
@endsection
