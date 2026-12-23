<?php

declare(strict_types=1);

namespace App\Application\Service\Watch;

use App\Application\Service\Security\AccessControl;
use App\Domain\Entity\Account;
use App\Domain\Entity\SourceChange;
use App\Domain\Entity\SourceEvent;
use App\Domain\Entity\WatchedSource;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Watch\WatchedSourceNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ReadModel\Watch\SourceChangeDetails;
use App\Domain\ReadModel\Watch\SourceEventDetails;
use App\Domain\ReadModel\Watch\WatchedSourceDetails;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\WatchedSourceId;

/**
 * Who sees what of a watched source. The coordinators and administrators of its structure see
 * everything; a member sees the authorised sources with their active reference only. For anyone
 * else it does not exist (404). Administering the platform opens nothing (ADR 0023).
 */
final readonly class WatchedSourcePresenter
{
    public function __construct(
        private AccessControl $accessControl,
        private WatchedSourceRepositoryInterface $sources,
        private AccountRepositoryInterface $accounts,
        private IdValidatorInterface $idValidator,
        private ClockInterface $clock,
    ) {}

    /**
     * The source, when the actor may read it and holds the role in its structure.
     *
     * @throws WatchedSourceNotFoundException when the actor may not read it
     * @throws ActionNotAllowedException      when they read it without holding the role
     */
    public function load(Account $actor, string $id, HabilitationRole $role): WatchedSource
    {
        try {
            $source = $this->sources->get(WatchedSourceId::make($id, $this->idValidator));
        } catch (InvalidValueException) {
            throw WatchedSourceNotFoundException::withId($id);
        }
        if (!$this->reads($actor, $source)) {
            throw WatchedSourceNotFoundException::withId($id);
        }
        $this->accessControl->require($actor, $source->structureId(), $role);

        return $source;
    }

    public function reads(Account $actor, WatchedSource $source): bool
    {
        return $this->accessControl->has($actor, $source->structureId(), $source->isAuthorised() ? HabilitationRole::Member : HabilitationRole::Coordinator);
    }

    /**
     * @throws AccountNotFoundException
     */
    public function present(Account $actor, WatchedSource $source): WatchedSourceDetails
    {
        $managed = $this->accessControl->has($actor, $source->structureId(), HabilitationRole::Coordinator);
        $active = null;
        $changes = [];
        foreach ($this->sources->changesOf($source->id()) as $change) {
            if (!$managed && ChangeStatus::Active !== $change->status()) {
                continue;
            }
            $changes[] = $details = $this->change($change, $actor);
            if (ChangeStatus::Active === $change->status()) {
                $active = $details;
            }
        }
        $history = $managed ? array_map(fn (SourceEvent $event): SourceEventDetails => SourceEventDetails::of($event, $this->name($event->actorId())), $this->sources->eventsOf($source->id())) : [];

        return WatchedSourceDetails::of($source, $source->isDueAt($this->clock->now()), $active, $changes, $history, $managed, $this->accessControl->has($actor, $source->structureId(), HabilitationRole::Admin));
    }

    /**
     * @throws AccountNotFoundException
     */
    private function change(SourceChange $change, Account $reader): SourceChangeDetails
    {
        return SourceChangeDetails::of($change, $this->name($change->reportedBy()), $change->reportedBy()->equals($reader->id()));
    }

    /**
     * @throws AccountNotFoundException
     */
    private function name(AccountId $id): string
    {
        return $this->accounts->get($id)->displayName()->value();
    }
}
