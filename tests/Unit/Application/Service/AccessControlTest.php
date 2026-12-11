<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Security\AccessControl;
use App\Domain\Entity\Account;
use App\Domain\Entity\Habilitation;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Structure\StructureId;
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
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...\App\Tests\Support\NoExceptionalAccess::dependencies());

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
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...\App\Tests\Support\NoExceptionalAccess::dependencies());
        $any = StructureId::make('any');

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
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...\App\Tests\Support\NoExceptionalAccess::dependencies());

        self::assertTrue($accessControl->hasAdministrativeRight($coordinator, $france, HabilitationRole::Coordinator));
        self::assertFalse($accessControl->hasAdministrativeRight($coordinator, $france, HabilitationRole::Admin));
        self::assertFalse($accessControl->hasAdministrativeRight($coordinator, StructureId::make('be'), HabilitationRole::Member));
    }

    public function testAnActiveAccountWithoutHabilitationIsNotANetworkMember(): void
    {
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('ofAccount')->willReturnCallback(static fn (AccountId $account): array => 'member' === $account->value()
            ? [new Habilitation(HabilitationId::make('h'), $account, StructureId::make('fr'), HabilitationRole::Member, $account, new \DateTimeImmutable())]
            : []);
        $accessControl = new AccessControl($this->createStub(AccountRepositoryInterface::class), $habilitations, ...\App\Tests\Support\NoExceptionalAccess::dependencies());

        self::assertTrue($accessControl->isNetworkMember(self::account('member')));
        self::assertFalse($accessControl->isNetworkMember(self::account('visitor')));
    }

    public function testAnInactiveAccountCannotAct(): void
    {
        $pending = Account::register(AccountId::make('p'), new EmailAddress('p@adess.test'), new Label('P'), new PasswordHash('h'), new LanguageCode('fr'), new \DateTimeImmutable());
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturn($pending);

        $this->expectException(ActionNotAllowedException::class);
        (new AccessControl($accounts, $this->createStub(HabilitationRepositoryInterface::class), ...\App\Tests\Support\NoExceptionalAccess::dependencies()))->actor('p');
    }

    private static function account(string $id): Account
    {
        $account = Account::register(AccountId::make($id), new EmailAddress($id.'@adess.test'), new Label($id), new PasswordHash('h'), new LanguageCode('fr'), new \DateTimeImmutable());
        $account->setStatus(AccountStatus::Active);

        return $account;
    }
}
