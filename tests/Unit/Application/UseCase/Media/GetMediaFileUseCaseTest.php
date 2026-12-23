<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\UseCase\Media;

use App\Application\Service\Security\AccessControl;
use App\Application\UseCase\Media\GetMediaFile\GetMediaFileRequest;
use App\Application\UseCase\Media\GetMediaFile\GetMediaFileUseCase;
use App\Domain\Entity\Account;
use App\Domain\Entity\Habilitation;
use App\Domain\Entity\Media;
use App\Domain\Exception\Media\MediaNotFoundException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Media\MediaStorageInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MediaRepositoryInterface;
use App\Domain\Port\Repository\PublicationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Account\PasswordHash;
use App\Domain\ValueObject\Habilitation\HabilitationId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Media\ImageFacts;
use App\Domain\ValueObject\Media\MediaId;
use App\Domain\ValueObject\Media\MediaType;
use App\Domain\ValueObject\Shared\EmailAddress;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Support\SecondFactor;
use PHPUnit\Framework\TestCase;

final class GetMediaFileUseCaseTest extends TestCase
{
    private const string KEY = '2026/12/01a255b4-7552-78d8-8da0-9c1a04a7363b.png';

    public function testACoordinatorOfTheStructureSeesAnUnpublishedImage(): void
    {
        $file = $this->useCase(['coord' => HabilitationRole::Coordinator])->execute(new GetMediaFileRequest('coord', self::KEY))->readModel;

        self::assertSame(['bytes', 'image/png', false], [$file->contents, $file->mimeType, $file->public]);
    }

    /**
     * @return iterable<string, array{?string}>
     */
    public static function outsiders(): iterable
    {
        yield 'anonymous visitor' => [null];
        yield 'member, not coordinator' => ['member'];
        yield 'platform administrator without habilitation' => ['platform'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('outsiders')]
    public function testAnUnpublishedImageDoesNotExistForAnyoneElse(?string $actorId): void
    {
        $this->expectException(MediaNotFoundException::class);
        $this->useCase(['member' => HabilitationRole::Member])->execute(new GetMediaFileRequest($actorId, self::KEY));
    }

    /**
     * @param array<string, HabilitationRole> $roles in the media's structure
     */
    private function useCase(array $roles): GetMediaFileUseCase
    {
        $france = StructureId::make('fr');
        $accounts = $this->createStub(AccountRepositoryInterface::class);
        $accounts->method('get')->willReturnCallback(static fn (AccountId $id): Account => self::account($id->value()));
        $habilitations = $this->createStub(HabilitationRepositoryInterface::class);
        $habilitations->method('find')->willReturnCallback(static fn (AccountId $account, StructureId $structure): ?Habilitation => isset($roles[$account->value()]) && $structure->equals($france)
            ? new Habilitation(HabilitationId::make('h'), $account, $structure, $roles[$account->value()], $account, new \DateTimeImmutable())
            : null);
        $media = $this->createStub(MediaRepositoryInterface::class);
        $media->method('getByStorageKey')->willReturn(Media::upload(MediaId::make('m'), $france, self::KEY, new Label('affiche.png'), MediaType::Png, 5, new ImageFacts('image/png', 1, 1), new Label('Affiche'), AccountId::make('coord'), new \DateTimeImmutable()));
        $publications = $this->createStub(PublicationRepositoryInterface::class);
        $publications->method('publishedOfStructure')->willReturn([]);
        $storage = $this->createStub(MediaStorageInterface::class);
        $storage->method('read')->willReturn('bytes');
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable());

        return new GetMediaFileUseCase(new AccessControl($accounts, $habilitations, ...\App\Tests\Support\AccessRegisters::dependencies()), $media, $publications, $storage, $clock);
    }

    private static function account(string $id): Account
    {
        if ('platform' === $id) {
            return SecondFactor::enrol(Account::platformAdministrator(AccountId::make($id), new EmailAddress('admin@adess.test'), new Label('Admin'), new PasswordHash('h'), new LanguageCode('fr'), new \DateTimeImmutable()));
        }
        $account = Account::register(AccountId::make($id), new EmailAddress($id.'@adess.test'), new Label($id), new PasswordHash('h'), new LanguageCode('fr'), new \DateTimeImmutable());
        $account->setStatus(AccountStatus::Active);

        return $account;
    }
}
