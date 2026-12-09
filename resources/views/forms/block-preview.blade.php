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

    A Livewire update morphs the style attribute back to that 80px without reloading the frame,
    so the height is put back whenever the attribute changes, and whenever the content itself
    changes size (a late image, a tab becoming visible).
--}}
<iframe
    sandbox="allow-same-origin"
    srcdoc="{{ $document }}"
    title="{{ __('Email block preview') }}"
    loading="lazy"
    x-data="{
        fit() {
            try {
                const height = Math.ceil($el.contentDocument.body.scrollHeight)

                if (height > 0 && $el.style.height !== height + 'px') {
                    $el.style.height = height + 'px'
                }
            } catch (error) {}
        },
        watch() {
            this.fit()

            try {
                new ResizeObserver(() => this.fit()).observe($el.contentDocument.body)
            } catch (error) {}
        },
    }"
    x-init="watch(); new MutationObserver(() => fit()).observe($el, { attributes: true, attributeFilter: ['style'] })"
    x-on:load="watch()"
    style="display: block; width: 100%; height: 80px; border: 0;"
></iframe>
