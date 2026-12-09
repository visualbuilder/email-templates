
@php
    if (isset($data['colours'])) {
        $data['theme'] = $data['colours'];
    } elseif (isset($this) && isset($this->data['colours'])) {
        $data['theme'] = $this->data['colours'];
    }
@endphp

@php
    // $this is the Livewire page, so the preview shows the unsaved header and footer lists.
    // The sample models fill tokens in those lists (##config.…##, ##user.…##), as a send does.
    $frame = \Visualbuilder\EmailTemplates\Models\EmailTemplateTheme::frameBlocks(
        isset($this) ? ($this->data['header_layout'] ?? null) : null,
        isset($this) ? ($this->data['footer_layout'] ?? null) : null,
        $data,
        \Visualbuilder\EmailTemplates\Models\EmailTemplate::createEmailPreviewData(),
    );

    // The preview holds editor content (rich text blocks are output raw), so it is built into a
    // string and shown in a sandboxed iframe (no scripts, opaque origin) rather than inline in the
    // admin page. Blade escapes it into srcdoc.
    ob_start();
@endphp

<div style="background-color: {{$data['theme']["body_bg_color"]}};">

@if(filled($frame['headerBlocks']))
@include('vb-email-templates::email.parts._body_open')
{!! $frame['headerBlocks'] !!}
@else
@include('vb-email-templates::email.parts._body')

@include('vb-email-templates::email.parts._hero_title')
@endif

@include('vb-email-templates::email.parts._content')

@if(filled($frame['footerBlocks']))
{!! $frame['footerBlocks'] !!}
@include('vb-email-templates::email.parts._frame_close')
@else
@include('vb-email-templates::email.parts._support_block')

@include('vb-email-templates::email.parts._footer')
@endif

</div>

@php
    $document = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin: 0;">'.ob_get_clean().'</body></html>';
@endphp
<iframe
    sandbox
    srcdoc="{{ $document }}"
    title="{{ __('Email theme preview') }}"
    style="display: block; {{ $frameAttributes ?? 'width: 100%; height: 900px;' }} border: 0;"
></iframe>
