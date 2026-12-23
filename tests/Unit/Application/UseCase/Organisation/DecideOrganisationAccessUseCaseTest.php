<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Organisation;

use App\Application\Service\Organisation\EligibilityConditions;
use App\Application\Service\Organisation\OrganisationAccessControl;
use App\Application\Service\Organisation\OrganisationJournal;
use App\Application\Service\Organisation\OrganisationPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\Service\Security\CompetentAuthority;
use App\Application\UseCase\Organisation\DecideOrganisationAccess\DecideOrganisationAccessRequest;
use App\Application\UseCase\Organisation\DecideOrganisationAccess\DecideOrganisationAccessUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\Habilitation;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\OrganisationEvent;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\Exception\Organisation\OrganisationAccessNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MandateRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Support\AccessRegisters;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\TestCase;

/**
 * Marc administers ADESS France; Olga represents the organisation; Omar is the person concerned.
 */
final class DecideOrganisationAccessUseCaseTest extends TestCase
{
    /** @var list<OrganisationEventKind> */
    private array $events = [];

    public function testTheAssociationGrantsAndThePersonAloneAccepts(): void
    {
        $access = self::requested('olga');
        $useCase = $this->useCase($access);
        try {
            $useCase->execute(new DecideOrganisationAccessRequest('olga', 'a2', 'grant'));
            self::fail('The representative granted the access they asked for.');
        } catch (ActionNotAllowedException) {
        }
        $useCase->execute(new DecideOrganisationAccessRequest('marc', 'a2', 'grant'));
        try {
            $useCase->execute(new DecideOrganisationAccessRequest('marc', 'a2', 'accept'));
            self::fail('Someone else accepted the commitments.');
        } catch (ActionNotAllowedException) {
        }
        self::assertSame('active', $useCase->execute(new DecideOrganisationAccessRequest('omar', 'a2', 'accept'))->readModel->status);
        self::assertSame([OrganisationEventKind::AccessGranted, OrganisationEventKind::AccessAccepted], $this->events, 'A refused action leaves no trace of a decision.');
    }

    public function testAnAdministratorDoesNotGrantTheAccessTheyAskedFor(): void
    {
        $this->expectException(ActionNotAllowedException::class);
        $this->useCase(self::requested('marc'))->execute(new DecideOrganisationAccessRequest('marc', 'a2', 'grant'));
    }

    public function testTheRepresentativeWithdrawsAnAccessWithItsReason(): void
    {
        $access = self::requested('olga');
        $useCase = $this->useCase($access);
        try {
            $useCase->execute(new DecideOrganisationAccessRequest('olga', 'a2', 'revoke', ' '));
            self::fail('A withdrawal had no reason.');
        } catch (InvalidOrganisationException) {
        }
        self::assertSame('revoked', $useCase->execute(new DecideOrganisationAccessRequest('olga', 'a2', 'revoke', 'Départ fictif'))->readModel->status);
    }

    public function testForAnyoneElseTheAccessDoesNotExist(): void
    {
        $this->expectException(OrganisationAccessNotFoundException::class);
        $this->useCase(self::requested('olga'))->execute(new DecideOrganisationAccessRequest('chloe', 'a2', 'revoke', 'Curiosité'));
    }

    private function useCase(OrganisationAccess $access): DecideOrganisationAccessUseCase
    {
        $now = new \DateTimeImmutable('2026-12-23');
        $france = StructureId::make('fr');
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturnCallback(static function (AccountId $id) use ($now): Account {
            $account = Account::register($id, new EmailAddress($id->value().'@adess.test'), new Label(ucfirst($id->value())), new PasswordHash('h'), new LanguageCode('fr'), $now);
            $account->setStatus(AccountStatus::Active);

            return SecondFactor::enrol($account);
        });
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('find')->willReturnCallback(static fn (AccountId $id): ?Habilitation => match ($id->value()) {
            'marc' => new Habilitation(HabilitationId::make('h1'), $id, $france, HabilitationRole::Admin, $id, $now),
            'chloe' => new Habilitation(HabilitationId::make('h2'), $id, $france, HabilitationRole::Coordinator, $id, $now),
            default => null,
        });
        $accessControl = new AccessControl($accounts, $habilitations, ...AccessRegisters::dependencies());

        $organisation = new Organisation(OrganisationId::make('o'), $france, new Label('Organisation fictive'), new Label('FICTIF-001'), AccountId::make('marc'), $now);
        $organisation->admit(new Label('Convention fictive'));
        $representative = OrganisationAccess::designate(OrganisationAccessId::make('a1'), $organisation->id(), 1, AccountId::make('olga'), new Label('Désignation fictive'), new Day('2027-06-30'), AccountId::make('marc'), $now);
        $representative->accept($now);
        $organisations = $this->createStub(OrganisationRepositoryInterface::class);
        $organisations->method('get')->willReturn($organisation);
        $organisations->method('getAccess')->willReturn($access);
        $organisations->method('accessesOfAccount')->willReturnCallback(static fn (AccountId $id): array => 'olga' === $id->value() ? [$representative] : []);
        $organisations->method('addEvent')->willReturnCallback(function (OrganisationEvent $event): void {
            $this->events[] = $event->kind();
        });
        $transaction = $this->createStub(TransactionInterface::class);
        $transaction->method('run')->willReturnCallback(static fn (callable $operation): mixed => $operation());
        $ids = $this->createStub(IdGeneratorInterface::class);
        $ids->method('generate')->willReturn('new-id');
        $validator = $this->createStub(IdValidatorInterface::class);
        $validator->method('isValid')->willReturn(true);
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn($now);
        $control = new OrganisationAccessControl($accessControl, new CompetentAuthority($this->createStub(MandateRepositoryInterface::class), $accounts, $clock), $organisations, $validator, $clock);

        return new DecideOrganisationAccessUseCase($accessControl, $control, $organisations, new OrganisationJournal($organisations, $transaction, $ids), new OrganisationPresenter($control, new EligibilityConditions($organisations, $clock), $organisations, $accounts, $clock), $validator, $clock);
    }

    private static function requested(string $by): OrganisationAccess
    {
        return OrganisationAccess::request(OrganisationAccessId::make('a2'), OrganisationId::make('o'), 2, AccountId::make('omar'), new Day('2027-06-30'), AccountId::make($by), new \DateTimeImmutable('2026-12-23'));
    }
}
