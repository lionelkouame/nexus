<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Structure;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Structure\CreateStructure\CreateStructureRequest;
use App\Application\UseCase\Structure\CreateStructure\CreateStructureUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Structure\CreateStructureInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Structure\StructureOutput;

/**
 * @implements ProcessorInterface<CreateStructureInput, StructureOutput>
 */
final readonly class CreateStructureProcessor implements ProcessorInterface
{
    public function __construct(
        private CreateStructureUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): StructureOutput
    {
        return StructureOutput::fromReadModel($this->useCase->execute(new CreateStructureRequest(
            $this->currentUser->id(),
            $data->code,
            $data->name,
            $data->type,
            $data->languages,
            $data->country,
            $data->parentId,
        ))->readModel);
    }
}
