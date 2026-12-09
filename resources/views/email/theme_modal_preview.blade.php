@php
    $labels = 'vb-email-templates::email-templates.theme-form-fields-labels.';
    $sizes = [
        'mobile' => ['label' => __($labels.'preview-mobile'), 'width' => 375],
        'tablet' => ['label' => __($labels.'preview-tablet'), 'width' => 768],
        'laptop' => ['label' => __($labels.'preview-laptop'), 'width' => 1280],
    ];
@endphp
@if ($data === null)
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('No email template found') }}</p>
@else
<div x-data="{ width: 1280, custom: 900, mode: 'laptop', clamp(value) { return Math.min(1600, Math.max(320, Number(value) || 320)) } }">
    <div class="flex flex-wrap items-center gap-2">
        @foreach ($sizes as $mode => $size)
            <x-filament::button
                size="sm"
                color="gray"
                :outlined="true"
                x-on:click="mode = '{{ $mode }}'; width = {{ $size['width'] }}"
                x-bind:aria-pressed="mode === '{{ $mode }}' ? 'true' : 'false'"
                x-bind:class="{ 'fi-active': mode === '{{ $mode }}' }"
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
            x-bind:class="{ 'fi-active': mode === 'custom' }"
        >
            {{ __($labels.'preview-custom') }}
        </x-filament::button>

        <x-filament::input.wrapper class="w-28" x-show="mode === 'custom'">
            <x-filament::input
                type="number"
                min="320"
                max="1600"
                x-model.number="custom"
                x-on:input="width = clamp(custom)"
                aria-label="{{ __($labels.'preview-width') }}"
            />
        </x-filament::input.wrapper>
    </div>

    <div class="mt-4 flex overflow-x-auto">
        <div class="mx-auto shrink-0" x-bind:style="'width:' + width + 'px; max-width: none'" style="width: 1280px; max-width: none;">
            @include('vb-email-templates::email.default_preview', ['data' => $data])
        </div>
    </div>
</div>
@endif
