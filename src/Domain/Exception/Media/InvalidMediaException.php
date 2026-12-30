<?php

declare(strict_types=1);

namespace App\Domain\Exception\Media;

use App\Domain\Exception\InvalidDataException;

final class InvalidMediaException extends InvalidDataException
{
    public static function tooLarge(int $max): self
    {
        return new self(\sprintf('A media file must weigh between 1 byte and %d MB.', intdiv($max, 1024 * 1024)));
    }

    public static function damaged(): self
    {
        return new self('This image is damaged or incomplete: save it again, then send it.');
    }

    public static function notAnImage(): self
    {
        return new self('Only JPEG, PNG, WebP and GIF images are accepted.');
    }
}
