<?php

declare(strict_types=1);

namespace App\Application\UseCase\Structure\CreateStructure;

use App\Application\UseCase\UseCaseRequestInterface;

final readonly class CreateStructureRequest implements UseCaseRequestInterface
{
    /**
     * @param list<string> $languages
     */
    public function __construct(
        public string $actorId,
        public string $code,
        public string $name,
        public string $type,
        public array $languages,
        public ?string $country = null,
        public ?string $parentId = null,
    ) {}
}
