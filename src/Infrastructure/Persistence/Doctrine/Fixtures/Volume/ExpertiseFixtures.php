<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Expertise\DecideExpertiseRequest\DecideExpertiseRequestRequest;
use App\Application\UseCase\Expertise\DecideExpertiseRequest\DecideExpertiseRequestUseCase;
use App\Application\UseCase\Expertise\ReviewDeliverable\ReviewDeliverableRequest;
use App\Application\UseCase\Expertise\ReviewDeliverable\ReviewDeliverableUseCase;
use App\Application\UseCase\Expertise\SubmitDeliverable\SubmitDeliverableRequest;
use App\Application\UseCase\Expertise\SubmitDeliverable\SubmitDeliverableUseCase;
use App\Application\UseCase\Expertise\SubmitExpertiseRequest\SubmitExpertiseRequestRequest;
use App\Application\UseCase\Expertise\SubmitExpertiseRequest\SubmitExpertiseRequestUseCase;
use App\Application\UseCase\Expertise\VolunteerForExpertise\VolunteerForExpertiseRequest;
use App\Application\UseCase\Expertise\VolunteerForExpertise\VolunteerForExpertiseUseCase;
use App\Application\UseCase\Mission\AssignVolunteer\AssignVolunteerRequest;
use App\Application\UseCase\Mission\AssignVolunteer\AssignVolunteerUseCase;
use App\Application\UseCase\Project\CreateProject\CreateProjectRequest;
use App\Application\UseCase\Project\CreateProject\CreateProjectUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, expertise: what organisations ask to ADESS Connect, from the request not answered yet
 * to the deliverable corrected and validated, with refusals, withdrawals and declared conflicts.
 *
 * @phpstan-import-type DemoOrganisation from OrganisationCatalogue
 */
final class ExpertiseFixtures extends Fixture implements DependentFixtureInterface
{
    /** What becomes of a request answered long ago, then of one of the last weeks. */
    private const array OLD_OUTCOMES = ['delivered', 'corrected', 'declined', 'delivered', 'unavailable', 'delivered', 'withdrawn'];
    private const array RECENT_OUTCOMES = ['submitted', 'to_review', 'volunteers', 'accepted', 'changes', 'submitted', 'working'];

    private int $turn = 0;

    /** @var array<string, string> the project of each structure that receives the missions */
    private array $projects = [];

    public function __construct(
        private readonly Crew $crew,
        private readonly Registry $registry,
        private readonly CreateProjectUseCase $createProject,
        private readonly SubmitExpertiseRequestUseCase $submit,
        private readonly DecideExpertiseRequestUseCase $decide,
        private readonly VolunteerForExpertiseUseCase $volunteer,
        private readonly AssignVolunteerUseCase $assign,
        private readonly SubmitDeliverableUseCase $deliver,
        private readonly ReviewDeliverableUseCase $review,
    ) {}

    public function getDependencies(): array
    {
        return [OrganisationRegistryFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        try {
            foreach (OrganisationCatalogue::ORGANISATIONS as $code => $organisations) {
                DemoClock::travel(-340);
                $this->projects[$code] = $this->createProject->execute(new CreateProjectRequest($this->crew->coordinator($code), $this->crew->structure($code), 'Expertises pour les organisations', 'Réponses bénévoles aux demandes des organisations suivies : guides, modèles, avis et exercices fictifs.', ['crisis-management', 'communication']))->readModel->id;
                foreach ($organisations as $organisation) {
                    if (Registry::works($organisation)) {
                        $this->organisation($manager, $code, $organisation);
                    }
                }
            }
        } finally {
            DemoClock::back();
        }
    }

    /**
     * @param DemoOrganisation $organisation
     *
     * @throws DomainException
     */
    private function organisation(ObjectManager $manager, string $code, array $organisation): void
    {
        $id = $this->registry->organisation($code, Registry::identifier($organisation['key'], $organisation['name']))->id()->value();
        $last = Registry::lastDay($organisation['state']);
        foreach ([-250, -160, -110, -52, -16, -6] as $index => $wanted) {
            $manager->clear();
            $day = $wanted + $this->turn % 7;
            if ($day < $organisation['day'] + 8 || $day > $last - 2) {
                continue;
            }
            $outcome = $day < -45 ? Cast::pick(self::OLD_OUTCOMES, $this->turn) : Cast::pick(self::RECENT_OUTCOMES, $this->turn);
            $this->request($code, $id, $organisation['key'], $outcome, $day, $index);
            ++$this->turn;
        }
    }

    /**
     * @throws DomainException
     */
    private function request(string $code, string $organisation, string $key, string $outcome, int $day, int $index): void
    {
        [$subject, $scope, $deliverable, $skill] = Cast::pick(OrganisationCatalogue::REQUESTS, $this->turn);
        $representative = $this->crew->id(Registry::representative($key));
        $coordinator = $this->crew->coordinator($code, $index);
        $on = static fn (int $after): int => min($day + $after, 0);
        DemoClock::travel($day, '09:10');
        $request = $this->submit->execute(new SubmitExpertiseRequestRequest($representative, $organisation, $subject, $scope, $deliverable, DemoDirectory::day($day + 45), $skill, reference: 0 === $this->turn % 4 ? 'Référence fictive PREP-07' : null, shareName: 0 === $this->turn % 3))->readModel->id;
        if ('submitted' === $outcome) {
            return;
        }
        DemoClock::travel($on(1), '10:30');
        if ('withdrawn' === $outcome) {
            $this->decide->execute(new DecideExpertiseRequestRequest($representative, $request, 'withdraw'));

            return;
        }
        if ('declined' === $outcome) {
            $this->decide->execute(new DecideExpertiseRequestRequest($coordinator, $request, 'decline', 'La demande sort du champ de l\'association : un professionnel est nécessaire (exemple fictif).'));

            return;
        }
        $mission = $this->decide->execute(new DecideExpertiseRequestRequest($coordinator, $request, 'accept', projectId: $this->projects[$code] ?? '', existingWork: 'Une fiche de connaissance existe sur un sujet proche ; elle servira de point de départ.'))->readModel->missionId ?? throw new \LogicException('An accepted request has its mission.');
        if ('accepted' === $outcome) {
            return;
        }
        $expert = $this->crew->member($code, $this->turn + 1, $day);
        $other = $this->crew->member($code, $this->turn + 2, $day);
        DemoClock::travel($on(2), '12:15');
        $this->volunteer->execute(new VolunteerForExpertiseRequest($expert, $mission, true));
        if ($other !== $expert) {
            $this->volunteer->execute(new VolunteerForExpertiseRequest($other, $mission, false, 'Un proche travaille pour une organisation du même secteur (exemple fictif).'));
        }
        if ('volunteers' === $outcome) {
            return;
        }
        DemoClock::travel($on(3), '17:20');
        $this->assign->execute(new AssignVolunteerRequest($coordinator, $mission, $expert));
        if ('working' === $outcome) {
            return;
        }
        if ('unavailable' === $outcome) {
            DemoClock::travel($on(24));
            $this->decide->execute(new DecideExpertiseRequestRequest($coordinator, $request, 'unavailable', 'La personne experte n\'est plus disponible et personne ne peut la remplacer (exemple fictif).'));

            return;
        }
        $this->deliverables($code, $request, $expert, $outcome, $day, $index);
    }

    /**
     * @throws DomainException
     */
    private function deliverables(string $code, string $request, string $expert, string $outcome, int $day, int $index): void
    {
        $reviewer = $this->crew->coordinator($code, $index + 1);
        [$subject] = Cast::pick(OrganisationCatalogue::REQUESTS, $this->turn);
        $on = static fn (int $after): int => min($day + $after, 0);
        DemoClock::travel($on($day < -45 ? 20 : 4), '20:15');
        $content = $subject."\n\n1. Ce qu'il faut préparer.\n2. Qui fait quoi.\n3. Ce qu'il faut vérifier chaque année.\n\nExemple fictif, à adapter.";
        $deliverable = $this->submitted($expert, $request, $content);
        if ('to_review' === $outcome) {
            return;
        }
        DemoClock::travel($on($day < -45 ? 23 : 5), '08:30');
        if ('delivered' !== $outcome) {
            $this->review->execute(new ReviewDeliverableRequest($reviewer, $deliverable, 'request_changes', 'Ajouter un exemple et préciser les limites (exemple fictif).'));
            if ('changes' === $outcome) {
                return;
            }
            DemoClock::travel($on(28), '20:40');
            $deliverable = $this->submitted($expert, $request, $content."\n\nExemple ajouté : une équipe de huit personnes, un site.");
            DemoClock::travel($on(30), '08:30');
        }
        $this->review->execute(new ReviewDeliverableRequest($reviewer, $deliverable, 'validate'));
    }

    /**
     * @throws DomainException
     */
    private function submitted(string $expert, string $request, string $content): string
    {
        $deliverables = $this->deliver->execute(new SubmitDeliverableRequest($expert, $request, $content, 'Fiches de connaissance de l\'association et retours d\'exercices fictifs.', 'Ne remplace pas l\'avis d\'un professionnel. Exemple fictif.'))->readModel->deliverables;

        return ($deliverables[0] ?? throw new \LogicException('A deliverable was just submitted.'))->id;
    }
}
