@php
    $labels = 'vb-email-templates::email-templates.theme-form-fields-labels.';
    $sizes = [
        'mobile' => ['label' => __($labels.'preview-mobile'), 'width' => 375],
        'tablet' => ['label' => __($labels.'preview-tablet'), 'width' => 768],
        'laptop' => ['label' => __($labels.'preview-laptop'), 'width' => 1280],
    ];
    $active = "'background-color: var(--primary-600); border-color: var(--primary-600); color: #fff;'";
@endphp
@if ($data === null)
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('No email template found') }}</p>
@else
{{-- min is the narrowest width the whole email fits in. It is measured when the preview opens,
     so no size, preset or custom, can cut the email off. --}}
<div
    class="relative"
    x-data="{
        width: 1280,
        custom: 900,
        mode: 'laptop',
        min: 320,
        clamp(value) { return Math.min(1600, Math.max(this.min, Number(value) || this.min)) },
        // Lays the same email out in a hidden 320px frame and reads how wide it really is. Scripts
        // stay blocked there: allow-same-origin only lets this page read the frame's width.
        measure() {
            const preview = this.$root.querySelector('iframe[srcdoc]')
            if (! preview) { return }
            const probe = document.createElement('iframe')
            probe.setAttribute('sandbox', 'allow-same-origin')
            probe.setAttribute('aria-hidden', 'true')
            probe.tabIndex = -1
            probe.style.cssText = 'position: absolute; width: 320px; height: 10px; visibility: hidden; border: 0;'
            probe.addEventListener('load', () => {
                const measured = probe.contentDocument?.documentElement?.scrollWidth ?? 0
                probe.remove()
                if (measured > 0) {
                    this.min = Math.min(1600, Math.max(320, measured))
                    this.width = this.clamp(this.width)
                }
            })
            probe.srcdoc = preview.srcdoc
            this.$root.appendChild(probe)
        },
    }"
    x-init="$nextTick(() => measure())"
>
    {{-- The grey works on a light and a dark panel. --}}
    <div class="flex flex-wrap items-center gap-2" style="padding-bottom: 1rem; border-bottom: 1px solid rgb(128 128 128 / 0.35);">
        @foreach ($sizes as $mode => $size)
            <x-filament::button
                size="sm"
                color="gray"
                :outlined="true"
                x-on:click="mode = '{{ $mode }}'; width = clamp({{ $size['width'] }})"
                x-bind:aria-pressed="mode === '{{ $mode }}' ? 'true' : 'false'"
                x-bind:style="mode === '{{ $mode }}' ? {!! $active !!} : ''"
            >
                {{ $size['label'] }}
            </x-filament::button>
        @endforeach

        <x-filament::button
            size="sm"
            color="gray"
            :outlined="true"
            x-on:click="mode = 'custom'; width = clamp(custom)"
            x-bind:aria-pressed="mode === 'custom' ? 'true' : 'false'"
            x-bind:style="mode === 'custom' ? {!! $active !!} : ''"
        >
            {{ __($labels.'preview-custom') }}
        </x-filament::button>

        <x-filament::input.wrapper class="w-28" x-show="mode === 'custom'">
            <x-filament::input
                type="number"
                x-bind:min="min"
                max="1600"
                x-model.number="custom"
                x-on:input="width = clamp(custom)"
                aria-label="{{ __($labels.'preview-width') }}"
            />
        </x-filament::input.wrapper>

        <span class="text-sm text-gray-600 dark:text-gray-300" x-text="width + ' px'"></span>
    </div>

    <div class="mt-4 flex overflow-x-auto">
        <div class="mx-auto shrink-0" x-bind:style="'width:' + width + 'px; max-width: none; box-sizing: content-box; border: 1px solid rgb(128 128 128 / 0.5); border-radius: 0.5rem; overflow: hidden;'" style="width: 1280px; max-width: none; box-sizing: content-box; border: 1px solid rgb(128 128 128 / 0.5); border-radius: 0.5rem; overflow: hidden;">
            @include('vb-email-templates::email.default_preview', ['data' => $data])
        </div>
    </div>
</div>
@endif
