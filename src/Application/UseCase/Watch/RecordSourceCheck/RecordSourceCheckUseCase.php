<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\RecordSourceCheck;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Watch\WatchedSourcePresenter;
use App\Application\Service\Watch\WatchJournal;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Watch\InvalidWatchException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\SourceEventKind;

/**
 * A coordinator records that they consulted a source: unchanged, or impossible to reach. A failed
 * check is not a change, and the source stays to be checked. A change seen is reported apart
 * (ReportSourceChange).
 *
 * @implements UseCaseInterface<RecordSourceCheckRequest, RecordSourceCheckResponse>
 */
final readonly class RecordSourceCheckUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private WatchedSourcePresenter $presenter,
        private WatchJournal $journal,
        private ClockInterface $clock,
    ) {}

    /**
     * @param RecordSourceCheckRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws WatchedSourceNotFoundException
     * @throws InvalidWatchException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): RecordSourceCheckResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $source = $this->presenter->load($actor, $request->sourceId, HabilitationRole::Coordinator);
        $note = null === $request->note || '' === trim($request->note) ? null : new Text($request->note, 1000);
        $now = $this->clock->now();
        $source->recordCheck($request->reachable, $now);
        $this->journal->record($source, $request->reachable ? SourceEventKind::CheckedUnchanged : SourceEventKind::CheckFailed, [], $note, $actor->id(), $now);

        return new RecordSourceCheckResponse($this->presenter->present($actor, $source));
    }
}
