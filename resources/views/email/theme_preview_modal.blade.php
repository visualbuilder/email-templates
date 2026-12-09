@php
    $labels = 'vb-email-templates::email-templates.theme-form-fields-labels.';
    $sizes = [
        'mobile' => ['label' => __($labels.'preview-mobile'), 'width' => 375],
        'tablet' => ['label' => __($labels.'preview-tablet'), 'width' => 768],
        'laptop' => ['label' => __($labels.'preview-laptop'), 'width' => 1280],
    ];
@endphp
<div x-data="{ width: 1280, custom: 900, mode: 'laptop' }">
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
            x-on:click="mode = 'custom'; width = custom"
            x-bind:aria-pressed="mode === 'custom' ? 'true' : 'false'"
            x-bind:class="{ 'fi-active': mode === 'custom' }"
        >
            {{ __($labels.'preview-custom') }}
        </x-filament::button>

        <input
            type="number"
            min="320"
            max="1600"
            x-show="mode === 'custom'"
            x-model.number="custom"
            x-on:input="width = Math.min(1600, Math.max(320, Number(custom) || 320))"
            aria-label="{{ __($labels.'preview-width') }}"
            class="fi-input w-28 rounded-lg border border-gray-300 px-2 py-1 text-sm dark:border-white/20 dark:bg-white/5"
        />
    </div>

    <div class="mt-4 flex justify-center overflow-x-auto">
        <div x-bind:style="'width:' + width + 'px; max-width: none'" style="width: 1280px; max-width: none; flex-shrink: 0;">
            @include('vb-email-templates::email.default_preview', ['data' => $data])
        </div>
    </div>
</div>
