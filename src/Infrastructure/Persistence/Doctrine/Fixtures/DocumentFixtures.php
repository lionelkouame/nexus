<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Document\ChangeDocumentVersionStatus\ChangeDocumentVersionStatusRequest;
use App\Application\UseCase\Document\ChangeDocumentVersionStatus\ChangeDocumentVersionStatusUseCase;
use App\Application\UseCase\Document\CreateDocument\CreateDocumentRequest;
use App\Application\UseCase\Document\CreateDocument\CreateDocumentUseCase;
use App\Application\UseCase\Document\PrepareDocumentVersion\PrepareDocumentVersionRequest;
use App\Application\UseCase\Document\PrepareDocumentVersion\PrepareDocumentVersionUseCase;
use App\Domain\Exception\DomainException;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Documents of ADESS France (LOT 01, step 6), with fictitious texts: the reference lists of the
 * association (charters, agreements) have not been transmitted. A charter in force in its first
 * version, its second version being prepared, and rules of procedure not yet approved.
 */
final class DocumentFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(
        private readonly DemoDirectory $directory,
        private readonly CreateDocumentUseCase $createDocument,
        private readonly ChangeDocumentVersionStatusUseCase $changeStatus,
        private readonly PrepareDocumentVersionUseCase $prepareVersion,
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
        $france = $this->directory->structure('ADESS-FR');
        $coordinator = $this->directory->account(DemoDirectory::COORDINATOR);
        $admin = $this->directory->account(DemoDirectory::STRUCTURE_ADMIN);

        $charter = $this->createDocument->execute(new CreateDocumentRequest($coordinator, $france, 'CH-01', 'Charte du bénévole (exemple fictif)', 'Charte', "Texte fictif de démonstration.\n\nLe bénévole agit dans le cadre des missions qui lui sont confiées, avec discrétion et dans le respect des personnes accompagnées."))->readModel;
        $first = $charter->versions[0]->id;
        $this->changeStatus->execute(new ChangeDocumentVersionStatusRequest($admin, $first, 'approve'));
        $this->changeStatus->execute(new ChangeDocumentVersionStatusRequest($admin, $first, 'bring_into_force'));
        $this->prepareVersion->execute(new PrepareDocumentVersionRequest($coordinator, $charter->id, "Texte fictif de démonstration, version 2 en préparation.\n\nAjout : le bénévole signale sans délai toute difficulté rencontrée pendant une mission."));

        $this->createDocument->execute(new CreateDocumentRequest($coordinator, $france, 'RI-01', 'Règlement intérieur (exemple fictif)', 'Règlement', 'Texte fictif de démonstration, en préparation.'));
    }
}
