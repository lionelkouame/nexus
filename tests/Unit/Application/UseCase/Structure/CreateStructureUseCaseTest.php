<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Structure;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\Structure\CreateStructure\CreateStructureRequest;
use App\Application\UseCase\Structure\CreateStructure\CreateStructureUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\Structure;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\Exception\Structure\InvalidStructureHierarchyException;
use App\Domain\Exception\Structure\StructureAlreadyExistsException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Shared\LanguageList;
use App\Domain\ValueObject\Structure\StructureCode;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\TestCase;

final class CreateStructureUseCaseTest extends TestCase
{
    public function testItCreatesTheInternationalStructure(): void
    {
        $repository = $this->createMock(StructureRepositoryInterface::class);
        $repository->method('findInternational')->willReturn(null);
        $repository->expects(self::once())->method('save');

        $structure = $this->useCase($repository)->execute(new CreateStructureRequest('admin', 'ADESS-INT', 'ADESS International', 'international', ['en', 'fr']))->readModel;

        self::assertSame('international', $structure->type);
        self::assertSame('en', $structure->defaultLanguage);
        self::assertNull($structure->parentId);
    }

    public function testThereIsOnlyOneInternationalStructure(): void
    {
        $repository = $this->createStub(StructureRepositoryInterface::class);
        $repository->method('findInternational')->willReturn(self::international());

        $this->expectException(StructureAlreadyExistsException::class);
        $this->useCase($repository)->execute(new CreateStructureRequest('admin', 'ADESS-INT2', 'Other', 'international', ['en']));
    }

    public function testANationalAssociationNeedsACountryAndTheInternationalParent(): void
    {
        $international = self::international();
        $repository = $this->createStub(StructureRepositoryInterface::class);
        $repository->method('get')->willReturn($international);

        $france = $this->useCase($repository)->execute(new CreateStructureRequest('admin', 'ADESS-FR', 'ADESS France', 'national', ['fr'], 'FR', 'int'))->readModel;
        self::assertSame('int', $france->parentId);
        self::assertSame('FR', $france->country);

        $this->expectException(InvalidStructureHierarchyException::class);
        $this->useCase($repository)->execute(new CreateStructureRequest('admin', 'ADESS-BE', 'ADESS Belgique', 'national', ['fr'], null, 'int'));
    }

    public function testOnlyAPlatformAdministratorCreatesAStructure(): void
    {
        $repository = $this->createMock(StructureRepositoryInterface::class);
        $repository->expects(self::never())->method('save');

        $this->expectException(ActionNotAllowedException::class);
        $this->useCase($repository)->execute(new CreateStructureRequest('lea', 'ADESS-INT', 'ADESS International', 'international', ['en', 'fr']));
    }

    private function useCase(StructureRepositoryInterface $repository): CreateStructureUseCase
    {
        $now = new \DateTimeImmutable('2026-12-01');
        $admin = SecondFactor::enrol(Account::platformAdministrator(AccountId::make('admin'), new EmailAddress('admin@adess.test'), new Label('Admin'), new PasswordHash('h'), new LanguageCode('fr'), $now));
        $member = Account::register(AccountId::make('lea'), new EmailAddress('lea@adess.test'), new Label('Léa'), new PasswordHash('h'), new LanguageCode('fr'), $now);
        $member->setStatus(AccountStatus::Active);
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturnCallback(static fn (AccountId $id): Account => 'admin' === $id->value() ? $admin : $member);
        $ids = $this->createStub(IdGeneratorInterface::class);
        $ids->method('generate')->willReturn('new-id');
        $validator = $this->createStub(IdValidatorInterface::class);
        $validator->method('isValid')->willReturn(true);
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-01'));

        return new CreateStructureUseCase(new AccessControl($accounts, $this->createStub(HabilitationRepositoryInterface::class), ...\App\Tests\Support\AccessRegisters::dependencies()), $repository, $ids, $validator, $clock);
    }

    private static function international(): Structure
    {
        return Structure::international(StructureId::make('int'), new StructureCode('ADESS-INT'), new Label('ADESS International'), new LanguageList(['en', 'fr']), new \DateTimeImmutable());
    }
}
