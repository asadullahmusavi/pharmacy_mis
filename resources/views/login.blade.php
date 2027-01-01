@extends('layout',['title'=>'Sign in'])
@section('content')
<section class="login">
<x-brand/>
<h1>Welcome back</h1>
<p>Sign in to your pharmacy workspace.</p>
<form method="post">@csrf
<label>Email<input name="email" type="email" autocomplete="username" required autofocus></label>
<label for="password">Password</label>
<div class="password"><input id="password" name="password" type="password" autocomplete="current-password" required>
<button class="quiet" aria-label="Show password" type="button" id="reveal"><x-icon name="eye"/><x-icon name="eye-off"/></button></div>
<button type="submit">Sign in <x-icon name="arrow-right"/></button>
</form>
<small>Afghanistan &nbsp; · &nbsp; AFN &nbsp; · &nbsp; Asia/Kabul</small></section>
@endsection
