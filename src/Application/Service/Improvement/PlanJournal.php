<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Domain\Entity\ActionProof;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\PlanEventId;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Shared\Text;

/**
 * Saves what a decision touched in a plan and its history, all together or not at all.
 */
final readonly class PlanJournal
{
    public function __construct(
        private ImprovementPlanRepositoryInterface $plans,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
    ) {}

    /**
     * @param PlanAction|null $opened the action opened by an acceptance
     */
    public function suggestion(PlanSuggestion $suggestion, PlanEventKind $kind, ?Text $note, AccountId $actorId, \DateTimeImmutable $now, ?PlanAction $opened = null): void
    {
        $this->transaction->run(function () use ($suggestion, $kind, $note, $actorId, $now, $opened): void {
            $this->plans->saveSuggestion($suggestion);
            if (null !== $opened) {
                $this->plans->saveAction($opened);
            }
            $this->plans->addEvent(new PlanEvent(PlanEventId::make($this->idGenerator->generate()), $suggestion->organisationId(), $suggestion->id()->value(), $kind, $note, $actorId, $now));
        });
    }

    public function action(PlanAction $action, PlanEventKind $kind, ?Text $note, AccountId $actorId, \DateTimeImmutable $now, ?ActionProof $proof = null): void
    {
        $this->transaction->run(function () use ($action, $kind, $note, $actorId, $now, $proof): void {
            $this->plans->saveAction($action);
            if (null !== $proof) {
                $this->plans->addProof($proof);
            }
            $this->plans->addEvent(new PlanEvent(PlanEventId::make($this->idGenerator->generate()), $action->organisationId(), $action->id()->value(), $kind, $note, $actorId, $now));
        });
    }
}
