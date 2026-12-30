<?php

declare(strict_types=1);

namespace App\Domain\Port\Media;

use App\Domain\Exception\Media\InvalidMediaException;
use App\Domain\ValueObject\Media\MediaType;

/**
 * Prepares an image before it is stored: removes everything it carries besides the picture.
 */
interface ImagePreparationInterface
{
    /**
     * The same picture, to the pixel, without what its file says about the person who took it: place,
     * date, device, author, comments, embedded previews. The orientation of a photo is kept, as it
     * changes what is seen.
     *
     * @throws InvalidMediaException when the file is damaged
     */
    public function prepare(string $contents, MediaType $type): string;
}
