<?php

declare(strict_types=1);

namespace Visualbuilder\EmailTemplates\Blocks\Contracts;

/**
 * A block type whose image a host may set, but only to an image the host was offered: a file
 * already stored on the block image disk, named in the list passed to
 * TemplateFormOperations::apply(). A host can never point a block at any other file or address.
 *
 * The image and its alt text are still hostLockedFields(): without an offered image they are
 * kept from the replaced block, as before.
 */
interface PlacesOfferedImages
{
    /**
     * Each image data key and the key of its alt text. A repeater item key is written as
     * `items.*.image`.
     *
     * @return array<string, string>
     */
    public function offeredImageFields(): array;

    /**
     * The block is nothing without its image, so a host can add it only with an offered image.
     */
    public function requiresImage(): bool;
}
