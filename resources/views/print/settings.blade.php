@extends('layout',['title'=>'Print identity & settings'])
@section('content')
<div class="quick-links"><a href="/prescription-templates">Prescription template studio — designs, fonts & live preview →</a><a href="/prescriptions">Dispensing copy register</a></div>
<section><h2>Pharmacy letterhead</h2><p class="helper">Use verified business information only. These settings do not certify legal or regulatory compliance. New sales and purchase receipts preserve these details for reprints. Designed prescription pads are managed separately in the Template studio.</p>
<form method="post" action="/print-settings">@csrf<div class="fields form-grid-2">
<label>Registered / trading pharmacy name<input name="pharmacy_name" value="{{ old('pharmacy_name',$profile['pharmacy_name']??'') }}" required maxlength="150"></label>
<label>Contact telephone<input name="phone" value="{{ old('phone',$profile['phone']??'') }}" maxlength="50"></label>
<label class="span-all">Business address<textarea name="address" required maxlength="500" rows="3">{{ old('address',$profile['address']??'') }}</textarea></label>
<label>Email<input name="email" type="email" value="{{ old('email',$profile['email']??'') }}" maxlength="150"></label>
<label>Actual license / registration reference (optional)<input name="license" value="{{ old('license',$profile['license']??'') }}" maxlength="100"></label>
<label>Authorized signatory name (optional)<input name="signatory" value="{{ old('signatory',$profile['signatory']??'') }}" maxlength="100"></label>
<label>Receipt footer (optional)<input name="footer" value="{{ old('footer',$profile['footer']??'') }}" maxlength="300"></label></div>
<label class="check"><input name="confirmed" type="checkbox" value="1" required>I confirm that these are accurate business details, not sample or invented registration information.</label>
<label>Your current manager password<input name="actor_password" type="password" required autocomplete="current-password"></label>
<div class="form-actions"><p>A4 documents and 80 mm cash receipts are available.</p><button>Save print identity</button></div></form>
</section><section><h2>Print setup</h2><p>Use the matching paper size and disable browser headers/footers. Prescription templates support A4 or A5, bilingual headings, a clinical sidebar and optional watermark. Select 100% scale and enable background graphics for colour bands.</p><p>Review the print preview before printing. Blank signature lines are provided; no seal or signature is invented. Verified dispensing copies are not new prescriptions or refill authorizations.</p></section>
@endsection
