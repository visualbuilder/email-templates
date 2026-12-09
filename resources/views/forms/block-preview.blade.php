@php
    $theme = \Visualbuilder\EmailTemplates\Models\EmailTemplateTheme::query()->where('is_default', true)->first()?->colours ?? [];
    $html = app(\Visualbuilder\EmailTemplates\Layout\EmailLayoutRenderer::class)->withTheme($theme)->renderBlock($type, $data, null);

    // The block HTML holds editor content, so it is shown in a sandboxed iframe (no scripts) rather than inline in the admin page. Blade escapes it into srcdoc.
    $document = '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body style="margin: 0;">'
        .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width: '.(int) config('filament-email-templates.content_width').'px; margin: 0 auto;">'
        .$html
        .'</table></body></html>';
@endphp
{{--
    allow-same-origin without allow-scripts: the content still cannot run scripts, and the page
    can read the frame's height to fit it to the block. Until it loads the frame is 80px, not a
    fixed tall box, so a short block (a logo, a row of links) leaves no empty space under it.
--}}
<iframe
    sandbox="allow-same-origin"
    srcdoc="{{ $document }}"
    title="{{ __('Email block preview') }}"
    loading="lazy"
    x-data="{ fit() { try { $el.style.height = $el.contentDocument.documentElement.scrollHeight + 'px' } catch (error) {} } }"
    x-init="fit()"
    x-on:load="fit()"
    style="display: block; width: 100%; height: 80px; border: 0;"
></iframe>
