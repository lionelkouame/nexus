<?php

declare(strict_types=1);

namespace App\Domain\Port\System;

use App\Domain\Exception\System\DatabaseUnavailableException;

/**
 * Asks the database for an answer.
 */
interface DatabaseProbeInterface
{
    /**
     * @throws DatabaseUnavailableException
     */
    public function check(): void;
}
