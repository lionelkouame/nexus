<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine;

use App\Domain\Exception\System\DatabaseUnavailableException;
use App\Domain\Port\System\DatabaseProbeInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;

final readonly class DoctrineDatabaseProbe implements DatabaseProbeInterface
{
    public function __construct(
        private Connection $connection,
    ) {}

    public function check(): void
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (Exception) {
            // A worker keeps its connection open: the one it had before the database restarted is
            // lost. A new one tells whether the database answers now.
            $this->connection->close();
            try {
                $this->connection->executeQuery('SELECT 1');
            } catch (Exception) {
                throw DatabaseUnavailableException::create();
            }
        }
    }
}
