<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks;

use Visualbuilder\EmailTemplates\Blocks\Contracts\PlacesOfferedImages;

/**
 * The validation rules of a block's image and alt text keys when a host has images to place.
 * TemplateFormOperations adds the check that the image is one of those offered.
 */
final class OfferedImageRules
{
    /**
     * @return array<string, list<string>>
     */
    public static function for(PlacesOfferedImages $definition, bool $imageRequired = false): array
    {
        $rules = [];

        foreach ($definition->offeredImageFields() as $image => $alt) {
            $rules[$image] = [$imageRequired ? 'required' : 'nullable', 'string'];
            $rules[$alt] = ['nullable', 'string', 'max:150', 'required_with:'.$image, AbstractEmailBlock::PLAIN_TEXT_RULE];
        }

        return $rules;
    }
}
