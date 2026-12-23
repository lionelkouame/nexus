<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Document;

use App\Application\Service\Document\DocumentPresenter;
use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\Document\ChangeDocumentVersionStatus\ChangeDocumentVersionStatusRequest;
use App\Application\UseCase\Document\ChangeDocumentVersionStatus\ChangeDocumentVersionStatusUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\Document;
use App\Domain\Entity\DocumentEvent;
use App\Domain\Entity\DocumentVersion;
use App\Domain\Entity\Habilitation;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Persistence\TransactionInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\DocumentRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Document\DocumentEventKind;
use App\Domain\ValueObject\Document\DocumentId;
use App\Domain\ValueObject\Document\DocumentVersionId;
use App\Domain\ValueObject\Document\DocumentVersionStatus;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Support\AccessRegisters;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\TestCase;

final class ChangeDocumentVersionStatusUseCaseTest extends TestCase
{
    /** @var list<DocumentEvent> */
    private array $events = [];

    public function testAnotherAdministratorApprovesTheVersion(): void
    {
        $version = self::version(2, 'chloe');

        $this->useCase($version, null)->execute(new ChangeDocumentVersionStatusRequest('marc', 'v2', 'approve'));

        self::assertSame(DocumentVersionStatus::Approved, $version->status());
        self::assertSame([DocumentEventKind::VersionApproved], array_map(static fn (DocumentEvent $event): DocumentEventKind => $event->kind(), $this->events));
    }

    public function testNobodyApprovesAVersionTheyWrote(): void
    {
        $version = self::version(2, 'marc');

        try {
            $this->useCase($version, null)->execute(new ChangeDocumentVersionStatusRequest('marc', 'v2', 'approve'));
            self::fail('The author approved their own version.');
        } catch (ActionNotAllowedException) {
        }
        self::assertSame(DocumentVersionStatus::Preparatory, $version->status());
        self::assertSame([], $this->events);
    }

    public function testBringingAVersionIntoForceReplacesTheOneInForce(): void
    {
        $current = self::version(1, 'chloe');
        $current->approve(AccountId::make('marc'));
        $current->bringIntoForce(new \DateTimeImmutable('2026-12-01'));
        $next = self::version(2, 'chloe');
        $next->approve(AccountId::make('marc'));

        $this->useCase($next, $current)->execute(new ChangeDocumentVersionStatusRequest('marc', 'v2', 'bring_into_force'));

        self::assertSame(DocumentVersionStatus::InForce, $next->status());
        self::assertSame(DocumentVersionStatus::Replaced, $current->status());
        self::assertEquals(new \DateTimeImmutable('2026-12-13'), $next->effectiveFrom());
        self::assertSame([DocumentEventKind::VersionReplaced, DocumentEventKind::VersionInForce], array_map(static fn (DocumentEvent $event): DocumentEventKind => $event->kind(), $this->events));
    }

    private function useCase(DocumentVersion $version, ?DocumentVersion $inForce): ChangeDocumentVersionStatusUseCase
    {
        $now = new \DateTimeImmutable('2026-12-13');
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

        $documents = $this->createStub(DocumentRepositoryInterface::class);
        $documents->method('getVersion')->willReturn($version);
        $documents->method('get')->willReturn(new Document(DocumentId::make('doc'), $france, new Label('CH-01'), new Label('Charte'), null, AccountId::make('chloe'), $now));
        $documents->method('findVersion')->willReturn($inForce);
        $documents->method('addEvent')->willReturnCallback(function (DocumentEvent $event): void {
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

        return new ChangeDocumentVersionStatusUseCase($accessControl, $documents, new DocumentPresenter($accessControl, $documents, $accounts), $transaction, $ids, $validator, $clock);
    }

    private static function version(int $number, string $author): DocumentVersion
    {
        return new DocumentVersion(DocumentVersionId::make('v'.$number), DocumentId::make('doc'), $number, new Text('Texte fictif.'), AccountId::make($author), new \DateTimeImmutable('2026-12-01'));
    }
}
