<button type="button" data-open="{{ $id }}" class="{{ $style ?? 'secondary' }}">{{ $action }}</button>
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if(old('_dialog')===$id) data-reopen data-previous="{{ json_encode(collect(old())->except(['_token','_dialog'])) }}" @endif>
<div class="row"><h2 id="{{ $id }}-title">{{ $heading }}</h2>
<button class="quiet" type="button" data-close aria-label="Close"><x-icon name="x"/></button></div>
@if(old('_dialog')===$id && $errors->any())<p class="notice bad" role="alert">{{ $errors->first() }}</p>@endif
{{ $slot }}
</dialog>
