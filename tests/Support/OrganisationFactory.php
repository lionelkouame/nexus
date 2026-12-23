<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;
use Symfony\Component\Uid\Uuid;

/**
 * An admitted organisation and the accesses in force to its space, without going through the
 * people who decide them, for API tests. Everything is fictitious.
 */
final readonly class OrganisationFactory
{
    public function __construct(
        private AccountRepositoryInterface $accounts,
        private OrganisationRepositoryInterface $organisations,
    ) {}

    /**
     * @return string the organisation id
     */
    public function admitted(string $structureId, string $representative, string $name = 'Alpha fictive', bool $fictitious = false, ?\DateTimeImmutable $registeredAt = null): string
    {
        $account = $this->account($representative);
        $organisation = new Organisation(OrganisationId::make(self::id()), StructureId::make($structureId), new Label($name), new Label('FICTIF-'.substr(self::id(), -12)), $account, $registeredAt ?? new \DateTimeImmutable(), $fictitious);
        $organisation->admit(new Label('Convention fictive'));
        $this->organisations->save($organisation);
        $this->access($organisation->id()->value(), $representative, true);

        return $organisation->id()->value();
    }

    /**
     * @return string the access id
     */
    public function access(string $organisationId, string $email, bool $representative = false): string
    {
        $organisation = $this->organisations->get(OrganisationId::make($organisationId));
        $account = $this->account($email);
        $now = new \DateTimeImmutable();
        $endsOn = Day::of($now->modify('+90 days'));
        $id = OrganisationAccessId::make(self::id());
        $number = $organisation->takeNextAccessNumber();
        if ($representative) {
            $access = OrganisationAccess::designate($id, $organisation->id(), $number, $account, new Label('Désignation fictive'), $endsOn, $account, $now);
        } else {
            $access = OrganisationAccess::request($id, $organisation->id(), $number, $account, $endsOn, $account, $now);
            $access->grant($now);
        }
        $access->accept($now);
        $this->organisations->save($organisation);
        $this->organisations->saveAccess($access);

        return $access->id()->value();
    }

    private function account(string $email): AccountId
    {
        return ($this->accounts->findByEmail(new EmailAddress($email)) ?? throw new \LogicException('Unknown account.'))->id();
    }

    private static function id(): string
    {
        return Uuid::v7()->toRfc4122();
    }
}
