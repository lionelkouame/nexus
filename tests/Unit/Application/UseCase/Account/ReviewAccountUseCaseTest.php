<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Account;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\Account\ReviewAccount\ReviewAccountRequest;
use App\Application\UseCase\Account\ReviewAccount\ReviewAccountUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\DecisionRecord;
use App\Domain\Event\Account\AccountReviewed;
use App\Domain\Exception\InvalidValueException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Event\DomainEventPublisherInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DecisionRecordRepositoryInterface;
use App\Domain\Port\Workflow\WorkflowEngineInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Decision\DecisionKind;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\TestCase;

final class ReviewAccountUseCaseTest extends TestCase
{
    private Account $admin;
    private Account $member;

    /**
     * @var list<DecisionRecord>
     */
    private array $recorded = [];

    protected function setUp(): void
    {
        $now = new \DateTimeImmutable('2026-12-01');
        $this->admin = SecondFactor::enrol(Account::platformAdministrator(AccountId::make('admin'), new EmailAddress('admin@adess.test'), new Label('Admin'), new PasswordHash('h'), new LanguageCode('fr'), $now));
        $this->member = Account::register(AccountId::make('lea'), new EmailAddress('lea@adess.test'), new Label('Léa'), new PasswordHash('h'), new LanguageCode('fr'), $now);
    }

    public function testAPlatformAdministratorValidatesAPendingAccount(): void
    {
        $workflow = $this->createMock(WorkflowEngineInterface::class);
        $workflow->expects(self::once())->method('apply')->with('account', $this->member, 'validate')
            ->willReturnCallback(fn () => $this->member->setStatus(AccountStatus::Active));
        $events = $this->createMock(DomainEventPublisherInterface::class);
        $events->expects(self::once())->method('publish')->with(self::isInstanceOf(AccountReviewed::class));

        $account = $this->useCase($workflow, $events)->execute(new ReviewAccountRequest('admin', 'lea', 'validate'))->readModel;

        self::assertSame('active', $account->status);
        self::assertNotNull($this->member->reviewedAt());
        self::assertCount(1, $this->recorded, 'The decision is kept in the history.');
        self::assertSame(DecisionKind::AccountValidated, $this->recorded[0]->kind());
        self::assertSame(['pending', 'active', 'admin', 'lea'], [$this->recorded[0]->previousValue()?->value(), $this->recorded[0]->newValue()?->value(), $this->recorded[0]->decidedBy()->value(), $this->recorded[0]->accountId()->value()]);
    }

    public function testAMemberCannotReviewAccounts(): void
    {
        $this->member->setStatus(AccountStatus::Active);

        $this->expectException(ActionNotAllowedException::class);
        $this->useCase($this->createStub(WorkflowEngineInterface::class), $this->createStub(DomainEventPublisherInterface::class))
            ->execute(new ReviewAccountRequest('lea', 'admin', 'suspend'));
    }

    public function testAnAdministratorDoesNotReviewTheirOwnAccount(): void
    {
        $this->expectException(ActionNotAllowedException::class);
        $this->useCase($this->createStub(WorkflowEngineInterface::class), $this->createStub(DomainEventPublisherInterface::class))
            ->execute(new ReviewAccountRequest('admin', 'admin', 'suspend'));
    }

    public function testAnUnknownDecisionIsRejected(): void
    {
        $this->expectException(InvalidValueException::class);
        $this->useCase($this->createStub(WorkflowEngineInterface::class), $this->createStub(DomainEventPublisherInterface::class))
            ->execute(new ReviewAccountRequest('admin', 'lea', 'delete'));
    }

    private function useCase(WorkflowEngineInterface $workflow, DomainEventPublisherInterface $events): ReviewAccountUseCase
    {
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturnCallback(fn (AccountId $id): Account => 'admin' === $id->value() ? $this->admin : $this->member);
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-02'));

        $decisions = $this->createStub(DecisionRecordRepositoryInterface::class);
        $decisions->method('add')->willReturnCallback(function (DecisionRecord $record): void {
            $this->recorded[] = $record;
        });
        $transaction = $this->createStub(TransactionInterface::class);
        $transaction->method('run')->willReturnCallback(static fn (callable $operation): mixed => $operation());
        $ids = $this->createStub(IdGeneratorInterface::class);
        $ids->method('generate')->willReturn('decision');

        return new ReviewAccountUseCase($accounts, new AccessControl($accounts, $this->createStub(\App\Domain\Port\Repository\HabilitationRepositoryInterface::class), ...\App\Tests\Support\AccessRegisters::dependencies()), $workflow, $clock, $events, $decisions, $transaction, $ids);
    }
}
