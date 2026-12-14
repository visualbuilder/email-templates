@php
    /*
     * The header or footer of the chosen theme, drawn as it will be around this email's blocks.
     * $part is 'header' or 'footer'; $themeId, $title, $subtitle and $logo come from the form.
     */
    $themeModel = filled($themeId ?? null)
        ? \Visualbuilder\EmailTemplates\Models\EmailTemplateTheme::query()->find($themeId)
        : \Visualbuilder\EmailTemplates\Models\EmailTemplateTheme::query()->where('is_default', true)->first();

    $html = null;
    // A masthead or title block takes its words from the email, so the page says where to change them.
    $usesWords = $themeModel !== null
        && collect($part === 'header' ? $themeModel->header_layout : $themeModel->footer_layout)
            ->contains(fn ($block): bool => in_array($block['type'] ?? null, ['masthead', 'hero_title'], true));

    if ($themeModel !== null) {
        $logo = is_string($logo ?? null) ? $logo : '';
        $frame = \Visualbuilder\EmailTemplates\Models\EmailTemplateTheme::frameBlocks(
            $part === 'header' ? $themeModel->header_layout : null,
            $part === 'footer' ? $themeModel->footer_layout : null,
            ['theme' => $themeModel->colours, 'title' => (string) ($title ?? ''), 'subtitle' => (string) ($subtitle ?? ''), 'logo' => $logo],
            null,
        );
        $html = $part === 'header' ? $frame['headerBlocks'] : $frame['footerBlocks'];

        // Tokens in the theme's blocks (##config.…##, ##user.…##) are filled from the sample models, as the
        // preview and a send fill them. The blocks are still drawn as a form preview (no models above), so
        // an empty title keeps its "Email title" placeholder.
        if (is_string($html) && str_contains($html, '##')) {
            $html = \Visualbuilder\EmailTemplates\Facades\TokenHelper::replace(
                $html,
                \Visualbuilder\EmailTemplates\Models\EmailTemplate::createEmailPreviewData(),
            );
        }
    }

    // Sandboxed like a block preview: the theme's blocks hold editor content. Blade escapes it into srcdoc.
    $document = $html === null ? null : \Visualbuilder\EmailTemplates\Layout\ThemeDesign::previewDocument($themeModel->colours ?? [], $html);
@endphp
<div>
    <p class="fi-sc-text" style="margin-bottom: 0.5rem;">
        {{ $part === 'header' ? __('Header, from the theme') : __('Footer, from the theme') }}
    </p>
    @if($usesWords ?? false)
        <p class="fi-sc-text" style="margin-bottom: 0.5rem;">
            {{ __('The title and subtitle shown here are this email\'s Title and Subtitle fields, above.') }}
        </p>
    @endif
    @if($document !== null)
        <iframe
            sandbox="allow-same-origin"
            srcdoc="{{ $document }}"
            title="{{ $part === 'header' ? __('Theme header preview') : __('Theme footer preview') }}"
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
            style="display: block; width: 100%; height: 80px; border: 0; border-radius: 0.5rem;"
        ></iframe>
    @else
        <p class="fi-sc-text">{{ __('This theme has no :part built from blocks.', ['part' => $part]) }}</p>
    @endif
</div>
