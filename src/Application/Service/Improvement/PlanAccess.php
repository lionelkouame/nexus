<?php

declare(strict_types=1);

namespace App\Application\Service\Improvement;

use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Domain\Entity\Account;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanReview;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Improvement\PlanActionNotFoundException;
use App\Domain\Exception\Improvement\PlanReviewNotFoundException;
use App\Domain\Exception\Improvement\PlanSuggestionNotFoundException;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\OrganisationNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanReviewId;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Organisation\OrganisationId;

/**
 * Who reaches what in an improvement plan. The representatives of the organisation manage it; a
 * person in charge reaches their own actions, while their access to the space is in force. For
 * anyone else, the association included, a suggestion or an action does not exist (404).
 */
final readonly class PlanAccess
{
    public function __construct(
        private OrganisationAccessControl $access,
        private OrganisationRepositoryInterface $organisations,
        private ImprovementPlanRepositoryInterface $plans,
        private IdValidatorInterface $idValidator,
    ) {}

    /**
     * @throws PlanSuggestionNotFoundException
     * @throws OrganisationNotFoundException
     */
    public function suggestion(Account $actor, string $id): PlanSuggestion
    {
        try {
            $suggestion = $this->plans->getSuggestion(PlanSuggestionId::make($id, $this->idValidator));
        } catch (InvalidValueException) {
            throw PlanSuggestionNotFoundException::withId($id);
        }
        if (!$this->access->represents($actor, $this->organisations->get($suggestion->organisationId()))) {
            throw PlanSuggestionNotFoundException::withId($id);
        }

        return $suggestion;
    }

    /**
     * @throws PlanActionNotFoundException
     * @throws OrganisationNotFoundException
     */
    public function action(Account $actor, string $id): PlanAction
    {
        try {
            $action = $this->plans->getAction(PlanActionId::make($id, $this->idValidator));
        } catch (InvalidValueException) {
            throw PlanActionNotFoundException::withId($id);
        }
        $access = $this->access->accessInForce($actor, $this->organisations->get($action->organisationId()));
        if (null === $access || (!$access->isRepresentative() && !$action->responsibleId()->equals($actor->id()))) {
            throw PlanActionNotFoundException::withId($id);
        }

        return $action;
    }

    /**
     * @throws PlanReviewNotFoundException
     * @throws OrganisationNotFoundException
     */
    public function review(Account $actor, string $id): PlanReview
    {
        try {
            $review = $this->plans->getReview(PlanReviewId::make($id, $this->idValidator));
        } catch (InvalidValueException) {
            throw PlanReviewNotFoundException::withId($id);
        }
        if (!$this->access->represents($actor, $this->organisations->get($review->organisationId()))) {
            throw PlanReviewNotFoundException::withId($id);
        }

        return $review;
    }

    /**
     * @throws ActionNotAllowedException when the actor only is in charge of the action
     * @throws OrganisationNotFoundException
     */
    public function requireRepresentative(Account $actor, PlanAction $action): void
    {
        if (!$this->access->represents($actor, $this->organisations->get($action->organisationId()))) {
            throw ActionNotAllowedException::representativesOnly();
        }
    }

    /**
     * The person to put in charge, from their access in force to the space.
     *
     * @throws InvalidPlanException
     */
    public function responsible(OrganisationId $organisationId, ?string $accessId, \DateTimeImmutable $now): AccountId
    {
        foreach ($this->organisations->accessesOf($organisationId) as $access) {
            if ($access->id()->value() === $accessId && $access->isInForceAt($now)) {
                return $access->accountId();
            }
        }
        throw InvalidPlanException::responsibleWithoutAccess();
    }
}
