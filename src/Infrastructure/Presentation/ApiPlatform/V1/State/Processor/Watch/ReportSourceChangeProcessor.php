<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\ApiPlatform\V1\State\Processor\Watch;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeRequest;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeUseCase;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\ReportSourceChangeInput;
use App\Infrastructure\Presentation\ApiPlatform\V1\Resource\Watch\WatchedSourceOutput;
use App\Infrastructure\Security\Symfony\CurrentUser;

/**
 * @implements ProcessorInterface<ReportSourceChangeInput, WatchedSourceOutput>
 */
final readonly class ReportSourceChangeProcessor implements ProcessorInterface
{
    public function __construct(
        private ReportSourceChangeUseCase $useCase,
        private CurrentUser $currentUser,
    ) {}

    /**
     * @param array{id?: string} $uriVariables
     */
    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): WatchedSourceOutput
    {
        return WatchedSourceOutput::fromReadModel($this->useCase->execute(new ReportSourceChangeRequest($this->currentUser->id(), $uriVariables['id'] ?? '', $data->nature, $data->reference, $data->summary, $data->limits, $data->publishedOn, $data->inForceOn, $data->appliesOn, $data->transposedBy))->readModel);
    }
}
