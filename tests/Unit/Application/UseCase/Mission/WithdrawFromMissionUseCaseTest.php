<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Mission;

use App\Application\Service\Mission\MissionAccess;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\Mission\WithdrawFromMission\WithdrawFromMissionRequest;
use App\Application\UseCase\Mission\WithdrawFromMission\WithdrawFromMissionUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\Habilitation;
use App\Domain\Entity\Mission;
use App\Domain\Entity\Notification;
use App\Domain\Entity\Participation;
use App\Domain\Exception\Mission\InvalidAssignmentException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Mission\ParticipationId;
use App\Domain\ValueObject\Notification\NotificationType;
use App\Domain\ValueObject\Project\ProjectId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Support\AccessRegisters;
use PHPUnit\Framework\TestCase;

/**
 * Chloé coordinates, Léa is assigned to the mission, Noé is a member.
 */
final class WithdrawFromMissionUseCaseTest extends TestCase
{
    /** @var list<array{string, NotificationType}> */
    private array $told = [];

    public function testAParticipantWithdrawsAndTheCoordinationIsTold(): void
    {
        self::assertSame('withdrawn', $this->useCase()->execute(new WithdrawFromMissionRequest('lea', 'm'))->readModel->status);
        self::assertSame([['chloe', NotificationType::MissionWithdrawal]], $this->told);
    }

    public function testACoordinatorReleasesAParticipantWhoIsTold(): void
    {
        self::assertSame('withdrawn', $this->useCase()->execute(new WithdrawFromMissionRequest('chloe', 'm', 'lea'))->readModel->status);
        self::assertSame([['lea', NotificationType::MissionReleased]], $this->told);
    }

    public function testAMemberReleasesNobodyElse(): void
    {
        $this->expectException(ActionNotAllowedException::class);
        $this->useCase()->execute(new WithdrawFromMissionRequest('noe', 'm', 'lea'));
    }

    public function testNobodyWithdrawsFromAMissionTheyDoNotTakePartIn(): void
    {
        $this->expectException(InvalidAssignmentException::class);
        $this->useCase()->execute(new WithdrawFromMissionRequest('noe', 'm'));
    }

    private function useCase(): WithdrawFromMissionUseCase
    {
        $now = new \DateTimeImmutable('2026-12-23');
        $france = StructureId::make('fr');
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturnCallback(static function (AccountId $id) use ($now): Account {
            $account = Account::register($id, new EmailAddress($id->value().'@adess.test'), new Label(ucfirst($id->value())), new PasswordHash('h'), new LanguageCode('fr'), $now);
            $account->setStatus(AccountStatus::Active);

            return $account;
        });
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('find')->willReturnCallback(static fn (AccountId $id): Habilitation => new Habilitation(HabilitationId::make('h'), $id, $france, 'chloe' === $id->value() ? HabilitationRole::Coordinator : HabilitationRole::Member, $id, $now));
        $accessControl = new AccessControl($accounts, $habilitations, ...AccessRegisters::dependencies());
        $participation = Participation::assignDirectly(ParticipationId::make('p'), MissionId::make('m'), AccountId::make('lea'), AccountId::make('chloe'), $now);
        $missions = $this->createStub(MissionRepositoryInterface::class);
        $missions->method('get')->willReturn(new Mission(MissionId::make('m'), ProjectId::make('p'), $france, new Label('Guide'), new Text('Fictif'), new Day('2027-01-31'), null, AccountId::make('chloe'), $now));
        $missions->method('findParticipation')->willReturnCallback(static fn (MissionId $mission, AccountId $id): ?Participation => 'lea' === $id->value() ? $participation : null);
        $notifications = $this->createStub(NotificationRepositoryInterface::class);
        $notifications->method('save')->willReturnCallback(function (Notification $notification): void {
            $this->told[] = [$notification->accountId()->value(), $notification->type()];
        });
        $transaction = $this->createStub(TransactionInterface::class);
        $transaction->method('run')->willReturnCallback(static fn (callable $operation): mixed => $operation());
        $ids = $this->createStub(IdGeneratorInterface::class);
        $ids->method('generate')->willReturn('new-id');
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn($now);

        return new WithdrawFromMissionUseCase($accessControl, new MissionAccess($missions, $accessControl), $accounts, $missions, $notifications, $transaction, $ids, $clock);
    }
}
