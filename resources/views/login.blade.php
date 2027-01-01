@extends('layout',['title'=>'Sign in'])
@section('content')
<section class="login">
<div class="brand"><i>+</i> Pharmacy <em>MIS</em></div>
<h1>Welcome back</h1>
<p>Sign in to your pharmacy workspace.</p>
<form method="post">@csrf
<label>Email<input name="email" type="email" autocomplete="username" required autofocus></label>
<label>Password<input name="password" type="password" autocomplete="current-password" required></label>
<button>Sign in <x-icon name="arrow-up-right"/></button>
</form>
<small>Afghanistan &nbsp; · &nbsp; AFN &nbsp; · &nbsp; Asia/Kabul</small></section>
@endsection
