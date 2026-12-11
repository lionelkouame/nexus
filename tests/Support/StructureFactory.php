<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Entity\Structure;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\StructureRepositoryInterface;
use App\Domain\ValueObject\Shared\CountryCode;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\LanguageList;
use App\Domain\ValueObject\Structure\StructureCode;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * Builds the ADESS network for tests: ADESS International and national associations. The
 * structures are stored directly, as a test arrangement; creating one through the application
 * is a platform administrator's decision, tested on its own (CreateStructureUseCaseTest, API).
 */
final readonly class StructureFactory
{
    public function __construct(
        private StructureRepositoryInterface $structures,
        private IdGeneratorInterface $idGenerator,
    ) {}

    /**
     * @return array{international: string, france: string, belgium: string}
     */
    public function network(): array
    {
        $international = $this->create('ADESS-INT', 'ADESS International', ['en', 'fr']);
        $france = $this->create('ADESS-FR', 'ADESS France', ['fr'], 'FR', $international);
        $belgium = $this->create('ADESS-BE', 'ADESS Belgique', ['fr', 'nl'], 'BE', $international);

        return ['international' => $international, 'france' => $france, 'belgium' => $belgium];
    }

    /**
     * ADESS International when $country is null, otherwise a national association attached to $parentId.
     *
     * @param list<string> $languages
     */
    public function create(string $code, string $name, array $languages, ?string $country = null, ?string $parentId = null): string
    {
        $id = StructureId::make($this->idGenerator->generate());
        $structure = null === $country || null === $parentId
            ? Structure::international($id, new StructureCode($code), new Label($name), new LanguageList($languages), new \DateTimeImmutable())
            : Structure::national($id, new StructureCode($code), new Label($name), new CountryCode($country), $this->structures->get(StructureId::make($parentId)), new LanguageList($languages), new \DateTimeImmutable());
        $this->structures->save($structure);

        return $id->value();
    }
}
