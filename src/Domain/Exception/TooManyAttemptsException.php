<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Too many failed attempts in a row: the action is refused for a while, even with the right data.
 *
 * Translated into a 429 at the HTTP boundary (config/packages/api_platform.yaml).
 */
abstract class TooManyAttemptsException extends DomainException
{
}
