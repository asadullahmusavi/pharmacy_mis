<small class="field-error" id="rx-error-{{ str_replace('.', '-', $field) }}" data-rx-error-for="{{ $field }}" @if(!$rxErrors->has($field)) hidden @endif>{{ $rxErrors->first($field) }}</small>
