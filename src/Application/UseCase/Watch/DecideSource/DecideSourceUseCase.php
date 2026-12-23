<?php

declare(strict_types=1);

namespace App\Application\UseCase\Watch\DecideSource;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Watch\WatchedSourcePresenter;
use App\Application\Service\Watch\WatchJournal;
use App\Application\UseCase\UseCaseInterface;
use App\Application\UseCase\UseCaseRequestInterface;
use App\Domain\Entity\SourceChange;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Watch\InvalidWatchException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\SourceEventKind;

/**
 * An administrator of the structure authorises a proposed source, or withdraws one with its
 * reason. A withdrawn source gives no reference any more: its active and validated changes are
 * withdrawn with it, and nothing brings them back.
 *
 * @implements UseCaseInterface<DecideSourceRequest, DecideSourceResponse>
 */
final readonly class DecideSourceUseCase implements UseCaseInterface
{
    public function __construct(
        private AccessControl $accessControl,
        private WatchedSourcePresenter $presenter,
        private WatchedSourceRepositoryInterface $sources,
        private WatchJournal $journal,
        private ClockInterface $clock,
    ) {}

    /**
     * @param DecideSourceRequest $request
     *
     * @throws ActionNotAllowedException
     * @throws WatchedSourceNotFoundException
     * @throws InvalidWatchException
     * @throws InvalidValueException
     * @throws AccountNotFoundException
     */
    public function execute(UseCaseRequestInterface $request): DecideSourceResponse
    {
        $actor = $this->accessControl->actor($request->actorId);
        $source = $this->presenter->load($actor, $request->sourceId, HabilitationRole::Admin);
        $note = null === $request->reason || '' === trim($request->reason) ? null : new Text($request->reason, 1000);
        $now = $this->clock->now();
        /** @var list<SourceChange> $withdrawn */
        $withdrawn = [];
        switch ($request->decision) {
            case 'authorise':
                $source->authorise($now);
                $kind = SourceEventKind::Authorised;
                break;
            case 'withdraw':
                if (null === $note) {
                    throw InvalidWatchException::reasonRequired();
                }
                $source->withdraw();
                $kind = SourceEventKind::Withdrawn;
                $withdrawn = [...$this->sources->changesWithStatus($source->id(), ChangeStatus::Active), ...$this->sources->changesWithStatus($source->id(), ChangeStatus::Validated)];
                foreach ($withdrawn as $change) {
                    $change->withdraw();
                }
                break;
            default:
                throw new InvalidValueException('The decision must be authorise or withdraw.');
        }
        $this->journal->record($source, $kind, $withdrawn, $note, $actor->id(), $now);

        return new DecideSourceResponse($this->presenter->present($actor, $source));
    }
}
