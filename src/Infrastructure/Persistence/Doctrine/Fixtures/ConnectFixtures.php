<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Activity\AddActivityEntry\AddActivityEntryRequest;
use App\Application\UseCase\Activity\AddActivityEntry\AddActivityEntryUseCase;
use App\Application\UseCase\Attestation\IssueAttestation\IssueAttestationRequest;
use App\Application\UseCase\Attestation\IssueAttestation\IssueAttestationUseCase;
use App\Application\UseCase\Contribution\DeclareContribution\DeclareContributionRequest;
use App\Application\UseCase\Contribution\DeclareContribution\DeclareContributionUseCase;
use App\Application\UseCase\Contribution\ReviewContribution\ReviewContributionRequest;
use App\Application\UseCase\Contribution\ReviewContribution\ReviewContributionUseCase;
use App\Application\UseCase\Membership\ApplyForMembership\ApplyForMembershipRequest;
use App\Application\UseCase\Membership\ApplyForMembership\ApplyForMembershipUseCase;
use App\Application\UseCase\Mission\ApplyToMission\ApplyToMissionRequest;
use App\Application\UseCase\Mission\ApplyToMission\ApplyToMissionUseCase;
use App\Application\UseCase\Mission\AssignVolunteer\AssignVolunteerRequest;
use App\Application\UseCase\Mission\AssignVolunteer\AssignVolunteerUseCase;
use App\Application\UseCase\Mission\PublishMission\PublishMissionRequest;
use App\Application\UseCase\Mission\PublishMission\PublishMissionUseCase;
use App\Application\UseCase\Project\CreateProject\CreateProjectRequest;
use App\Application\UseCase\Project\CreateProject\CreateProjectUseCase;
use App\Application\UseCase\Skill\DeclareSkill\DeclareSkillRequest;
use App\Application\UseCase\Skill\DeclareSkill\DeclareSkillUseCase;
use App\Application\UseCase\Skill\VerifySkill\VerifySkillRequest;
use App\Application\UseCase\Skill\VerifySkill\VerifySkillUseCase;
use App\Domain\Exception\DomainException;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Demo of ADESS Connect and the volunteer path: a verified skill, a project and its missions, a
 * validated contribution, an attestation, an activity log and a pending membership application.
 */
final class ConnectFixtures extends Fixture implements DependentFixtureInterface, FixtureGroupInterface
{
    public function __construct(
        private readonly DemoDirectory $directory,
        private readonly DeclareSkillUseCase $declareSkill,
        private readonly VerifySkillUseCase $verifySkill,
        private readonly CreateProjectUseCase $createProject,
        private readonly PublishMissionUseCase $publishMission,
        private readonly ApplyToMissionUseCase $applyToMission,
        private readonly AssignVolunteerUseCase $assign,
        private readonly DeclareContributionUseCase $declareContribution,
        private readonly ReviewContributionUseCase $reviewContribution,
        private readonly IssueAttestationUseCase $issueAttestation,
        private readonly AddActivityEntryUseCase $addActivity,
        private readonly ApplyForMembershipUseCase $applyForMembership,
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
        $volunteer = $this->directory->account(DemoDirectory::VOLUNTEER);

        $skill = $this->declareSkill->execute(new DeclareSkillRequest($volunteer, 'logistics', 'intermediate'))->readModel->id;
        $this->verifySkill->execute(new VerifySkillRequest($coordinator, $skill));
        $this->declareSkill->execute(new DeclareSkillRequest($volunteer, 'first-aid', 'beginner'));

        $project = $this->createProject->execute(new CreateProjectRequest($coordinator, $france, 'Collecte d\'hiver', 'Collecter et trier vêtements chauds et denrées pour l\'hiver.', ['logistics']))->readModel->id;
        $sorting = $this->publishMission->execute(new PublishMissionRequest($coordinator, $project, 'Tri des dons', 'Trier les dons reçus à l\'entrepôt de Lyon.', DemoDirectory::day(7), 'logistics'))->readModel->id;
        $this->publishMission->execute(new PublishMissionRequest($coordinator, $project, 'Accueil des familles', 'Accueillir les familles lors de la distribution du samedi.', DemoDirectory::day(14)));
        $this->applyToMission->execute(new ApplyToMissionRequest($volunteer, $sorting));
        $this->assign->execute(new AssignVolunteerRequest($coordinator, $sorting, $volunteer));
        $contribution = $this->declareContribution->execute(new DeclareContributionRequest($volunteer, $sorting, 180, 'Tri de 40 cartons de vêtements.'))->readModel->id;
        $this->reviewContribution->execute(new ReviewContributionRequest($coordinator, $contribution, 'validate'));
        $this->issueAttestation->execute(new IssueAttestationRequest($this->directory->account(DemoDirectory::STRUCTURE_ADMIN), $france, $volunteer));

        $this->addActivity->execute(new AddActivityEntryRequest($volunteer, DemoDirectory::day(-3), 'Formation premiers secours', 240));
        $this->applyForMembership->execute(new ApplyForMembershipRequest($this->directory->account(DemoDirectory::APPLICANT), $france, 'Je souhaite aider aux distributions alimentaires à Lyon.'));
    }
}
