<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Watch\DecideSource\DecideSourceRequest;
use App\Application\UseCase\Watch\DecideSource\DecideSourceUseCase;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeRequest;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeUseCase;
use App\Application\UseCase\Watch\ProposeSource\ProposeSourceRequest;
use App\Application\UseCase\Watch\ProposeSource\ProposeSourceUseCase;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeRequest;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeUseCase;
use App\Domain\Exception\DomainException;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * An entirely fictitious source followed by ADESS France (issue #131): its first version is the
 * active reference, its second one remains to be verified. No real legal reference is used.
 */
final class WatchFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(
        private readonly DemoDirectory $directory,
        private readonly ProposeSourceUseCase $propose,
        private readonly DecideSourceUseCase $decide,
        private readonly ReportSourceChangeUseCase $report,
        private readonly DecideSourceChangeUseCase $decideChange,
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
        $coordinator = $this->directory->account(DemoDirectory::COORDINATOR);
        $admin = $this->directory->account(DemoDirectory::STRUCTURE_ADMIN);

        $source = $this->propose->execute(new ProposeSourceRequest($coordinator, $this->directory->structure('ADESS-FR'), 'Source officielle de démonstration (fictive)', 'Organisme fictif', 'https://source-demo.example/', 'France', 'monthly'))->readModel->id;
        $this->decide->execute(new DecideSourceRequest($admin, $source, 'authorise'));
        $first = $this->report->execute(new ReportSourceChangeRequest($coordinator, $source, 'publication', 'Référence fictive de démonstration, version 1', 'Texte fictif : exemple de référence de préparation.', 'Exemple sans portée juridique.', '2026-01-10', '2026-02-01'))->readModel->changes[0]->id;
        $this->decideChange->execute(new DecideSourceChangeRequest($admin, $first, 'validate'));
        $this->decideChange->execute(new DecideSourceChangeRequest($admin, $first, 'activate'));
        $this->report->execute(new ReportSourceChangeRequest($coordinator, $source, 'modification', 'Référence fictive de démonstration, version 2', 'Texte fictif modifié, à vérifier.', null, '2026-12-01'));
    }
}
