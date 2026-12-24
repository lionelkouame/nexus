<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Mandate\RecordMandate\RecordMandateRequest;
use App\Application\UseCase\Mandate\RecordMandate\RecordMandateUseCase;
use App\Domain\Exception\DomainException;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Demo data for the functions (LOT 01, step 3): a fictitious president of ADESS France, recorded
 * by the administrator of the structure from a fictitious proof. No real designation is stored.
 */
final class MandateFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(
        private readonly DemoDirectory $directory,
        private readonly RecordMandateUseCase $recordMandate,
    ) {}

    public static function getGroups(): array
    {
        return [DemoDirectory::GROUP];
    }

    public function getDependencies(): array
    {
        return [NetworkFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        $this->recordMandate->execute(new RecordMandateRequest(
            $this->directory->account(DemoDirectory::STRUCTURE_ADMIN),
            $this->directory->structure('ADESS-FR'),
            DemoDirectory::PRESIDENT,
            'president',
            'acts_in_force',
            'Procès-verbal de désignation (exemple fictif)',
            DemoDirectory::day(-90),
            DemoDirectory::day(640),
            true,
        ));
    }
}
