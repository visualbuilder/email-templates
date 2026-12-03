{{--
    The frame for a theme with its own header or footer block list (EmailTemplateTheme::hasFrameLayout()).
    A missing list falls back to the standard parts for that half. The body is the rendered blocks in
    block mode ($data['blocks']), the classic content otherwise.
--}}
@include('vb-email-templates::email.parts._head')

@if(filled($data['headerBlocks'] ?? null))
@include('vb-email-templates::email.parts._body_open')
{!! $data['headerBlocks'] !!}
@else
@include('vb-email-templates::email.parts._body')

@include('vb-email-templates::email.parts._hero_title')
@endif

@if(array_key_exists('blocks', $data))
{!! $data['blocks'] !!}
@else
@include('vb-email-templates::email.parts._copy_block')
@endif

@if(filled($data['footerBlocks'] ?? null))
{!! $data['footerBlocks'] !!}
@include('vb-email-templates::email.parts._frame_close')
@else
@include('vb-email-templates::email.parts._support_block_standalone')

@include('vb-email-templates::email.parts._footer')
@endif

@include('vb-email-templates::email.parts._unsubscribe')

@include('vb-email-templates::email.parts._closing_tags')
