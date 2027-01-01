@if($list->hasPages())
<div class="row">
@if($list->previousPageUrl())<a href="{{ $list->previousPageUrl() }}">← Previous</a>@endif
Page {{ $list->currentPage() }} of {{ $list->lastPage() }}
@if($list->nextPageUrl())<a href="{{ $list->nextPageUrl() }}">Next →</a>@endif
</div>
@endif
