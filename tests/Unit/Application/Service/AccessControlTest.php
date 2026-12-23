<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Security\AccessControl;
use App\Domain\Entity\Account;
use App\Domain\Entity\Habilitation;
use App\Domain\Entity\Membership;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Membership\MembershipStatus;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Support\AccessRegisters;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\TestCase;

final class AccessControlTest extends TestCase
{
    public function testRightsComeFromTheHabilitationInTheStructure(): void
    {
        $coordinator = self::account('coordinator');
        $france = StructureId::make('fr');
        $belgium = StructureId::make('be');
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('find')->willReturnCallback(static fn (AccountId $account, StructureId $structure): ?Habilitation => $structure->equals($france)
            ? new Habilitation(HabilitationId::make('h'), $account, $structure, HabilitationRole::Coordinator, $account, new \DateTimeImmutable())
            : null);
        $habilitations->method('ofAccount')->willReturn([new Habilitation(HabilitationId::make('h'), $coordinator->id(), $france, HabilitationRole::Coordinator, $coordinator->id(), new \DateTimeImmutable())]);
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...AccessRegisters::dependencies());

        self::assertTrue($accessControl->has($coordinator, $france, HabilitationRole::Member));
        self::assertTrue($accessControl->has($coordinator, $france, HabilitationRole::Coordinator));
        self::assertFalse($accessControl->has($coordinator, $france, HabilitationRole::Admin));
        self::assertFalse($accessControl->has($coordinator, $belgium, HabilitationRole::Member));
        self::assertEquals([$france], $accessControl->readableStructures($coordinator));

        $this->expectException(ActionNotAllowedException::class);
        $accessControl->require($coordinator, $belgium, HabilitationRole::Member);
    }

    public function testAdministeringThePlatformGivesAdministrativeRightsButNoBusinessRight(): void
    {
        $admin = Account::platformAdministrator(AccountId::make('admin'), new EmailAddress('admin@adess.test'), new Label('Admin'), new PasswordHash('h'), new LanguageCode('fr'), new \DateTimeImmutable());
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('ofAccount')->willReturn([]);
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...AccessRegisters::dependencies());
        $any = StructureId::make('any');

        self::assertFalse($accessControl->hasAdministrativeRight($admin, $any, HabilitationRole::Admin), 'Not without a second factor.');
        self::assertFalse($accessControl->actsAsPlatformAdmin($admin));
        self::assertTrue($accessControl->isAdministrative($admin));
        SecondFactor::enrol($admin);
        self::assertTrue($accessControl->actsAsPlatformAdmin($admin));
        self::assertTrue($accessControl->hasAdministrativeRight($admin, $any, HabilitationRole::Admin));
        self::assertFalse($accessControl->has($admin, $any, HabilitationRole::Member));
        self::assertNull($accessControl->roleIn($admin, $any));
        self::assertSame([], $accessControl->readableStructures($admin));
        self::assertFalse($accessControl->isNetworkMember($admin));
        self::assertFalse($accessControl->supervises($admin, AccountId::make('someone')));

        $this->expectException(ActionNotAllowedException::class);
        $accessControl->require($admin, $any, HabilitationRole::Member);
    }

    public function testAnAdministrativeRightAlsoComesFromTheRoleInTheStructure(): void
    {
        $coordinator = self::account('coordinator');
        $france = StructureId::make('fr');
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('find')->willReturnCallback(static fn (AccountId $account, StructureId $structure): ?Habilitation => $structure->equals($france)
            ? new Habilitation(HabilitationId::make('h'), $account, $structure, HabilitationRole::Coordinator, $account, new \DateTimeImmutable())
            : null);
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...AccessRegisters::dependencies());

        self::assertTrue($accessControl->hasAdministrativeRight($coordinator, $france, HabilitationRole::Coordinator));
        self::assertFalse($accessControl->hasAdministrativeRight($coordinator, $france, HabilitationRole::Admin));
        self::assertFalse($accessControl->hasAdministrativeRight($coordinator, StructureId::make('be'), HabilitationRole::Member));
    }

    public function testOnlyAnActiveMembershipMakesANetworkMember(): void
    {
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('ofAccount')->willReturnCallback(static fn (AccountId $account): array => [new Habilitation(HabilitationId::make('h'), $account, StructureId::make('fr'), HabilitationRole::Member, $account, new \DateTimeImmutable())]);
        $suspended = Membership::start(MembershipId::make('m2'), AccountId::make('suspended'), StructureId::make('fr'), new \DateTimeImmutable());
        $suspended->changeStatus(MembershipStatus::Suspended);
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...AccessRegisters::dependencies(
            Membership::start(MembershipId::make('m1'), AccountId::make('member'), StructureId::make('fr'), new \DateTimeImmutable()),
            $suspended,
        ));

        self::assertTrue($accessControl->isNetworkMember(self::account('member')));
        self::assertFalse($accessControl->isNetworkMember(self::account('visitor')), 'A habilitation alone is not a membership.');
        self::assertFalse($accessControl->isNetworkMember(self::account('suspended')));
    }

    public function testASuspendedOrEndedMembershipWithdrawsTheRolesInItsStructure(): void
    {
        $france = StructureId::make('fr');
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('find')->willReturnCallback(static fn (AccountId $account, StructureId $structure): Habilitation => new Habilitation(HabilitationId::make('h'), $account, $structure, HabilitationRole::Coordinator, $account, new \DateTimeImmutable()));
        $habilitations->method('ofAccount')->willReturnCallback(static fn (AccountId $account): array => [new Habilitation(HabilitationId::make('h'), $account, $france, HabilitationRole::Coordinator, $account, new \DateTimeImmutable())]);
        $membership = Membership::start(MembershipId::make('m'), AccountId::make('coordinator'), $france, new \DateTimeImmutable());
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...AccessRegisters::dependencies($membership));
        $coordinator = self::account('coordinator');

        self::assertTrue($accessControl->has($coordinator, $france, HabilitationRole::Coordinator));
        $membership->changeStatus(MembershipStatus::Suspended);
        self::assertNull($accessControl->roleIn($coordinator, $france));
        self::assertSame([], $accessControl->readableStructures($coordinator));
        $membership->changeStatus(MembershipStatus::Active);
        self::assertTrue($accessControl->has($coordinator, $france, HabilitationRole::Coordinator), 'Reinstated, nothing was erased.');
        $membership->changeStatus(MembershipStatus::Ended);
        self::assertFalse($accessControl->has($coordinator, $france, HabilitationRole::Member));
        self::assertTrue($accessControl->has(self::account('other'), $france, HabilitationRole::Member), 'A role given directly, without membership, applies.');
    }

    public function testAnInactiveAccountCannotAct(): void
    {
        $pending = Account::register(AccountId::make('p'), new EmailAddress('p@adess.test'), new Label('P'), new PasswordHash('h'), new LanguageCode('fr'), new \DateTimeImmutable());
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturn($pending);

        $this->expectException(ActionNotAllowedException::class);
        (new AccessControl($accounts, $this->createStub(HabilitationRepositoryInterface::class), ...AccessRegisters::dependencies()))->actor('p');
    }

    public function testAdministeringAStructureTakesASecondFactor(): void
    {
        $marc = self::account('marc');
        $france = StructureId::make('fr');
        $habilitation = new Habilitation(HabilitationId::make('h'), $marc->id(), $france, HabilitationRole::Admin, $marc->id(), new \DateTimeImmutable());
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('find')->willReturn($habilitation);
        $habilitations->method('ofAccount')->willReturn([$habilitation]);
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...AccessRegisters::dependencies());

        self::assertTrue($accessControl->isAdministrative($marc));
        self::assertFalse($accessControl->has($marc, $france, HabilitationRole::Admin));
        self::assertFalse($accessControl->hasAdministrativeRight($marc, $france, HabilitationRole::Admin));
        self::assertTrue($accessControl->has($marc, $france, HabilitationRole::Coordinator), 'The ordinary uses stay open.');
        try {
            $accessControl->require($marc, $france, HabilitationRole::Admin);
            self::fail('The second factor is required.');
        } catch (ActionNotAllowedException $exception) {
            self::assertSame('This sensitive action requires an active two-factor authentication.', $exception->getMessage());
        }

        SecondFactor::enrol($marc);
        self::assertTrue($accessControl->has($marc, $france, HabilitationRole::Admin));
        $accessControl->requireAdministrativeRight($marc, $france, HabilitationRole::Admin);
    }

    private static function account(string $id): Account
    {
        $account = Account::register(AccountId::make($id), new EmailAddress($id.'@adess.test'), new Label($id), new PasswordHash('h'), new LanguageCode('fr'), new \DateTimeImmutable());
        $account->setStatus(AccountStatus::Active);

        return $account;
    }
}
