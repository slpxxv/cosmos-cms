@php($level = in_array($section->text('level'), ['h2', 'h3', 'h4'], true) ? $section->text('level') : 'h2')
<{{ $level }} class="cms-heading cms-align-{{ $section->text('align') ?: 'left' }}"{!! $block->editable($section, 'text') !!}>{{ $section->text('text') }}</{{ $level }}>
