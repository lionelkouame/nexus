<?php

declare(strict_types=1);

namespace App\Application\Service\Organisation;

use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\OrganisationCheck;
use App\Domain\Entity\OrganisationEvent;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\OrganisationEventId;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Shared\Text;

/**
 * Saves an organisation, the accesses or the verification a decision touched, and their history,
 * all together or not at all.
 */
final readonly class OrganisationJournal
{
    public function __construct(
        private OrganisationRepositoryInterface $organisations,
        private TransactionInterface $transaction,
        private IdGeneratorInterface $idGenerator,
    ) {}

    /**
     * @throws OrganisationAlreadyExistsException
     */
    public function organisation(Organisation $organisation, OrganisationEventKind $kind, ?Text $note, AccountId $actorId, \DateTimeImmutable $now, ?OrganisationCheck $check = null): void
    {
        $this->transaction->run(function () use ($organisation, $kind, $note, $actorId, $now, $check): void {
            $this->organisations->save($organisation);
            if (null !== $check) {
                $this->organisations->addCheck($check);
            }
            $this->organisations->addEvent(new OrganisationEvent(OrganisationEventId::make($this->idGenerator->generate()), $organisation->id(), $kind, null, $note, $actorId, $now));
        });
    }

    /**
     * Saves the organisation too: opening an access takes its next number.
     *
     * @throws OrganisationAlreadyExistsException
     */
    public function access(Organisation $organisation, OrganisationAccess $access, OrganisationEventKind $kind, ?Text $note, AccountId $actorId, \DateTimeImmutable $now): void
    {
        $this->transaction->run(function () use ($organisation, $access, $kind, $note, $actorId, $now): void {
            $this->organisations->save($organisation);
            $this->organisations->saveAccess($access);
            $this->organisations->addEvent(new OrganisationEvent(OrganisationEventId::make($this->idGenerator->generate()), $organisation->id(), $kind, $access->accountId(), $note, $actorId, $now));
        });
    }

    /**
     * The end of an organisation: every access still open is revoked with it.
     *
     * @param list<OrganisationAccess> $revoked
     *
     * @throws OrganisationAlreadyExistsException
     */
    public function end(Organisation $organisation, array $revoked, Text $note, AccountId $actorId, \DateTimeImmutable $now): void
    {
        $this->transaction->run(function () use ($organisation, $revoked, $note, $actorId, $now): void {
            foreach ($revoked as $access) {
                $this->access($organisation, $access, OrganisationEventKind::AccessRevoked, $note, $actorId, $now);
            }
            $this->organisation($organisation, OrganisationEventKind::Ended, $note, $actorId, $now);
        });
    }
}
