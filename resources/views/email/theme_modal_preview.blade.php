@php
    $labels = 'vb-email-templates::email-templates.theme-form-fields-labels.';
    $sizes = [
        'mobile' => ['label' => __($labels.'preview-mobile'), 'width' => 375],
        'tablet' => ['label' => __($labels.'preview-tablet'), 'width' => 768],
        'desktop' => ['label' => __($labels.'preview-desktop'), 'width' => 1280],
    ];
    $active = "'background-color: var(--primary-600); border-color: var(--primary-600); color: #fff;'";
    $frame = 'max-width: none; height: calc(100vh - 15rem); min-height: 20rem; box-sizing: content-box; border: 1px solid rgb(128 128 128 / 0.5); border-radius: 0.5rem; overflow: hidden;';
@endphp
@if ($data === null)
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('No email template found') }}</p>
@else
{{-- An email wider than the chosen size scrolls sideways inside the frame, as it does in a mail app
     that does not shrink it. --}}
<div x-data="{ width: 1280, mode: 'desktop', choose(mode, width) { this.mode = mode; this.width = width } }">
    {{-- The grey works on a light and a dark panel. --}}
    <div class="flex flex-wrap items-center gap-2" style="justify-content: center; padding-bottom: 1rem; border-bottom: 1px solid rgb(128 128 128 / 0.35);">
        @foreach ($sizes as $mode => $size)
            <x-filament::button
                size="sm"
                color="gray"
                :outlined="true"
                x-on:click="choose('{{ $mode }}', {{ $size['width'] }})"
                x-bind:aria-pressed="mode === '{{ $mode }}' ? 'true' : 'false'"
                x-bind:style="mode === '{{ $mode }}' ? {!! $active !!} : ''"
            >
                {{ $size['label'] }}
            </x-filament::button>
        @endforeach
    </div>

    {{-- The frame is as tall as the slide-over allows and the email scrolls inside it, so the size
         buttons stay in view. The rule overrides the fixed height the preview view gives its frame. --}}
    <style>.vb-theme-preview-frame > iframe[srcdoc] { height: 100% !important; }</style>

    <div class="flex" style="margin-top: 1rem; overflow-x: auto;">
        <div class="vb-theme-preview-frame mx-auto shrink-0" x-bind:style="'width:' + width + 'px; {{ $frame }}'" style="width: 1280px; {{ $frame }}">
            @include('vb-email-templates::email.default_preview', ['data' => $data])
        </div>
    </div>
</div>
@endif
