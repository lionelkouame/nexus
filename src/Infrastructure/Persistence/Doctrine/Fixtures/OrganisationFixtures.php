<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionRequest;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionUseCase;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanRequest;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanUseCase;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionRequest;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionUseCase;
use App\Application\UseCase\Organisation\AddEligibilityCriterion\AddEligibilityCriterionRequest;
use App\Application\UseCase\Organisation\AddEligibilityCriterion\AddEligibilityCriterionUseCase;
use App\Application\UseCase\Organisation\ChangeOrganisationStatus\ChangeOrganisationStatusRequest;
use App\Application\UseCase\Organisation\ChangeOrganisationStatus\ChangeOrganisationStatusUseCase;
use App\Application\UseCase\Organisation\DecideEligibility\DecideEligibilityRequest;
use App\Application\UseCase\Organisation\DecideEligibility\DecideEligibilityUseCase;
use App\Application\UseCase\Organisation\DecideOrganisationAccess\DecideOrganisationAccessRequest;
use App\Application\UseCase\Organisation\DecideOrganisationAccess\DecideOrganisationAccessUseCase;
use App\Application\UseCase\Organisation\DesignateRepresentative\DesignateRepresentativeRequest;
use App\Application\UseCase\Organisation\DesignateRepresentative\DesignateRepresentativeUseCase;
use App\Application\UseCase\Organisation\RecordEligibilityCheck\RecordEligibilityCheckRequest;
use App\Application\UseCase\Organisation\RecordEligibilityCheck\RecordEligibilityCheckUseCase;
use App\Application\UseCase\Organisation\RegisterOrganisation\RegisterOrganisationRequest;
use App\Application\UseCase\Organisation\RegisterOrganisation\RegisterOrganisationUseCase;
use App\Application\UseCase\Organisation\RequestOrganisationAccess\RequestOrganisationAccessRequest;
use App\Application\UseCase\Organisation\RequestOrganisationAccess\RequestOrganisationAccessUseCase;
use App\Domain\Exception\DomainException;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Two entirely fictitious organisations attached to ADESS France (issue #128), each with its
 * representative, to show that their spaces are separate. The first one is eligible, on a
 * fictitious criterion: ADESS Global Crisis stays closed all the same.
 */
final class OrganisationFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(
        private readonly DemoDirectory $directory,
        private readonly RegisterOrganisationUseCase $register,
        private readonly ChangeOrganisationStatusUseCase $changeStatus,
        private readonly DesignateRepresentativeUseCase $designate,
        private readonly RequestOrganisationAccessUseCase $requestAccess,
        private readonly DecideOrganisationAccessUseCase $decideAccess,
        private readonly AddEligibilityCriterionUseCase $addCriterion,
        private readonly RecordEligibilityCheckUseCase $check,
        private readonly DecideEligibilityUseCase $decideEligibility,
        private readonly SubmitSuggestionUseCase $submit,
        private readonly DecidePlanSuggestionUseCase $decideSuggestion,
        private readonly GetImprovementPlanUseCase $getPlan,
    ) {}

    public static function getGroups(): array
    {
        return [DemoDirectory::GROUP];
    }

    public function getDependencies(): array
    {
        return [MandateFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        $admin = $this->directory->account(DemoDirectory::STRUCTURE_ADMIN);
        $president = $this->directory->account(DemoDirectory::PRESIDENT);
        $france = $this->directory->structure('ADESS-FR');

        $first = $this->admitted($admin, $france, 'Organisation Alpha (fictive)', 'FICTIF-ALPHA', DemoDirectory::REPRESENTATIVE);
        $this->admitted($admin, $france, 'Organisation Bêta (fictive)', 'FICTIF-BETA', DemoDirectory::OTHER_REPRESENTATIVE);

        $access = $this->requestAccess->execute(new RequestOrganisationAccessRequest($this->directory->account(DemoDirectory::REPRESENTATIVE), $first, DemoDirectory::ORGANISATION_USER, DemoDirectory::day(90)))->readModel->id;
        $this->decideAccess->execute(new DecideOrganisationAccessRequest($admin, $access, 'grant'));

        $criterion = $this->addCriterion->execute(new AddEligibilityCriterionRequest($president, $france, 'Critère de démonstration (fictif)'))->readModel->id;
        $this->check->execute(new RecordEligibilityCheckRequest($admin, $first, $criterion, true, 'Pièce fictive', DemoDirectory::day(180)));
        $this->decideEligibility->execute(new DecideEligibilityRequest($president, $first, true));

        $representative = $this->directory->account(DemoDirectory::REPRESENTATIVE);
        $accepted = $this->submit->execute(new SubmitSuggestionRequest($representative, $first, 'Mettre à jour la liste des contacts (fictif)', 'Exemple fictif : vérifier les coordonnées des personnes à joindre.', 'voluntary_orientation', 'to_verify'))->readModel->id;
        $people = $this->getPlan->execute(new GetImprovementPlanRequest($representative, $first))->readModel->people;
        $this->decideSuggestion->execute(new DecidePlanSuggestionRequest($representative, $accepted, 'accept', responsible: $people[0]->accessId, dueOn: DemoDirectory::day(20), expectedProof: 'Liste datée (fictive)'));
        $this->submit->execute(new SubmitSuggestionRequest($admin, $first, 'Prévoir un exercice annuel (fictif)', 'Exemple fictif envoyé par l\'association.', 'voluntary_orientation', 'not_assessed'));
    }

    /**
     * @throws DomainException
     */
    private function admitted(string $admin, string $structure, string $name, string $identifier, string $representative): string
    {
        $id = $this->register->execute(new RegisterOrganisationRequest($admin, $structure, $name, $identifier, true))->readModel->id;
        $this->changeStatus->execute(new ChangeOrganisationStatusRequest($admin, $id, 'admit', 'Convention (exemple fictif)'));
        $access = $this->designate->execute(new DesignateRepresentativeRequest($admin, $id, $representative, 'Désignation (exemple fictif)', DemoDirectory::day(300)))->readModel->id;
        $this->decideAccess->execute(new DecideOrganisationAccessRequest($this->directory->account($representative), $access, 'accept'));

        return $id;
    }
}
