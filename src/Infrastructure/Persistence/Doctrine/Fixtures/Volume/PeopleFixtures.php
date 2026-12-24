<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Account\CreatePlatformAdmin\CreatePlatformAdminRequest;
use App\Application\UseCase\Account\CreatePlatformAdmin\CreatePlatformAdminUseCase;
use App\Application\UseCase\Account\ReviewAccount\ReviewAccountRequest;
use App\Application\UseCase\Account\ReviewAccount\ReviewAccountUseCase;
use App\Application\UseCase\Account\RevokeSessions\RevokeSessionsRequest;
use App\Application\UseCase\Account\RevokeSessions\RevokeSessionsUseCase;
use App\Application\UseCase\Activity\AddActivityEntry\AddActivityEntryRequest;
use App\Application\UseCase\Activity\AddActivityEntry\AddActivityEntryUseCase;
use App\Application\UseCase\Ai\SetAiBudget\SetAiBudgetRequest;
use App\Application\UseCase\Ai\SetAiBudget\SetAiBudgetUseCase;
use App\Application\UseCase\Habilitation\GrantHabilitation\GrantHabilitationRequest;
use App\Application\UseCase\Habilitation\GrantHabilitation\GrantHabilitationUseCase;
use App\Application\UseCase\Habilitation\RevokeHabilitation\RevokeHabilitationRequest;
use App\Application\UseCase\Habilitation\RevokeHabilitation\RevokeHabilitationUseCase;
use App\Application\UseCase\Membership\ApplyForMembership\ApplyForMembershipRequest;
use App\Application\UseCase\Membership\ApplyForMembership\ApplyForMembershipUseCase;
use App\Application\UseCase\Membership\ChangeMembership\ChangeMembershipRequest;
use App\Application\UseCase\Membership\ChangeMembership\ChangeMembershipUseCase;
use App\Application\UseCase\Membership\DecideApplication\DecideApplicationRequest;
use App\Application\UseCase\Membership\DecideApplication\DecideApplicationUseCase;
use App\Application\UseCase\Preference\UpdatePreferences\UpdatePreferencesRequest;
use App\Application\UseCase\Preference\UpdatePreferences\UpdatePreferencesUseCase;
use App\Application\UseCase\Skill\CreateSkill\CreateSkillRequest;
use App\Application\UseCase\Skill\CreateSkill\CreateSkillUseCase;
use App\Application\UseCase\Skill\DeclareSkill\DeclareSkillRequest;
use App\Application\UseCase\Skill\DeclareSkill\DeclareSkillUseCase;
use App\Application\UseCase\Skill\VerifySkill\VerifySkillRequest;
use App\Application\UseCase\Skill\VerifySkill\VerifySkillUseCase;
use App\Application\UseCase\Structure\CreateStructure\CreateStructureRequest;
use App\Application\UseCase\Structure\CreateStructure\CreateStructureUseCase;
use App\Application\UseCase\Theme\CreateTheme\CreateThemeRequest;
use App\Application\UseCase\Theme\CreateTheme\CreateThemeUseCase;
use App\Domain\Entity\Membership;
use App\Domain\Exception\DomainException;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Identity\IdGeneratorInterface;
use App\Domain\Port\Repository\MembershipRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Structure\StructureId;
use App\Infrastructure\Persistence\Doctrine\Fixtures\BlogFixtures;
use App\Infrastructure\Persistence\Doctrine\Fixtures\ConnectFixtures;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoSecondFactor;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DocumentFixtures;
use App\Infrastructure\Persistence\Doctrine\Fixtures\KnowledgeFixtures;
use App\Infrastructure\Persistence\Doctrine\Fixtures\OrganisationFixtures;
use App\Infrastructure\Persistence\Doctrine\Fixtures\WatchFixtures;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, first part: four more national structures, some hundred and thirty imaginary people
 * who joined over a year, accounts and applications in every status, skills and themes. The
 * password and the second factor are those of the guided path (docs/functional/README.md).
 */
final class PeopleFixtures extends Fixture implements DependentFixtureInterface
{
    /** @var array<string, array{string, string}> */
    private const array SKILLS = [
        'mental-health' => ['Soutien psychologique', 'Psychological support'],
        'teaching' => ['Animation et pédagogie', 'Teaching and facilitation'],
        'communication' => ['Communication', 'Communication'],
        'translation' => ['Traduction et interprétariat', 'Translation and interpreting'],
        'driving' => ['Conduite de véhicules', 'Driving'],
        'cooking' => ['Cuisine collective', 'Community cooking'],
        'fundraising' => ['Recherche de financements', 'Fundraising'],
        'accounting' => ['Comptabilité associative', 'Non-profit accounting'],
        'digital' => ['Outils numériques', 'Digital tools'],
        'legal' => ['Accès aux droits', 'Access to rights'],
        'water-sanitation' => ['Eau, hygiène et assainissement', 'Water, sanitation and hygiene'],
        'radio' => ['Transmissions radio', 'Radio communications'],
    ];

    /** @var array<string, array{string, string, string}> */
    private const array THEMES = [
        'first-aid' => ['Premiers secours', 'First aid', 'secours, massage, défibrillateur, malaise, brûlure, first-aid'],
        'volunteering' => ['Vie bénévole', 'Volunteering', 'bénévole, accueil, engagement, fidélisation, volunteer'],
        'climate' => ['Climat et environnement', 'Climate and environment', 'canicule, chaleur, tempête, sécheresse, climat, climate'],
        'health' => ['Santé et prévention', 'Health and prevention', 'santé, hygiène, prévention, vaccination, health'],
        'youth' => ['Enfance et jeunesse', 'Children and youth', 'enfant, école, jeune, atelier, youth'],
        'housing' => ['Hébergement et logement', 'Shelter and housing', 'hébergement, logement, gymnase, nuit, shelter'],
        'digital-inclusion' => ['Inclusion numérique', 'Digital inclusion', 'numérique, ordinateur, démarches, internet, digital'],
        'governance' => ['Vie associative', 'Association governance', 'assemblée, statuts, budget, bureau, governance'],
    ];

    private const array MOTIVATIONS = [
        'Disponible deux soirées par mois, je souhaite participer aux maraudes et à l\'accueil.',
        'Formé aux gestes de premiers secours, j\'aimerais transmettre ce que j\'ai appris.',
        'Nouvellement arrivée dans la région, je cherche à m\'engager près de chez moi.',
        'Je peux conduire un utilitaire et aider à la logistique des collectes le week-end.',
        'Étudiant en travail social, je voudrais découvrir le terrain et aider aux permanences.',
        'Retraitée de l\'enseignement, je propose mon aide pour les ateliers dans les écoles.',
        'Je souhaite mettre mes compétences en comptabilité au service de l\'association.',
        'Après avoir été aidé, je veux aider à mon tour.',
    ];

    public function __construct(
        private readonly Crew $crew,
        private readonly DemoSecondFactor $secondFactor,
        private readonly CreatePlatformAdminUseCase $createAdmin,
        private readonly CreateStructureUseCase $createStructure,
        private readonly CreateSkillUseCase $createSkill,
        private readonly CreateThemeUseCase $createTheme,
        private readonly SetAiBudgetUseCase $setAiBudget,
        private readonly GrantHabilitationUseCase $grant,
        private readonly RevokeHabilitationUseCase $revoke,
        private readonly ReviewAccountUseCase $review,
        private readonly RevokeSessionsUseCase $revokeSessions,
        private readonly ApplyForMembershipUseCase $apply,
        private readonly DecideApplicationUseCase $decide,
        private readonly ChangeMembershipUseCase $changeMembership,
        private readonly DeclareSkillUseCase $declareSkill,
        private readonly VerifySkillUseCase $verifySkill,
        private readonly UpdatePreferencesUseCase $updatePreferences,
        private readonly AddActivityEntryUseCase $addActivity,
        private readonly MembershipRepositoryInterface $memberships,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly ClockInterface $clock,
    ) {}

    public function getDependencies(): array
    {
        return [BlogFixtures::class, ConnectFixtures::class, DocumentFixtures::class, KnowledgeFixtures::class, OrganisationFixtures::class, WatchFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        try {
            $this->network();
            foreach (Cast::codes() as $number => $code) {
                $this->people($manager, $code, $number);
                $this->applicants($code, $number);
                $manager->clear();
            }
            $this->outsiders();
        } finally {
            DemoClock::back();
        }
    }

    /**
     * @throws DomainException
     */
    private function network(): void
    {
        DemoClock::travel(-415);
        $admin = $this->crew->id(DemoDirectory::ADMIN);
        $this->secondFactor->enrol($this->createAdmin->execute(new CreatePlatformAdminRequest(Cast::SECOND_PLATFORM_ADMIN, 'Adam Technique', DemoDirectory::PASSWORD))->readModel->id);
        foreach (self::SKILLS as $code => [$french, $english]) {
            $this->createSkill->execute(new CreateSkillRequest($admin, $code, $french, $english));
        }
        foreach (self::THEMES as $code => [$french, $english, $keywords]) {
            $this->createTheme->execute(new CreateThemeRequest($admin, $code, $french, $english, $keywords));
        }
        $international = $this->crew->structure('ADESS-INT');
        foreach (Cast::NEW_STRUCTURES as $code => $structure) {
            $this->createStructure->execute(new CreateStructureRequest($admin, $code, $structure['name'], 'national', $structure['languages'], $structure['country'], $international));
        }
        foreach (['ADESS-BE' => 3000, 'ADESS-CI' => 1500, 'ADESS-CA' => 4000] as $code => $units) {
            $this->setAiBudget->execute(new SetAiBudgetRequest($admin, $this->crew->structure($code), $units));
        }

        DemoClock::travel(-410);
        foreach ([[Cast::INTERNATIONAL_ADMIN, 'Irène Santos', 'admin'], [Cast::INTERNATIONAL_COORDINATOR, 'Ivan Keller', 'coordinator']] as [$email, $name, $role]) {
            $id = $this->crew->open($email, $name);
            $this->startMembership($id, $international);
            if ('admin' === $role) {
                $this->secondFactor->enrol($id);
            }
            $this->grant->execute(new GrantHabilitationRequest($admin, $international, $email, $role));
        }
    }

    /**
     * The first administrator is appointed by the platform; everybody else applies and is accepted.
     *
     * @throws DomainException
     */
    private function people(ObjectManager $manager, string $code, int $number): void
    {
        $structure = $this->crew->structure($code);
        $languages = Cast::NEW_STRUCTURES[$code]['languages'] ?? ['fr', 'fr', 'en'];
        foreach (Cast::names($code) as $rank => $name) {
            $manager->clear();
            $day = Cast::joinedOn($code, $rank);
            $email = Cast::person($code, $rank);
            DemoClock::travel($day - 8, '18:20');
            $language = Cast::pick($languages, $rank);
            $id = $this->crew->open($email, $name, 'en' === $language ? 'en' : 'fr');
            if (Cast::ADMIN === $rank || Cast::PRESIDENT === $rank) {
                $this->secondFactor->enrol($id);
            }
            if (Cast::ADMIN === $rank) {
                $this->startMembership($id, $structure);
                $this->grant->execute(new GrantHabilitationRequest($this->crew->id(DemoDirectory::ADMIN), $structure, $email, 'admin'));
                continue;
            }
            DemoClock::travel($day - 6, '19:05');
            $application = $this->apply->execute(new ApplyForMembershipRequest($id, $structure, Cast::pick(self::MOTIVATIONS, $rank + $number)))->readModel->id;
            DemoClock::travel($day);
            $this->decide->execute(new DecideApplicationRequest($this->crew->admin($code), $application, 'accept'));
            if (Cast::COORDINATOR === $rank || Cast::SECOND_COORDINATOR === $rank) {
                $this->grant->execute(new GrantHabilitationRequest($this->crew->admin($code), $structure, $email, 'coordinator'));
            }
            $this->skills($code, $id, $rank, $day);
            $this->preferences($id, $rank);
            $this->journal($id, $rank, $day);
        }
        $this->careers($code, $structure);
    }

    /**
     * @throws DomainException
     */
    private function skills(string $code, string $member, int $rank, int $day): void
    {
        $codes = ['first-aid', 'logistics', 'crisis-management', ...array_keys(self::SKILLS)];
        for ($index = 0; $index < 1 + $rank % 4; ++$index) {
            DemoClock::travel(min($day + 3 + $index, -1), '20:15');
            $skill = $this->declareSkill->execute(new DeclareSkillRequest($member, Cast::pick($codes, $rank * 3 + $index * 4), Cast::pick(['beginner', 'intermediate', 'expert'], $rank + $index)))->readModel->id;
            if (0 !== ($rank + $index) % 3 && Cast::COORDINATOR !== $rank && Cast::SECOND_COORDINATOR !== $rank) {
                DemoClock::travel(min($day + 12 + $index, 0), '14:00');
                $this->verifySkill->execute(new VerifySkillRequest($this->crew->coordinator($code), $skill));
            }
        }
    }

    /**
     * @throws DomainException
     */
    private function preferences(string $member, int $rank): void
    {
        if (0 === $rank % 5) {
            return;
        }
        [$from, $until] = 0 === $rank % 2 ? [22, 7] : [null, null];
        $this->updatePreferences->execute(new UpdatePreferencesRequest($member, Cast::pick(['weekly', 'daily', 'never'], $rank), $from, $until, Cast::pick(['available', 'available', 'limited', 'unavailable'], $rank)));
    }

    /**
     * @throws DomainException
     */
    private function journal(string $member, int $rank, int $day): void
    {
        $entries = [
            ['Formation aux gestes qui sauvent', 180], ['Réunion d\'accueil des nouveaux bénévoles', 90], ['Lecture du guide du bénévole', null],
            ['Participation au forum des associations', 240], ['Échange avec mon référent', 45], ['Webinaire : écouter et orienter', 60],
            ['Visite de l\'entrepôt solidaire', 120], ['Préparation d\'un atelier scolaire', 75],
        ];
        for ($index = 0; $index < $rank % 4; ++$index) {
            $on = min($day + 10 + 35 * $index, -1 - $index);
            DemoClock::travel($on, '21:00');
            [$title, $minutes] = Cast::pick($entries, $rank + $index * 3);
            $this->addActivity->execute(new AddActivityEntryRequest($member, DemoDirectory::day($on), $title, $minutes));
        }
    }

    /**
     * What changed since they joined: categories, roles given then taken back, memberships suspended
     * and ended (the last two of the list).
     *
     * @throws DomainException
     */
    private function careers(string $code, string $structure): void
    {
        $admin = $this->crew->admin($code);
        $last = \count(Cast::names($code)) - 1;
        $changes = [
            [6, 'expert_volunteer', null, -150], [7, 'expert_volunteer', null, -120], [8, 'benefactor_person', null, -90], [9, 'honorary', null, -60],
            [$last - 1, null, 'suspended', -10], [$last, null, 'ended', -5],
        ];
        if ('ADESS-FR' === $code) {
            $changes = [...$changes, [12, 'expert_volunteer', null, -80], [14, 'expert_volunteer', null, -75], [16, 'benefactor_organisation', null, -70], [18, null, 'suspended', -40], [18, null, 'active', -25]];
        }
        foreach ($changes as [$rank, $category, $status, $day]) {
            DemoClock::travel($day, '11:30');
            $member = $this->crew->id(Cast::person($code, $rank));
            $membership = $this->memberships->find(AccountId::make($member), StructureId::make($structure)) ?? throw new \LogicException('A demo member has a membership.');
            $this->changeMembership->execute(new ChangeMembershipRequest($admin, $membership->id()->value(), $category, $status));
        }

        DemoClock::travel(-140);
        $this->grant->execute(new GrantHabilitationRequest($admin, $structure, Cast::person($code, 7), 'coordinator'));
        DemoClock::travel(-65);
        $this->grant->execute(new GrantHabilitationRequest($admin, $structure, Cast::person($code, 7), 'member'));
        DemoClock::travel(-5, '15:00');
        $lost = $this->grant->execute(new GrantHabilitationRequest($admin, $structure, Cast::person($code, $last), 'member'))->readModel->id;
        $this->revoke->execute(new RevokeHabilitationRequest($admin, $lost));
    }

    /**
     * @throws DomainException
     */
    private function applicants(string $code, int $number): void
    {
        $structure = $this->crew->structure($code);
        foreach (Cast::APPLICANTS[$code] ?? [] as $index => $name) {
            DemoClock::travel(-30 + 4 * $index, '17:40');
            $id = $this->crew->open(Cast::email($name), $name);
            DemoClock::travel(-28 + 4 * $index, '08:50');
            $application = $this->apply->execute(new ApplyForMembershipRequest($id, $structure, Cast::pick(self::MOTIVATIONS, $index + 3 * $number)))->readModel->id;
            if (1 === $index % 3) {
                DemoClock::travel(-22 + 4 * $index, '16:10');
                $this->decide->execute(new DecideApplicationRequest($this->crew->admin($code), $application, 'reject'));
            }
        }
    }

    /**
     * @throws DomainException
     */
    private function outsiders(): void
    {
        $admin = $this->crew->id(DemoDirectory::ADMIN);
        $index = 0;
        foreach (Cast::OUTSIDERS as $name => $status) {
            ++$index;
            $day = 'pending' === $status ? intdiv(-$index, 2) : -60 - 3 * $index;
            DemoClock::travel($day, \sprintf('%02d:%02d', 7 + $index % 12, $index * 7 % 60));
            $id = $this->crew->signUp(Cast::email($name), $name);
            if ('pending' === $status) {
                continue;
            }
            DemoClock::travel($day + 1);
            $this->review->execute(new ReviewAccountRequest($admin, $id, 'rejected' === $status ? 'reject' : 'validate'));
            if ('rejected' === $status) {
                continue;
            }
            DemoClock::travel($day + 20);
            $this->review->execute(new ReviewAccountRequest($admin, $id, 'suspend'));
            if ('reinstated' === $status) {
                DemoClock::travel($day + 30);
                $this->review->execute(new ReviewAccountRequest($admin, $id, 'reinstate'));
                $this->revokeSessions->execute(new RevokeSessionsRequest($admin, $id));
            }
        }
    }

    /**
     * @throws DomainException
     */
    private function startMembership(string $account, string $structure): void
    {
        $this->memberships->save(Membership::start(MembershipId::make($this->idGenerator->generate()), AccountId::make($account), StructureId::make($structure), $this->clock->now()));
    }
}
