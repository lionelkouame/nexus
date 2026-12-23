<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\ListStructureSources;

use App\Application\UseCase\UseCaseResponseInterface;
use App\Domain\ReadModel\Watch\WatchedSourceDetails;

final readonly class ListStructureSourcesResponse implements UseCaseResponseInterface
{
    /**
     * @param list<WatchedSourceDetails> $readModel
     * @param bool                       $manages   whether the actor proposes sources and reports changes there
     */
    public function __construct(
        public array $readModel,
        public bool $manages,
    ) {}
}
