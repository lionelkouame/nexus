<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Account;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\Account\RevokeSessions\RevokeSessionsRequest;
use App\Application\UseCase\Account\RevokeSessions\RevokeSessionsUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Exception\Account\AccountNotFoundException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Decision\DecisionKind;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\TestCase;

final class RevokeSessionsUseCaseTest extends TestCase
{
    private Account $admin;
    private Account $lea;
    private Account $marc;

    /**
     * @var list<DecisionRecord>
     */
    private array $recorded = [];

    protected function setUp(): void
    {
        $now = new \DateTimeImmutable('2026-12-01');
        $this->admin = SecondFactor::enrol(Account::platformAdministrator(AccountId::make('admin'), new EmailAddress('admin@adess.test'), new Label('Admin'), new PasswordHash('h'), new LanguageCode('fr'), $now));
        $this->lea = Account::register(AccountId::make('lea'), new EmailAddress('lea@adess.test'), new Label('Léa'), new PasswordHash('h'), new LanguageCode('fr'), $now);
        $this->lea->setStatus(AccountStatus::Active);
        $this->marc = Account::register(AccountId::make('marc'), new EmailAddress('marc@adess.test'), new Label('Marc'), new PasswordHash('h'), new LanguageCode('fr'), $now);
        $this->marc->setStatus(AccountStatus::Active);
    }

    public function testAPersonClosesTheirOwnSessions(): void
    {
        $this->useCase()->execute(new RevokeSessionsRequest('lea', 'lea'));

        self::assertSame(1, $this->lea->sessionGeneration());
        self::assertCount(1, $this->recorded, 'The revocation is kept in the history.');
        self::assertSame(DecisionKind::SessionsRevoked, $this->recorded[0]->kind());
        self::assertSame(['lea', 'lea'], [$this->recorded[0]->accountId()->value(), $this->recorded[0]->decidedBy()->value()]);
    }

    public function testAPlatformAdministratorClosesTheSessionsOfAnAccount(): void
    {
        $this->useCase()->execute(new RevokeSessionsRequest('admin', 'lea'));
        $this->useCase()->execute(new RevokeSessionsRequest('admin', 'lea'));

        self::assertSame(2, $this->lea->sessionGeneration(), 'Each revocation ends the sessions opened before it.');
        self::assertSame('admin', $this->recorded[0]->decidedBy()->value());
    }

    public function testAMemberDoesNotCloseTheSessionsOfSomeoneElse(): void
    {
        $this->expectException(ActionNotAllowedException::class);
        $this->useCase()->execute(new RevokeSessionsRequest('marc', 'lea'));
    }

    public function testAnUnknownAccountIsNotFound(): void
    {
        $this->expectException(AccountNotFoundException::class);
        $this->useCase()->execute(new RevokeSessionsRequest('admin', 'nobody'));
    }

    private function useCase(): RevokeSessionsUseCase
    {
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturnCallback(fn (AccountId $id): Account => match ($id->value()) {
            'admin' => $this->admin,
            'lea' => $this->lea,
            'marc' => $this->marc,
            default => throw AccountNotFoundException::withId($id->value()),
        });
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-11'));
        $decisions = $this->createStub(DecisionRecordRepositoryInterface::class);
        $decisions->method('add')->willReturnCallback(function (DecisionRecord $record): void {
            $this->recorded[] = $record;
        });
        $transaction = $this->createStub(TransactionInterface::class);
        $transaction->method('run')->willReturnCallback(static fn (callable $operation): mixed => $operation());
        $ids = $this->createStub(IdGeneratorInterface::class);
        $ids->method('generate')->willReturn('decision');

        return new RevokeSessionsUseCase($accounts, new AccessControl($accounts, $this->createStub(HabilitationRepositoryInterface::class), ...\App\Tests\Support\AccessRegisters::dependencies()), $decisions, $transaction, $ids, $clock);
    }
}
