<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\DecideSourceChange;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Watch\WatchedSourcePresenter;
use App\Application\Service\Watch\WatchJournal;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Watch\InvalidWatchException;
use App\Domain\Exception\Watch\SourceChangeNotFoundException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\SourceChangeId;

/**
 * People decide on a reported change. Its content is validated or rejected by a coordinator who did
 * not report it. Its use as the active reference is a separate decision of an administrator of the
 * structure: the reference in use until then is replaced. An administrator withdraws a reference
 * whose validity can no longer be established. Each step is kept in the history.
 *
 * @implements UseCaseInterface<DecideSourceChangeRequest, DecideSourceChangeResponse>
 */
final readonly class DecideSourceChangeUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private WatchedSourcePresenter $presenter,
        private WatchedSourceRepositoryInterface $sources,
        private WatchJournal $journal,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DecideSourceChangeRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws SourceChangeNotFoundException
     * @throws WatchedSourceNotFoundException
     * @throws InvalidWatchException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): DecideSourceChangeResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        try {
            $change = $this->sources->getChange(SourceChangeId::make($request->changeId, $this->idValidator));
        } catch (InvalidValueException) {
            throw SourceChangeNotFoundException::withId($request->changeId);
        }
        $role = \in_array($request->decision, ['activate', 'withdraw'], true) ? HabilitationRole::Admin : HabilitationRole::Coordinator;
        $source = $this->presenter->load($actor, $change->sourceId()->value(), $role);
        $note = null === $request->reason || '' === trim($request->reason) ? null : new Text($request->reason, 1000);
        if (null === $note && \in_array($request->decision, ['reject', 'withdraw'], true)) {
            throw InvalidWatchException::reasonRequired();
        }
        $now = $this->clock->now();
        $changed = [$change];
        switch ($request->decision) {
            case 'validate':
            case 'reject':
                if ($change->reportedBy()->equals($actor->id())) {
                    throw ActionNotAllowedException::ownSourceChange();
                }
                'validate' === $request->decision ? $change->validate() : $change->reject();
                break;
            case 'activate':
                $source->requireAuthorised();
                $change->activate($now);
                foreach ($this->sources->changesWithStatus($source->id(), ChangeStatus::Active) as $current) {
                    if (!$current->id()->equals($change->id())) {
                        $current->replace();
                        array_unshift($changed, $current);
                    }
                }
                break;
            case 'withdraw':
                $change->withdraw();
                break;
            default:
                throw new InvalidValueException('The decision must be validate, reject, activate or withdraw.');
        }
        $this->journal->record($source, null, $changed, $note, $actor->id(), $now);

        return new DecideSourceChangeResponse($this->presenter->present($actor, $source));
    }
}
