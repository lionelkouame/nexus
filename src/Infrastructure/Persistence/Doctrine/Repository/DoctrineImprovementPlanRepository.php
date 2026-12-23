<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Repository;

use App\Domain\Entity\ActionProof;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\Entity\PlanReexamination;
use App\Domain\Entity\PlanReview;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\Improvement\PlanActionNotFoundException;
use App\Domain\Exception\Improvement\PlanReviewNotFoundException;
use App\Domain\Exception\Improvement\PlanSuggestionNotFoundException;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanReviewId;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DoctrineImprovementPlanRepository implements ImprovementPlanRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {}

    public function saveSuggestion(PlanSuggestion $suggestion): void
    {
        $this->entityManager->persist($suggestion);
        $this->entityManager->flush();
    }

    public function getSuggestion(PlanSuggestionId $id): PlanSuggestion
    {
        return $this->entityManager->find(PlanSuggestion::class, $id->value()) ?? throw PlanSuggestionNotFoundException::withId($id->value());
    }

    public function suggestionsOf(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(PlanSuggestion::class)->findBy(['organisationId' => $organisationId], ['submittedAt' => 'ASC', 'id' => 'ASC']);
    }

    public function saveAction(PlanAction $action): void
    {
        $this->entityManager->persist($action);
        $this->entityManager->flush();
    }

    public function getAction(PlanActionId $id): PlanAction
    {
        return $this->entityManager->find(PlanAction::class, $id->value()) ?? throw PlanActionNotFoundException::withId($id->value());
    }

    public function actionsOf(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(PlanAction::class)->findBy(['organisationId' => $organisationId], ['acceptedAt' => 'ASC', 'id' => 'ASC']);
    }

    public function addProof(ActionProof $proof): void
    {
        $this->entityManager->persist($proof);
        $this->entityManager->flush();
    }

    public function proofsOf(PlanActionId $actionId): array
    {
        return $this->entityManager->getRepository(ActionProof::class)->findBy(['actionId' => $actionId], ['addedAt' => 'ASC', 'id' => 'ASC']);
    }

    public function saveReview(PlanReview $review): void
    {
        $this->entityManager->persist($review);
        $this->entityManager->flush();
    }

    public function getReview(PlanReviewId $id): PlanReview
    {
        return $this->entityManager->find(PlanReview::class, $id->value()) ?? throw PlanReviewNotFoundException::withId($id->value());
    }

    public function reviewsOf(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(PlanReview::class)->findBy(['organisationId' => $organisationId], ['createdAt' => 'ASC', 'id' => 'ASC']);
    }

    public function addReexamination(PlanReexamination $reexamination): void
    {
        $this->entityManager->persist($reexamination);
        $this->entityManager->flush();
    }

    public function reexaminationsOf(PlanSuggestionId $suggestionId): array
    {
        return $this->entityManager->getRepository(PlanReexamination::class)->findBy(['suggestionId' => $suggestionId], ['decidedAt' => 'ASC', 'id' => 'ASC']);
    }

    public function findActionOf(PlanSuggestionId $suggestionId): ?PlanAction
    {
        return $this->entityManager->getRepository(PlanAction::class)->findOneBy(['suggestionId' => $suggestionId]);
    }

    public function addEvent(PlanEvent $event): void
    {
        $this->entityManager->persist($event);
        $this->entityManager->flush();
    }

    public function eventsOf(OrganisationId $organisationId): array
    {
        return $this->entityManager->getRepository(PlanEvent::class)->findBy(['organisationId' => $organisationId], ['occurredAt' => 'ASC', 'id' => 'ASC']);
    }
}
