<?php

declare(strict_types=1);

namespace App\Application\Service\Organisation;

use App\Domain\Entity\Account;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\OrganisationEvent;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ReadModel\Organisation\OrganisationAccessDetails;
use App\Domain\ReadModel\Organisation\OrganisationEventDetails;
use App\Domain\ReadModel\Organisation\OrganisationRecord;
use App\Domain\ReadModel\Organisation\OrganisationSpace;
use App\Domain\ValueObject\Account\AccountId;

/**
 * Presents an organisation to each side: its record to the association, its space to its people.
 */
final readonly class OrganisationPresenter
{
    public function __construct(
        private OrganisationAccessControl $access,
        private EligibilityConditions $conditions,
        private OrganisationRepositoryInterface $organisations,
        private AccountRepositoryInterface $accounts,
        private ClockInterface $clock,
    ) {}

    /**
     * @throws AccountNotFoundException
     */
    public function record(Account $reader, Organisation $organisation): OrganisationRecord
    {
        return new OrganisationRecord(
            $organisation->id()->value(),
            $organisation->structureId()->value(),
            $organisation->name()->value(),
            $organisation->legalIdentifier()->value(),
            $organisation->status()->value,
            $organisation->agreementReference()?->value(),
            $organisation->eligibility()->value,
            $this->conditions->isEligible($organisation),
            $this->conditions->missing($organisation),
            $this->conditions->criteria($organisation),
            $this->accesses($reader, $organisation),
            array_map($this->event(...), $this->organisations->eventsOf($organisation->id())),
            $this->access->administers($reader, $organisation->structureId()),
            $this->access->decides($reader, $organisation->structureId()),
            $organisation->isFictitious(),
        );
    }

    /**
     * @throws AccountNotFoundException
     */
    public function space(Account $reader, Organisation $organisation, OrganisationAccess $own): OrganisationSpace
    {
        $now = $this->clock->now();
        $representatives = [];
        foreach ($this->organisations->accessesOf($organisation->id()) as $access) {
            if ($access->isRepresentative() && $access->isInForceAt($now)) {
                $representatives[] = $this->name($access->accountId());
            }
        }
        $history = [];
        if ($own->isRepresentative()) {
            foreach ($this->organisations->eventsOf($organisation->id()) as $event) {
                if (null !== $event->subjectId()) {
                    $history[] = $this->event($event);
                }
            }
        }

        return new OrganisationSpace($organisation->id()->value(), $organisation->name()->value(), $own->role()->value, $own->endsOn()->value(), $this->conditions->isEligible($organisation), $representatives, $own->isRepresentative() ? $this->accesses($reader, $organisation) : [], $history);
    }

    /**
     * @throws AccountNotFoundException
     */
    public function access(Account $reader, OrganisationAccess $access): OrganisationAccessDetails
    {
        return OrganisationAccessDetails::of($access, $this->name($access->accountId()), $reader->id(), $this->clock->now());
    }

    /**
     * @return list<OrganisationAccessDetails>
     *
     * @throws AccountNotFoundException
     */
    private function accesses(Account $reader, Organisation $organisation): array
    {
        return array_map(fn (OrganisationAccess $access): OrganisationAccessDetails => $this->access($reader, $access), $this->organisations->accessesOf($organisation->id()));
    }

    /**
     * @throws AccountNotFoundException
     */
    private function event(OrganisationEvent $event): OrganisationEventDetails
    {
        $subject = $event->subjectId();

        return new OrganisationEventDetails($event->kind()->value, null === $subject ? null : $this->name($subject), $event->note()?->value(), $this->name($event->actorId()), $event->occurredAt());
    }

    /**
     * @throws AccountNotFoundException
     */
    private function name(AccountId $id): string
    {
        return $this->accounts->get($id)->displayName()->value();
    }
}
