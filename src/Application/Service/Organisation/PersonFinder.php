<?php

declare(strict_types=1);

namespace App\Application\Service\Organisation;

use App\Domain\Entity\Account;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationAlreadyExistsException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Shared\EmailAddress;

/**
 * Finds the person an access is meant for. An unknown address and an inactive account give the
 * same answer: a representative is not told why an address cannot be used.
 */
final readonly class PersonFinder
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private OrganisationRepositoryInterface $organisations,
    ) {}

    /**
     * @throws InvalidOrganisationException       when no active account has this address
     * @throws ActionNotAllowedException          when it is the actor themselves
     * @throws OrganisationAlreadyExistsException when they already have an open access
     */
    public function withoutAccess(string $email, Organisation $organisation, Account $actor, \DateTimeImmutable $now): Account
    {
        try {
            $account = $this->accounts->findByEmail(new EmailAddress($email));
        } catch (InvalidValueException) {
            $account = null;
        }
        if (null === $account || !$account->isActive()) {
            throw InvalidOrganisationException::unusableAccount();
        }
        if ($account->id()->equals($actor->id())) {
            throw ActionNotAllowedException::ownOrganisationAccess();
        }
        if (array_any($this->organisations->accessesOfAccount($account->id(), $organisation->id()), static fn (OrganisationAccess $access): bool => $access->isOpenAt($now))) {
            throw OrganisationAlreadyExistsException::openAccess();
        }

        return $account;
    }
}
