<div class="cms-text cms-align-{{ $section->text('align') ?: 'left' }}"{!! $block->editable($section, 'content') !!}>{!! $block->content($section->text('content')) !!}</div>
