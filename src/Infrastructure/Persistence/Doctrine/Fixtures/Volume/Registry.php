<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Domain\Entity\Organisation;
use App\Domain\Exception\DomainException;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Structure\StructureId;

/**
 * Finds the invented organisations of the volume data and who acts for them.
 *
 * @phpstan-import-type DemoOrganisation from OrganisationCatalogue
 */
final readonly class Registry
{
    /** The states in which an organisation has had time to work on its plan. */
    private const array WORKING = ['active', 'reinstated', 'ineligible', 'suspended', 'ended'];

    public function __construct(
        private Crew $crew,
        private OrganisationRepositoryInterface $organisations,
    ) {}

    public static function representative(string $key): string
    {
        return 'representant.'.$key.'@adess.demo';
    }

    public static function user(string $key): string
    {
        return 'equipe.'.$key.'@adess.demo';
    }

    public static function identifier(string $key, string $name): string
    {
        return (str_ends_with($name, '(fictive)') ? 'FICTIF-' : 'TEST-').strtoupper($key);
    }

    /**
     * The last day an organisation worked in its space: the day it was suspended or left, or today.
     */
    public static function lastDay(string $state): int
    {
        return match ($state) {
            'suspended' => -26,
            'ended' => -71,
            default => -1,
        };
    }

    /**
     * @param DemoOrganisation $organisation
     */
    public static function works(array $organisation): bool
    {
        return \in_array($organisation['state'], self::WORKING, true);
    }

    /**
     * @throws DomainException
     */
    public function organisation(string $code, string $identifier): Organisation
    {
        return array_find($this->organisations->ofStructure(StructureId::make($this->crew->structure($code))), static fn (Organisation $organisation): bool => $organisation->legalIdentifier()->value() === $identifier) ?? throw new \LogicException(\sprintf('The demo organisation "%s" is missing.', $identifier));
    }
}
