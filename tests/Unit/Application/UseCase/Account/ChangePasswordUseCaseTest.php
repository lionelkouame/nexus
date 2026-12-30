<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Account;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\Account\ChangePassword\ChangePasswordRequest;
use App\Application\UseCase\Account\ChangePassword\ChangePasswordUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Exception\Account\IdentityChecksSuspendedException;
use App\Domain\Exception\Account\InvalidPasswordChangeException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Security\PasswordHasherInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Account\PlainPassword;
use App\Domain\ValueObject\Decision\DecisionKind;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Tests\Support\AccessRegisters;
use PHPUnit\Framework\TestCase;

final class ChangePasswordUseCaseTest extends TestCase
{
    private const string CURRENT = 'mot-de-passe-actuel';
    private const string NEW = 'nouveau-mot-de-passe';

    private Account $lea;

    /**
     * @var list<DecisionRecord>
     */
    private array $recorded = [];

    protected function setUp(): void
    {
        $this->lea = Account::register(AccountId::make('lea'), new EmailAddress('lea@adess.test'), new Label('Léa'), new PasswordHash('#'.self::CURRENT), new LanguageCode('fr'), new \DateTimeImmutable('2026-12-01'));
        $this->lea->setStatus(AccountStatus::Active);
    }

    public function testItChangesThePasswordClosesTheSessionsAndKeepsATrace(): void
    {
        $this->useCase()->execute(new ChangePasswordRequest('lea', self::CURRENT, self::NEW));

        self::assertSame('#'.self::NEW, $this->lea->passwordHash()->value());
        self::assertSame(1, $this->lea->sessionGeneration());
        self::assertCount(1, $this->recorded);
        self::assertSame(DecisionKind::PasswordChanged, $this->recorded[0]->kind());
    }

    public function testAWrongCurrentPasswordChangesNothingAndCounts(): void
    {
        for ($i = 0; $i < Account::MAX_FAILED_CHECKS; ++$i) {
            try {
                $this->useCase()->execute(new ChangePasswordRequest('lea', 'faux', self::NEW));
                self::fail('It must be refused.');
            } catch (InvalidPasswordChangeException) {
            }
        }
        self::assertSame('#'.self::CURRENT, $this->lea->passwordHash()->value());
        self::assertSame(0, $this->lea->sessionGeneration());
        self::assertSame([], $this->recorded);

        $this->expectException(IdentityChecksSuspendedException::class);
        $this->useCase()->execute(new ChangePasswordRequest('lea', self::CURRENT, self::NEW));
    }

    private function useCase(): ChangePasswordUseCase
    {
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturn($this->lea);
        $hasher = $this->createStub(PasswordHasherInterface::class);
        $hasher->method('hash')->willReturnCallback(static fn (PlainPassword $password): PasswordHash => new PasswordHash('#'.$password->value()));
        $hasher->method('verify')->willReturnCallback(static fn (PasswordHash $hash, string $password): bool => $hash->value() === '#'.$password);
        $decisions = $this->createStub(DecisionRecordRepositoryInterface::class);
        $decisions->method('add')->willReturnCallback(function (DecisionRecord $record): void {
            $this->recorded[] = $record;
        });
        $transaction = $this->createStub(TransactionInterface::class);
        $transaction->method('run')->willReturnCallback(static fn (callable $operation): mixed => $operation());
        $ids = $this->createStub(IdGeneratorInterface::class);
        $ids->method('generate')->willReturn('decision');
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-30'));

        return new ChangePasswordUseCase(new AccessControl($accounts, $this->createStub(HabilitationRepositoryInterface::class), ...AccessRegisters::dependencies()), $accounts, $hasher, $decisions, $transaction, $ids, $clock);
    }
}
