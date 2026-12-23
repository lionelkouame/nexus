<?php

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\EligibilityDecision;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Organisation\OrganisationStatus;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * A member organisation (requirement GC-01): a legal person admitted by a national association on
 * an agreement. It is no structure of the network. Admitting it, declaring it eligible to ADESS
 * Global Crisis and opening its space to a person are separate human decisions.
 */
final class Organisation
{
    /** Concurrency token: the persistence layer increments it on each write and refuses a write made on a stale copy (ADR 0024). */
    private int $version = 1;
    private OrganisationStatus $status = OrganisationStatus::Candidate;
    private ?Label $agreementReference = null;
    private EligibilityDecision $eligibility = EligibilityDecision::NotDecided;
    private int $lastAccessNumber = 0;

    public function __construct(
        private OrganisationId $id,
        private StructureId $structureId,
        private Label $name,
        private Label $legalIdentifier,
        private AccountId $registeredBy,
        private \DateTimeImmutable $registeredAt,
        private bool $fictitious = false,
    ) {}

    /**
     * @throws InvalidOrganisationException
     */
    public function admit(Label $agreementReference): void
    {
        $this->move([OrganisationStatus::Candidate], OrganisationStatus::Admitted);
        $this->agreementReference = $agreementReference;
    }

    /**
     * Closes the space at once. The eligibility has to be decided again afterwards.
     *
     * @throws InvalidOrganisationException
     */
    public function suspend(): void
    {
        $this->move([OrganisationStatus::Admitted], OrganisationStatus::Suspended);
        $this->eligibility = EligibilityDecision::NotDecided;
    }

    /**
     * @throws InvalidOrganisationException
     */
    public function reinstate(): void
    {
        $this->move([OrganisationStatus::Suspended], OrganisationStatus::Admitted);
    }

    /**
     * @throws InvalidOrganisationException
     */
    public function end(): void
    {
        $this->move([OrganisationStatus::Candidate, OrganisationStatus::Admitted, OrganisationStatus::Suspended], OrganisationStatus::Ended);
        $this->eligibility = EligibilityDecision::NotDecided;
    }

    /**
     * @param list<string> $missing the conditions not met today
     *
     * @throws InvalidOrganisationException
     */
    public function declareEligible(array $missing): void
    {
        if ([] !== $missing) {
            throw InvalidOrganisationException::conditionsNotMet($missing);
        }
        $this->eligibility = EligibilityDecision::Eligible;
    }

    public function declareNotEligible(): void
    {
        $this->eligibility = EligibilityDecision::NotEligible;
    }

    /**
     * The number of the next access. Taking it changes the organisation, so two accesses opened
     * at the same moment cannot both be saved (ADR 0024).
     *
     * @throws InvalidOrganisationException
     */
    public function takeNextAccessNumber(): int
    {
        if (!$this->isAdmitted()) {
            throw InvalidOrganisationException::notAdmitted();
        }

        return ++$this->lastAccessNumber;
    }

    /**
     * Made for a demonstration or a training: never counted in the reports about real organisations.
     */
    public function isFictitious(): bool
    {
        return $this->fictitious;
    }

    public function isAdmitted(): bool
    {
        return OrganisationStatus::Admitted === $this->status;
    }

    public function id(): OrganisationId
    {
        return $this->id;
    }

    public function structureId(): StructureId
    {
        return $this->structureId;
    }

    public function name(): Label
    {
        return $this->name;
    }

    public function legalIdentifier(): Label
    {
        return $this->legalIdentifier;
    }

    public function registeredBy(): AccountId
    {
        return $this->registeredBy;
    }

    public function registeredAt(): \DateTimeImmutable
    {
        return $this->registeredAt;
    }

    public function status(): OrganisationStatus
    {
        return $this->status;
    }

    public function agreementReference(): ?Label
    {
        return $this->agreementReference;
    }

    public function eligibility(): EligibilityDecision
    {
        return $this->eligibility;
    }

    /**
     * @param list<OrganisationStatus> $from
     *
     * @throws InvalidOrganisationException
     */
    private function move(array $from, OrganisationStatus $to): void
    {
        if (!\in_array($this->status, $from, true)) {
            throw InvalidOrganisationException::transition($this->status->value, $to->value);
        }
        $this->status = $to;
    }
}
