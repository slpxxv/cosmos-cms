@php($page = (int) $block->getData('page_id'))
@php($sections = $block->getSections())
<section class="form-panel" id="sections">
    <h2 class="form-panel__head">{{ __('Sections') }}</h2>
    <div class="form-panel__body">
        <form method="get" action="{{ route('admin.cms-sections.create', $page) }}" class="grid__toolbar">
            <select class="select" name="type" aria-label="{{ __('Section type') }}">
                @foreach ($block->getTypes() as $code => $type)
                    <option value="{{ $code }}">{{ $type->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn">{{ __('Add section') }}</button>
        </form>
        <div class="grid__scroll">
        <table class="table">
            <thead>
                <tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Anchor') }}</th><th>{{ __('Status') }}</th><th class="table__th--right">{{ __('Actions') }}</th></tr>
            </thead>
            <tbody>
            @forelse ($sections as $section)
                <tr>
                    <td>@if ($block->isKnown($section))<a href="{{ route('admin.cms-sections.edit', [$page, $section->id()]) }}"><strong>{{ $section->name() }}</strong></a>@else<strong>{{ $section->name() }}</strong>@endif</td>
                    <td>{{ $block->typeLabel($section) }}@unless ($block->isKnown($section)) <span class="muted">({{ __('its module is disabled') }})</span>@endunless</td>
                    <td><code>#{{ $section->anchor() }}</code></td>
                    <td><span class="badge {{ $section->isActive() ? 'badge--ok' : 'badge--off' }}">{{ $section->isActive() ? __('Visible') : __('Hidden') }}</span></td>
                    <td class="table__td--right">
                        <form method="post" action="{{ route('admin.cms-sections.move', [$page, $section->id(), 'up']) }}" class="btn-form">@csrf<button class="btn btn--small" aria-label="{{ __('Move :name up', ['name' => $section->name()]) }}" @disabled($loop->first)>↑</button></form>
                        <form method="post" action="{{ route('admin.cms-sections.move', [$page, $section->id(), 'down']) }}" class="btn-form">@csrf<button class="btn btn--small" aria-label="{{ __('Move :name down', ['name' => $section->name()]) }}" @disabled($loop->last)>↓</button></form>
                        <form method="post" action="{{ route('admin.cms-sections.toggle', [$page, $section->id()]) }}" class="btn-form">@csrf<button class="btn btn--small">{{ $section->isActive() ? __('Hide') : __('Show') }}</button></form>
                    </td>
                </tr>
            @empty
                <tr><td class="table__empty" colspan="5">{{ __('This page has no sections yet.') }}</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
    </div>
</section>
