<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Publication\PublicationAccess;
use App\Application\Service\Security\AccessControl;
use App\Domain\Exception\Publication\PublicationSlugAlreadyUsedException;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Identity\IdValidatorInterface;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\Port\Repository\BlogCategoryRepositoryInterface;
use App\Domain\Port\Repository\HabilitationRepositoryInterface;
use App\Domain\Port\Repository\MediaRepositoryInterface;
use App\Domain\Port\Repository\PublicationRepositoryInterface;
use App\Domain\Port\Repository\PublicationRevisionRepositoryInterface;
use App\Domain\Port\Workflow\WorkflowEngineInterface;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageCode;
use App\Domain\ValueObject\Shared\Slug;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\TestCase;

final class PublicationAccessTest extends TestCase
{
    public function testAFreeSlugIsDerivedFromTheTitleAndNumberedWhenTaken(): void
    {
        $access = self::access(['collecte-d-hiver', 'collecte-d-hiver-2']);

        self::assertSame('collecte-d-hiver-3', $access->freeSlug(StructureId::make('s'), new LanguageCode('fr'), new Label('Collecte d\'hiver'), null)->value());
        self::assertSame('premiers-secours', $access->freeSlug(StructureId::make('s'), new LanguageCode('fr'), new Label('Premiers secours'), '')->value());
        self::assertSame('mon-adresse', $access->freeSlug(StructureId::make('s'), new LanguageCode('fr'), new Label('Titre'), 'mon-adresse')->value());
    }

    public function testARequestedSlugAlreadyUsedIsRefused(): void
    {
        $this->expectException(PublicationSlugAlreadyUsedException::class);
        self::access(['collecte'])->freeSlug(StructureId::make('s'), new LanguageCode('fr'), new Label('Titre'), 'collecte');
    }

    /**
     * @param list<string> $taken
     */
    private static function access(array $taken): PublicationAccess
    {
        $publications = self::createStub(PublicationRepositoryInterface::class);
        $publications->method('slugTaken')->willReturnCallback(static fn (StructureId $structure, LanguageCode $language, Slug $slug): bool => \in_array($slug->value(), $taken, true));

        return new PublicationAccess($publications, self::createStub(BlogCategoryRepositoryInterface::class), self::createStub(PublicationRevisionRepositoryInterface::class), self::createStub(MediaRepositoryInterface::class), new AccessControl(self::createStub(AccountRepositoryInterface::class), self::createStub(HabilitationRepositoryInterface::class), ...\App\Tests\Support\NoExceptionalAccess::dependencies()), self::createStub(WorkflowEngineInterface::class), self::createStub(IdGeneratorInterface::class), self::createStub(IdValidatorInterface::class));
    }
}
