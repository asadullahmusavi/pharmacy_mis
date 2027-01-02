@extends('layout',['title'=>'Print identity & settings'])
@section('content')<section><h2>Pharmacy letterhead</h2><p class="helper">Use verified business information only. These settings do not certify legal or regulatory compliance. New sales and purchase receipts preserve the saved details for future reprints.</p>
<form method="post" action="/print-settings">@csrf<div class="fields form-grid-2">
<label>Registered / trading pharmacy name<input name="pharmacy_name" value="{{ old('pharmacy_name',$profile['pharmacy_name']??'') }}" required maxlength="150"></label>
<label>Contact telephone<input name="phone" value="{{ old('phone',$profile['phone']??'') }}" maxlength="50"></label>
<label class="span-all">Business address<textarea name="address" required maxlength="500" rows="3">{{ old('address',$profile['address']??'') }}</textarea></label>
<label>Email<input name="email" type="email" value="{{ old('email',$profile['email']??'') }}" maxlength="150"></label>
<label>Actual license / registration reference (optional)<input name="license" value="{{ old('license',$profile['license']??'') }}" maxlength="100"></label>
<label>Authorized signatory name (optional)<input name="signatory" value="{{ old('signatory',$profile['signatory']??'') }}" maxlength="100"></label>
<label>Receipt footer (optional)<input name="footer" value="{{ old('footer',$profile['footer']??'') }}" maxlength="300"></label>
</div><label class="check"><input name="confirmed" type="checkbox" value="1" required>I confirm that these are accurate business details, not sample or invented registration information.</label>
<label>Your current manager password<input name="actor_password" type="password" required autocomplete="current-password"></label>
<div class="form-actions"><p>A4 portrait, A4 landscape reports, and 80 mm receipts are available.</p><button>Save print identity</button></div></form>
</section><section><h2>Print setup</h2><p>Open a completed sale and choose A4 receipt or 80 mm receipt. Purchases have a separate goods-receipt printout. Finance provides management statements, and verified prescription copies have their own print layout.</p><p>Use the matching paper size, disable browser headers and footers, and review the preview before printing. A thermal printer's driver may override page length. Blank signature lines are provided; the system does not invent a seal or signature.</p></section>@endsection
