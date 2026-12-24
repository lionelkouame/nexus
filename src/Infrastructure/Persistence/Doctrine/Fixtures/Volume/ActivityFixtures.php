<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Attestation\IssueAttestation\IssueAttestationRequest;
use App\Application\UseCase\Attestation\IssueAttestation\IssueAttestationUseCase;
use App\Application\UseCase\Contribution\DeclareContribution\DeclareContributionRequest;
use App\Application\UseCase\Contribution\DeclareContribution\DeclareContributionUseCase;
use App\Application\UseCase\Contribution\ReviewContribution\ReviewContributionRequest;
use App\Application\UseCase\Contribution\ReviewContribution\ReviewContributionUseCase;
use App\Application\UseCase\Mission\ApplyToMission\ApplyToMissionRequest;
use App\Application\UseCase\Mission\ApplyToMission\ApplyToMissionUseCase;
use App\Application\UseCase\Mission\AssignVolunteer\AssignVolunteerRequest;
use App\Application\UseCase\Mission\AssignVolunteer\AssignVolunteerUseCase;
use App\Application\UseCase\Mission\PublishMission\PublishMissionRequest;
use App\Application\UseCase\Mission\PublishMission\PublishMissionUseCase;
use App\Application\UseCase\Mission\WithdrawFromMission\WithdrawFromMissionRequest;
use App\Application\UseCase\Mission\WithdrawFromMission\WithdrawFromMissionUseCase;
use App\Application\UseCase\Project\CreateProject\CreateProjectRequest;
use App\Application\UseCase\Project\CreateProject\CreateProjectUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, ADESS Connect: the projects of each structure and their missions over ten months,
 * with applications, assignments, withdrawals and contributions in every status, then attestations.
 */
final class ActivityFixtures extends Fixture implements DependentFixtureInterface
{
    /** Days of the first and of the last mission of a structure. */
    private const int FIRST_MISSION = -290;
    private const int LAST_MISSION = 45;

    private int $turn = 0;

    public function __construct(
        private readonly Crew $crew,
        private readonly CreateProjectUseCase $createProject,
        private readonly PublishMissionUseCase $publish,
        private readonly ApplyToMissionUseCase $apply,
        private readonly AssignVolunteerUseCase $assign,
        private readonly WithdrawFromMissionUseCase $withdraw,
        private readonly DeclareContributionUseCase $declare,
        private readonly ReviewContributionUseCase $review,
        private readonly IssueAttestationUseCase $attest,
    ) {}

    public function getDependencies(): array
    {
        return [PeopleFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        try {
            $first = 0;
            foreach (ConnectCatalogue::PROJECTS_BY_STRUCTURE as $code => $count) {
                $projects = [];
                for ($index = 0; $index < $count; ++$index) {
                    $projects[] = Cast::pick(ConnectCatalogue::PROJECTS, $first + $index);
                }
                $this->structure($manager, $code, $projects);
                $first += 'ADESS-FR' === $code ? 0 : 3;
            }
        } finally {
            DemoClock::back();
        }
    }

    /**
     * @param list<array{name: string, description: string, skills: list<string>, missions: non-empty-list<array{string, string, string|null}>}> $projects
     *
     * @throws DomainException
     */
    private function structure(ObjectManager $manager, string $code, array $projects): void
    {
        $total = array_sum(array_map(static fn (array $project): int => \count($project['missions']), $projects));
        $span = self::LAST_MISSION - self::FIRST_MISSION;
        $rank = 0;
        $validated = [];
        foreach ($projects as $number => $project) {
            $start = self::FIRST_MISSION + intdiv($span * $rank, $total);
            DemoClock::travel(min($start - 32, -8));
            $id = $this->createProject->execute(new CreateProjectRequest($this->crew->coordinator($code, $number), $this->crew->structure($code), $project['name'], $project['description'], $project['skills']))->readModel->id;
            foreach ($project['missions'] as $mission) {
                $manager->clear();
                $validated += $this->mission($code, $id, $mission, self::FIRST_MISSION + intdiv($span * $rank, $total), $number);
                ++$rank;
            }
        }
        $this->attestations($code, array_keys($validated));
    }

    /**
     * Published a month before its day; the time given is declared the day after, then reviewed. What
     * happened this week still waits for a coordinator.
     *
     * @param array{string, string, string|null} $mission
     *
     * @return array<string, true> the volunteers whose time was validated
     *
     * @throws DomainException
     */
    private function mission(string $code, string $project, array $mission, int $day, int $number): array
    {
        [$title, $description, $skill] = $mission;
        $turn = $this->turn++;
        $coordinator = $this->crew->coordinator($code, $number);
        $published = min($day - 30, -6);
        DemoClock::travel($published, '09:15');
        $id = $this->publish->execute(new PublishMissionRequest($coordinator, $project, $title, $description, DemoDirectory::day($day), $skill))->readModel->id;

        $volunteers = [];
        for ($index = 0; $index < 2 + $turn % 4; ++$index) {
            $volunteers[$this->crew->member($code, $turn + $index * 5 + $index, $published)] = true;
        }
        $validated = [];
        foreach (array_keys($volunteers) as $index => $volunteer) {
            DemoClock::travel(min($published + 2 + $index, 0), \sprintf('%02d:30', 12 + $index));
            if (1 !== $index % 4) {
                $this->apply->execute(new ApplyToMissionRequest($volunteer, $id));
            }
            if (3 === $index || ($day > 25 && 0 === $index)) {
                continue;
            }
            DemoClock::travel(min($published + 7, -1), \sprintf('%02d:00', 9 + $index));
            $this->assign->execute(new AssignVolunteerRequest($coordinator, $id, $volunteer));
            if (0 === ($turn + $index) % 9) {
                DemoClock::travel(min($published + 12, 0), '20:45');
                $this->withdraw->execute(0 === $turn % 2 ? new WithdrawFromMissionRequest($volunteer, $id) : new WithdrawFromMissionRequest($coordinator, $id, $volunteer));
                continue;
            }
            if ($day < 0 && $this->contribution($volunteer, $id, $coordinator, $day, $turn + $index)) {
                $validated[$volunteer] = true;
            }
        }

        return $validated;
    }

    /**
     * @throws DomainException
     */
    private function contribution(string $volunteer, string $mission, string $coordinator, int $day, int $turn): bool
    {
        DemoClock::travel(min($day + 1, 0), \sprintf('18:%02d', $turn % 60));
        $id = $this->declare->execute(new DeclareContributionRequest($volunteer, $mission, Cast::pick([60, 90, 120, 150, 180, 240, 300, 45], $turn), Cast::pick(ConnectCatalogue::REPORTS, $turn)))->readModel->id;
        if ($day > -8 || 0 === $turn % 23) {
            return false;
        }
        DemoClock::travel($day + 4, '10:30');
        $accepted = 0 !== $turn % 11;
        $this->review->execute(new ReviewContributionRequest($coordinator, $id, $accepted ? 'validate' : 'reject'));

        return $accepted;
    }

    /**
     * Two out of three volunteers asked for an attestation, some of them twice in the year.
     *
     * @param list<string> $volunteers
     *
     * @throws DomainException
     */
    private function attestations(string $code, array $volunteers): void
    {
        $admin = $this->crew->admin($code);
        $structure = $this->crew->structure($code);
        foreach ($volunteers as $index => $volunteer) {
            foreach (match ($index % 3) {
                0 => [-3],
                1 => [-45, -2],
                default => [],
            } as $day) {
                DemoClock::travel($day, \sprintf('11:%02d', $index % 60));
                $this->attest->execute(new IssueAttestationRequest($admin, $structure, $volunteer));
            }
        }
    }
}
