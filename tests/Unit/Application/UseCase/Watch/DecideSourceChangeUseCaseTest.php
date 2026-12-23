<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Watch;

use App\Application\Service\Security\AccessControl;
use App\Application\Service\Watch\WatchedSourcePresenter;
use App\Application\Service\Watch\WatchJournal;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeRequest;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\Habilitation;
use App\Domain\Entity\SourceChange;
use App\Domain\Entity\SourceEvent;
use App\Domain\Entity\WatchedSource;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Watch\InvalidWatchException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\ChangeDates;
use App\Domain\ValueObject\Watch\ChangeNature;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\CheckFrequency;
use App\Domain\ValueObject\Watch\SourceAddress;
use App\Domain\ValueObject\Watch\SourceChangeId;
use App\Domain\ValueObject\Watch\SourceEventKind;
use App\Domain\ValueObject\Watch\WatchedSourceId;
use App\Tests\Support\AccessRegisters;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\TestCase;

final class DecideSourceChangeUseCaseTest extends TestCase
{
    /** @var list<SourceEvent> */
    private array $events = [];

    public function testNobodyValidatesTheChangeTheyReported(): void
    {
        $change = self::change(2);
        try {
            $this->useCase($change)->execute(new DecideSourceChangeRequest('chloe', 'c2', 'validate'));
            self::fail('The author validated their own change.');
        } catch (ActionNotAllowedException) {
        }
        self::assertSame(ChangeStatus::ToVerify, $change->status());
        self::assertSame([], $this->events);
    }

    public function testValidatingTheContentDoesNotMakeItTheReference(): void
    {
        $change = self::change(2);
        $this->useCase($change)->execute(new DecideSourceChangeRequest('remi', 'c2', 'validate'));
        self::assertSame(ChangeStatus::Validated, $change->status());

        $this->expectException(ActionNotAllowedException::class);
        $this->useCase($change)->execute(new DecideSourceChangeRequest('remi', 'c2', 'activate'));
    }

    public function testANewReferenceReplacesTheOneInUseAndBothStepsAreTraced(): void
    {
        $current = self::change(1);
        $current->validate();
        $current->activate(new \DateTimeImmutable('2026-12-02'));
        $next = self::change(2);
        $next->validate();

        $this->useCase($next, $current)->execute(new DecideSourceChangeRequest('marc', 'c2', 'activate'));

        self::assertSame(ChangeStatus::Active, $next->status());
        self::assertSame(ChangeStatus::Replaced, $current->status());
        self::assertSame([[SourceEventKind::ChangeReplaced, 1], [SourceEventKind::ChangeActivated, 2]], array_map(static fn (SourceEvent $event): array => [$event->kind(), $event->changeNumber()], $this->events));
    }

    public function testAWithdrawalGivesItsReason(): void
    {
        $change = self::change(2);
        $change->validate();

        $this->expectException(InvalidWatchException::class);
        $this->useCase($change)->execute(new DecideSourceChangeRequest('marc', 'c2', 'withdraw', ' '));
    }

    private function useCase(SourceChange $change, ?SourceChange $active = null): DecideSourceChangeUseCase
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
        $habilitations->method('find')->willReturnCallback(static fn (AccountId $id): Habilitation => new Habilitation(HabilitationId::make('h-'.$id->value()), $id, $france, 'marc' === $id->value() ? HabilitationRole::Admin : HabilitationRole::Coordinator, $id, $now));
        $accessControl = new AccessControl($accounts, $habilitations, ...AccessRegisters::dependencies());

        $source = new WatchedSource(WatchedSourceId::make('s'), $france, new Label('Source fictive'), new Label('Organisme fictif'), new SourceAddress('https://source.example/'), new Label('France'), CheckFrequency::Monthly, AccountId::make('chloe'), $now);
        $source->authorise($now);
        $sources = $this->createStub(WatchedSourceRepositoryInterface::class);
        $sources->method('getChange')->willReturn($change);
        $sources->method('get')->willReturn($source);
        $sources->method('changesWithStatus')->willReturn(null === $active ? [] : [$active]);
        $sources->method('addEvent')->willReturnCallback(function (SourceEvent $event): void {
            $this->events[] = $event;
        });
        $transaction = $this->createStub(TransactionInterface::class);
        $transaction->method('run')->willReturnCallback(static fn (callable $operation): mixed => $operation());
        $ids = $this->createStub(IdGeneratorInterface::class);
        $ids->method('generate')->willReturn('new-id');
        $validator = $this->createStub(IdValidatorInterface::class);
        $validator->method('isValid')->willReturn(true);
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn($now);

        return new DecideSourceChangeUseCase($accessControl, new WatchedSourcePresenter($accessControl, $sources, $accounts, $validator, $clock), $sources, new WatchJournal($sources, $transaction, $ids), $validator, $clock);
    }

    private static function change(int $number): SourceChange
    {
        return new SourceChange(SourceChangeId::make('c'.$number), WatchedSourceId::make('s'), $number, ChangeNature::Modification, new Label('REF-01 v'.$number), new Text('Changement fictif.'), null, new ChangeDates(), AccountId::make('chloe'), new \DateTimeImmutable('2026-12-01'));
    }
}
