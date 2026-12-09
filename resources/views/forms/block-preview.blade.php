@php
    /*
     * A block drawn as the email will draw it: in the colours and type of the theme chosen on this
     * page, inside the email's own <head>, so its fonts and its narrow-screen rules apply.
     * $this is the Livewire page. A theme page holds the colours being edited; a template page
     * holds the chosen theme's id; anywhere else the default theme is used.
     */
    $state = isset($this) && is_array($this->data ?? null) ? $this->data : [];
    $themeId = $state[config('filament-email-templates.theme_table_name').'_id'] ?? null;

    if (is_array($state['colours'] ?? null)) {
        $theme = $state['colours'];
    } else {
        $themes = \Visualbuilder\EmailTemplates\Models\EmailTemplateTheme::query();
        $theme = (filled($themeId) ? $themes->find($themeId) : null)?->colours
            ?? $themes->where('is_default', true)->first()?->colours
            ?? [];
    }

    $html = app(\Visualbuilder\EmailTemplates\Layout\EmailLayoutRenderer::class)->withTheme($theme)->renderBlock($type, $data, null);

    // The block HTML holds editor content, so it is shown in a sandboxed iframe (no scripts) rather than inline in the admin page. Blade escapes it into srcdoc.
    $document = \Visualbuilder\EmailTemplates\Layout\ThemeDesign::previewDocument($theme, $html);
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
        resize: null,
        mutation: null,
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
            this.resize?.disconnect()

            try {
                this.resize = new ResizeObserver(() => this.fit())
                this.resize.observe($el.contentDocument.body)
            } catch (error) {}
        },
        init() {
            this.watch()
            this.mutation = new MutationObserver(() => this.fit())
            this.mutation.observe($el, { attributes: true, attributeFilter: ['style'] })
        },
        destroy() {
            this.resize?.disconnect()
            this.mutation?.disconnect()
        },
    }"
    x-on:load="watch()"
    style="display: block; width: 100%; height: 80px; border: 0;"
></iframe>
