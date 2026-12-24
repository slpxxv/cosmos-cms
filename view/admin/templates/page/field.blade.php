@php($value = old($field->name, $value))
<div class="cms-field">
    <label class="cms-field__label @if ($field->isRequired()) required @endif" for="{{ $field->name }}">{{ $field->label }}</label>
    <div class="cms-field__control">
        @if ($field->type === 'toggle')
            <span class="cms-field__switch"><input type="hidden" name="{{ $field->name }}" value="0">
            <input class="cms-switch" type="checkbox" role="switch" id="{{ $field->name }}" name="{{ $field->name }}" value="1" @checked((bool) $value)><span class="cms-switch__text" aria-hidden="true"><i>{{ __('Yes') }}</i><i>{{ __('No') }}</i></span></span>
        @elseif ($field->type === 'textarea')
            <textarea class="input @error($field->name) is-invalid @enderror" id="{{ $field->name }}" name="{{ $field->name }}" rows="3" @readonly($field->readonly)>{{ $value }}</textarea>
        @elseif ($field->type === 'select' || $field->type === 'multiselect')
            <select class="select" id="{{ $field->name }}" name="{{ $field->name }}{{ $field->type === 'multiselect' ? '[]' : '' }}" @multiple($field->type === 'multiselect') @disabled($field->readonly)>
                @if ($field->type === 'select' && ! $field->isRequired())<option value="">—</option>@endif
                @foreach ($field->options as $key => $label)
                    <option value="{{ $key }}" @selected(in_array((string) $key, array_map('strval', (array) $value), true))>{{ $label }}</option>
                @endforeach
            </select>
        @else
            <input class="input @error($field->name) is-invalid @enderror" id="{{ $field->name }}" name="{{ $field->name }}" type="{{ $field->type }}" value="{{ $field->type === 'password' ? '' : $value }}" @readonly($field->readonly)>
        @endif
        @error($field->name)<span class="field__error">{{ $message }}</span>@enderror
        @if ($field->comment)<span class="field__comment">{{ $field->comment }}@if (in_array($field->name, ['meta_title', 'meta_description'], true)) <span data-count="{{ $field->name }}"></span>@endif</span>@endif
    </div>
</div>
