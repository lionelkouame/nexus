<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Something the platform depends on does not answer: the request may succeed later.
 *
 * Translated into a 503 at the HTTP boundary (config/packages/api_platform.yaml).
 */
abstract class ServiceUnavailableException extends DomainException
{
}
