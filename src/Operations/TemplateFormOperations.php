<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Operations;

use Closure;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Visualbuilder\EmailTemplates\Blocks\AbstractEmailBlock;
use Visualbuilder\EmailTemplates\Blocks\Contracts\EmailBlockDefinition;
use Visualbuilder\EmailTemplates\Blocks\Contracts\PlacesOfferedImages;
use Visualbuilder\EmailTemplates\Blocks\Contracts\ProvidesDataRules;
use Visualbuilder\EmailTemplates\Blocks\EmailBlockRegistry;
use Visualbuilder\EmailTemplates\Blocks\OfferedImageRules;

/**
 * Changes to a template form's state, for a host that writes them without the form: set the
 * subject, preheader, title or subtitle; add, replace, move or remove a body block by position.
 *
 * It works on the form state only and saves nothing. The host puts the returned state into its
 * form, and the person saves as usual. Block data is validated with the block's own
 * ProvidesDataRules rules, because the form's rules exist only as Filament components.
 *
 * A host cannot set an image, with one exception: apply() takes a list of offered images,
 * paths of files already on the block image disk, and a block that PlacesOfferedImages may be
 * given one of those. Anything else in an image key is refused.
 */
final class TemplateFormOperations
{
    /** @var list<string> The form state keys apply() reads and may change. */
    public const STATE_KEYS = ['subject', 'preheader', 'title', 'subtitle', 'layout', 'use_layout'];

    /**
     * Rules of the fields set_field can set. `title` is 50, the width of its column, although
     * the form allows more.
     *
     * @var array<string, list<string>>
     */
    private const FIELD_RULES = [
        'subject' => ['required', 'string', 'max:191', AbstractEmailBlock::PLAIN_TEXT_RULE],
        'preheader' => ['nullable', 'string', 'max:191', AbstractEmailBlock::PLAIN_TEXT_RULE],
        'title' => ['nullable', 'string', 'max:50', AbstractEmailBlock::PLAIN_TEXT_RULE],
        'subtitle' => ['nullable', 'string', 'max:191', AbstractEmailBlock::PLAIN_TEXT_RULE],
    ];

    /** @var array<string, string> */
    private const MESSAGES = [
        'not_regex' => 'The :attribute field contains HTML that is not allowed here.',
    ];

    public function __construct(
        private EmailBlockRegistry $registry,
        private Factory $validator,
    ) {}

    /**
     * Operations apply in order; each position is 1-based and refers to the block list as the
     * earlier operations left it.
     *
     * @param  array<string, mixed>  $state  Form state; reads subject, preheader, title, subtitle, layout, use_layout.
     * @param  list<array<string, mixed>>  $operations
     * @param  list<string>  $offeredImages  Paths on the block image disk a block's image may be set to.
     *
     * @throws InvalidTemplateOperation on the first invalid operation; nothing is applied.
     */
    public function apply(array $state, array $operations, array $offeredImages = []): TemplateOperationResult
    {
        $previous = [];

        foreach (self::STATE_KEYS as $key) {
            $previous[$key] = $state[$key] ?? null;
        }

        $offeredImages = array_values(array_filter($offeredImages, fn (mixed $path): bool => is_string($path) && $path !== ''));
        $working = $state;
        $descriptions = [];

        foreach (array_values($operations) as $index => $operation) {
            $number = $index + 1;
            $operation = is_array($operation) ? $operation : [];
            $op = is_string($operation['op'] ?? null) ? $operation['op'] : '';

            $descriptions[] = match ($op) {
                'set_field' => $this->setField($working, $operation, $number),
                'add_block' => $this->addBlock($working, $operation, $number, $offeredImages),
                'replace_block' => $this->replaceBlock($working, $operation, $number, $offeredImages),
                'move_block' => $this->moveBlock($working, $operation, $number),
                'remove_block' => $this->removeBlock($working, $operation, $number),
                default => throw InvalidTemplateOperation::forOperation($number, "Unknown operation \"{$op}\"."),
            };
        }

        return new TemplateOperationResult($working, $previous, $descriptions);
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $operation
     */
    private function setField(array &$state, array $operation, int $number): string
    {
        $field = is_string($operation['field'] ?? null) ? $operation['field'] : '';

        if (! isset(self::FIELD_RULES[$field])) {
            throw InvalidTemplateOperation::forOperation($number, "Field \"{$field}\" cannot be set.");
        }

        $value = $operation['value'] ?? null;

        $this->validate(['value' => $value], ['value' => self::FIELD_RULES[$field]], $number);

        $state[$field] = $value;

        return "Set {$field} to \"".Str::limit((string) $value, 60).'"';
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $operation
     * @param  list<string>  $offeredImages
     */
    private function addBlock(array &$state, array $operation, int $number, array $offeredImages): string
    {
        $layout = $this->layout($state);
        $max = count($layout) + 1;
        $position = $this->integer($operation['position'] ?? null);

        if ($position === null || $position < 1 || $position > $max) {
            throw InvalidTemplateOperation::forOperation($number, 'Position '.$this->shown($operation['position'] ?? null)." is outside 1 to {$max}.");
        }

        $definition = $this->editableBlock($operation['type'] ?? null, $number, $offeredImages);
        $data = $this->blockData($definition, $operation['data'] ?? [], $number, $offeredImages);

        $this->putLayout($state, $this->insert($layout, $position, ['type' => $definition->name(), 'data' => $data]));

        return "Add block {$position}, {$definition->label()}";
    }

    /**
     * The new block always gets a new key, so the form mounts it afresh: an open editor would
     * otherwise keep showing the replaced block's text.
     *
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $operation
     * @param  list<string>  $offeredImages
     */
    private function replaceBlock(array &$state, array $operation, int $number, array $offeredImages): string
    {
        $layout = $this->layout($state);
        $position = $this->existingPosition($operation['position'] ?? null, $layout, $number);

        $old = array_values($layout)[$position - 1];
        $oldData = is_array($old) && is_array($old['data'] ?? null) ? $old['data'] : [];
        $sameType = is_array($old) && ($old['type'] ?? null) === ($operation['type'] ?? null);

        // A replaced block of the same type keeps its image, so it needs no offered one.
        $definition = $this->editableBlock($operation['type'] ?? null, $number, $offeredImages, hasImage: $sameType && $this->hasImage($oldData));
        $data = $this->blockData($definition, $operation['data'] ?? [], $number, $offeredImages, imageKept: $sameType && $this->hasImage($oldData));

        if (array_key_exists('band', $oldData)) {
            $data['band'] = $oldData['band'];
        }

        if ($sameType) {
            $data = $this->keepLockedFields($definition, $data, $oldData);
            $data = $this->keepDecorativeTicks($data, $oldData);
        }

        $layout = $this->without($layout, $position);

        $this->putLayout($state, $this->insert($layout, $position, ['type' => $definition->name(), 'data' => $data]));

        return "Replace block {$position}, {$definition->label()}";
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $operation
     */
    private function moveBlock(array &$state, array $operation, int $number): string
    {
        $layout = $this->layout($state);
        $from = $this->existingPosition($operation['from'] ?? null, $layout, $number);
        $to = $this->existingPosition($operation['to'] ?? null, $layout, $number);

        $key = array_keys($layout)[$from - 1];
        $block = $layout[$key];

        $this->putLayout($state, $this->insert($this->without($layout, $from), $to, $block, $key));

        return "Move block {$from} to position {$to}";
    }

    /**
     * @param  array<string, mixed>  $state
     * @param  array<string, mixed>  $operation
     */
    private function removeBlock(array &$state, array $operation, int $number): string
    {
        $layout = $this->layout($state);
        $position = $this->existingPosition($operation['position'] ?? null, $layout, $number);

        // The form's Builder has minItems(1).
        if (count($layout) === 1) {
            throw InvalidTemplateOperation::forOperation($number, 'The template needs at least one block.');
        }

        $removed = array_values($layout)[$position - 1];
        $type = is_array($removed) && is_string($removed['type'] ?? null) ? $removed['type'] : '';
        $label = $this->registry->get($type)?->label() ?? $type;

        $this->putLayout($state, $this->without($layout, $position));

        return "Remove block {$position}, {$label}";
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<int|string, mixed>
     */
    private function layout(array $state): array
    {
        return is_array($state['layout'] ?? null) ? $state['layout'] : [];
    }

    /**
     * The layout is only saved while the form's "Build the body from blocks" switch is on.
     *
     * @param  array<string, mixed>  $state
     * @param  array<int|string, mixed>  $layout
     */
    private function putLayout(array &$state, array $layout): void
    {
        $state['layout'] = $layout;
        $state['use_layout'] = true;
    }

    /**
     * @param  array<int|string, mixed>  $layout
     * @return array<int|string, mixed>
     */
    private function insert(array $layout, int $position, mixed $block, int|string|null $key = null): array
    {
        $keys = array_keys($layout);
        $blocks = array_values($layout);

        array_splice($keys, $position - 1, 0, [$key ?? (string) Str::uuid()]);
        array_splice($blocks, $position - 1, 0, [$block]);

        return array_combine($keys, $blocks);
    }

    /**
     * @param  array<int|string, mixed>  $layout
     * @return array<int|string, mixed>
     */
    private function without(array $layout, int $position): array
    {
        unset($layout[array_keys($layout)[$position - 1]]);

        return $layout;
    }

    /**
     * @param  array<int|string, mixed>  $layout
     */
    private function existingPosition(mixed $value, array $layout, int $number): int
    {
        $position = $this->integer($value);

        if ($position === null || $position < 1 || $position > count($layout)) {
            throw InvalidTemplateOperation::forOperation($number, 'There is no block '.$this->shown($value).'.');
        }

        return $position;
    }

    private function integer(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && preg_match('/^\d+$/', $value) === 1 ? (int) $value : null;
    }

    private function shown(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param  list<string>  $offeredImages
     */
    private function editableBlock(mixed $type, int $number, array $offeredImages, bool $hasImage = false): EmailBlockDefinition&ProvidesDataRules
    {
        $type = is_string($type) ? $type : '';
        $definition = $this->registry->body()[$type] ?? null;

        $needsAnImage = $definition instanceof PlacesOfferedImages && $definition->requiresImage() && $offeredImages === [] && ! $hasImage;

        if (! $definition instanceof ProvidesDataRules || $needsAnImage) {
            throw InvalidTemplateOperation::forOperation($number, "Block type \"{$type}\" cannot be added or replaced.");
        }

        return $definition;
    }

    /**
     * The operation's data, validated and reduced to the keys the block's rules name. A locked
     * key is dropped first, and each repeater list is keyed by UUID as the form keeps it.
     *
     * With offered images, an image key may name one of them and its alt text comes with it;
     * the image is stored as the form's file upload keeps it, keyed by UUID.
     *
     * @param  list<string>  $offeredImages
     * @param  bool  $imageKept  The block replaces one of its type that has an image, which it keeps when none is given.
     * @return array<string, mixed>
     */
    private function blockData(EmailBlockDefinition&ProvidesDataRules $definition, mixed $data, int $number, array $offeredImages = [], bool $imageKept = false): array
    {
        $data = is_array($data) ? $data : [];
        $rules = $definition->dataRules();
        $imageFields = $offeredImages !== [] && $definition instanceof PlacesOfferedImages ? $definition->offeredImageFields() : [];

        if ($imageFields !== []) {
            $offered = function (string $attribute, mixed $value, Closure $fail) use ($offeredImages): void {
                if (! in_array($value, $offeredImages, true)) {
                    $fail('The :attribute field must be the path of one of the offered images.');
                }
            };

            foreach (OfferedImageRules::for($definition, $definition->requiresImage() && ! $imageKept) as $key => $keyRules) {
                $rules[$key] = isset($imageFields[$key]) ? [...$keyRules, $offered] : $keyRules;
            }
        }

        $repeaters = $definition->repeaterFields();
        $ruleKeys = array_keys($rules);

        $topLevelKeys = array_values(array_filter($ruleKeys, fn (string $key): bool => ! str_contains($key, '.')));
        $data = Arr::only($data, $topLevelKeys);

        foreach ($repeaters as $field) {
            if (! is_array($data[$field] ?? null)) {
                continue;
            }

            $itemKeys = collect($ruleKeys)
                ->filter(fn (string $key): bool => str_starts_with($key, "{$field}.*."))
                ->map(fn (string $key): string => Str::after($key, "{$field}.*."))
                ->all();

            $data[$field] = array_map(
                fn (mixed $item): mixed => is_array($item) ? Arr::only($item, $itemKeys) : $item,
                array_values($data[$field]),
            );
        }

        $this->validate($data, $rules, $number);

        $data = $this->storeImages($data, $imageFields);

        foreach ($repeaters as $field) {
            if (is_array($data[$field] ?? null)) {
                $data[$field] = collect($data[$field])
                    ->mapWithKeys(fn (mixed $item): array => [(string) Str::uuid() => $item])
                    ->all();
            }
        }

        return $data;
    }

    /**
     * Each offered image as the form's file upload keeps a stored file, keyed by UUID. A block or
     * item given no image loses its alt text too, so a same-type replace keeps the old pair.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $imageFields
     * @return array<string, mixed>
     */
    private function storeImages(array $data, array $imageFields): array
    {
        $store = function (array $values, string $image, string $alt): array {
            if (is_string($values[$image] ?? null) && $values[$image] !== '') {
                $values[$image] = [(string) Str::uuid() => $values[$image]];
            } else {
                unset($values[$image], $values[$alt]);
            }

            return $values;
        };

        foreach ($imageFields as $image => $alt) {
            if (! str_contains($image, '.*.')) {
                $data = $store($data, $image, $alt);

                continue;
            }

            [$field, $imageKey] = explode('.*.', $image, 2);
            $altKey = Str::after($alt, '.*.');

            if (is_array($data[$field] ?? null)) {
                $data[$field] = array_map(
                    fn (mixed $item): mixed => is_array($item) ? $store($item, $imageKey, $altKey) : $item,
                    $data[$field],
                );
            }
        }

        return $data;
    }

    /**
     * Whether a block's data holds an image in any of its top-level image keys.
     *
     * @param  array<string, mixed>  $data
     */
    private function hasImage(array $data): bool
    {
        return filled($data['image'] ?? null);
    }

    /**
     * The values a host cannot set, copied from the replaced block of the same type: a top-level
     * key as it is, and a repeater item key from the old item in the same place. A value the
     * host was allowed to set, an offered image and its alt text, is not overwritten.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $oldData
     * @return array<string, mixed>
     */
    private function keepLockedFields(ProvidesDataRules $definition, array $data, array $oldData): array
    {
        foreach ($definition->hostLockedFields() as $locked) {
            if (! str_contains($locked, '.*.')) {
                if (array_key_exists($locked, $oldData) && blank($data[$locked] ?? null)) {
                    $data[$locked] = $oldData[$locked];
                }

                continue;
            }

            [$field, $itemKey] = explode('.*.', $locked, 2);

            if (! is_array($data[$field] ?? null) || ! is_array($oldData[$field] ?? null)) {
                continue;
            }

            $oldItems = array_values($oldData[$field]);

            foreach (array_keys($data[$field]) as $index => $key) {
                $oldItem = $oldItems[$index] ?? null;

                if (is_array($data[$field][$key]) && is_array($oldItem) && array_key_exists($itemKey, $oldItem) && blank($data[$field][$key][$itemKey] ?? null)) {
                    $data[$field][$key][$itemKey] = $oldItem[$itemKey];
                }
            }
        }

        return $data;
    }

    /**
     * A decorative tick stays with the image it was set on: kept when a replace keeps the
     * old image, dropped when the host placed a new one (whose alt text is then required).
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $oldData
     * @return array<string, mixed>
     */
    private function keepDecorativeTicks(array $data, array $oldData): array
    {
        foreach ($oldData as $key => $value) {
            if (! is_string($key) || ! str_ends_with($key, '_decorative') || $value !== true) {
                continue;
            }

            $image = Str::beforeLast($key, '_decorative');

            if (filled($data[$image] ?? null) && $data[$image] === ($oldData[$image] ?? null)) {
                $data[$key] = true;
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, list<string>>  $rules
     */
    private function validate(array $data, array $rules, int $number): void
    {
        $validator = $this->validator->make($data, $rules, self::MESSAGES);

        if ($validator->fails()) {
            $errors = $validator->errors();
            $key = (string) $errors->keys()[0];

            throw InvalidTemplateOperation::forOperation($number, "{$key}: {$errors->first($key)}");
        }
    }
}
