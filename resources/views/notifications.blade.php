@extends('layout',['title'=>'Notifications'])
@section('content')
<section class="notification-page"><div class="section-heading"><div><h2>Your notification inbox</h2><p class="helper">{{ $unread }} unread · Private to your account. Open records to review details before acting.</p></div><form method="post" action="/notifications/read-all">@csrf<button class="secondary">Mark all as read</button></form></div>
<div class="notice-tabs"><a href="/notifications?filter=all" @if($filter==='all') aria-current="page" @endif>All</a><a href="/notifications?filter=unread" @if($filter==='unread') aria-current="page" @endif>Unread</a></div>
@forelse($notices as $notice)
<article class="inbox-item {{ !$notice->read_at?'is-unread':'' }}"><div class="notice-avatar"><x-icon name="{{ $notice->category==='expiry'?'clock-3':($notice->category==='stock'?'boxes':'bell') }}"/></div><div class="inbox-content"><b>{{ $notice->title }}</b><p>{{ $notice->body }}</p><time datetime="{{ $notice->created_at }}">{{ \Carbon\Carbon::parse($notice->created_at)->diffForHumans() }}</time><div class="actions"><form method="post" action="/notifications/{{ $notice->id }}/open">@csrf<button class="quiet">Open record</button></form><form method="post" action="/notifications/{{ $notice->id }}/read">@csrf<input type="hidden" name="read" value="{{ $notice->read_at?0:1 }}"><button class="quiet">{{ $notice->read_at?'Mark unread':'Mark read' }}</button></form></div></div>@if(!$notice->read_at)<span class="unread-dot" aria-label="Unread"></span>@endif</article>
@empty<div class="empty-state"><x-icon name="bell"/><h3>You're all caught up</h3><p>No {{ $filter==='unread'?'unread ':'' }}notifications to show.</p></div>@endforelse
@include('pages',['list'=>$notices])<p class="helper">In-app updates refresh while the workspace is open. This is not an emergency or clinical alert service.</p>
</section>
@endsection
