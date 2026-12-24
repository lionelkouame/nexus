<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures;

use App\Application\UseCase\Account\CreatePlatformAdmin\CreatePlatformAdminRequest;
use App\Application\UseCase\Account\CreatePlatformAdmin\CreatePlatformAdminUseCase;
use App\Application\UseCase\Account\RegisterAccount\RegisterAccountRequest;
use App\Application\UseCase\Account\RegisterAccount\RegisterAccountUseCase;
use App\Application\UseCase\Account\ReviewAccount\ReviewAccountRequest;
use App\Application\UseCase\Account\ReviewAccount\ReviewAccountUseCase;
use App\Application\UseCase\Ai\SetAiBudget\SetAiBudgetRequest;
use App\Application\UseCase\Ai\SetAiBudget\SetAiBudgetUseCase;
use App\Application\UseCase\Habilitation\GrantHabilitation\GrantHabilitationRequest;
use App\Application\UseCase\Habilitation\GrantHabilitation\GrantHabilitationUseCase;
use App\Application\UseCase\Skill\CreateSkill\CreateSkillRequest;
use App\Application\UseCase\Skill\CreateSkill\CreateSkillUseCase;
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
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Demo network: the international structure and three national ones, validated accounts with
 * their roles, the skill and theme referentials, an AI budget. Built through the use cases, so
 * every Domain invariant holds.
 */
final class NetworkFixtures extends Fixture implements FixtureGroupInterface
{
    public const int FOUNDED = -420;

    public function __construct(
        private readonly CreateStructureUseCase $createStructure,
        private readonly CreatePlatformAdminUseCase $createAdmin,
        private readonly RegisterAccountUseCase $register,
        private readonly ReviewAccountUseCase $review,
        private readonly GrantHabilitationUseCase $grant,
        private readonly CreateSkillUseCase $createSkill,
        private readonly CreateThemeUseCase $createTheme,
        private readonly SetAiBudgetUseCase $setAiBudget,
        private readonly MembershipRepositoryInterface $memberships,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly DemoSecondFactor $secondFactor,
        private readonly ClockInterface $clock,
    ) {}

    public static function getGroups(): array
    {
        return [DemoDirectory::GROUP];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        // The network is older than what happens in it: the other fixtures tell a year of activity.
        DemoClock::travel(self::FOUNDED);
        try {
            $this->network();
        } finally {
            DemoClock::back();
        }
    }

    /**
     * @throws DomainException
     */
    private function network(): void
    {
        $admin = $this->createAdmin->execute(new CreatePlatformAdminRequest(DemoDirectory::ADMIN, 'Ada Admin', DemoDirectory::PASSWORD))->readModel->id;
        $this->secondFactor->enrol($admin);
        $international = $this->createStructure->execute(new CreateStructureRequest($admin, 'ADESS-INT', 'ADESS International', 'international', ['fr', 'en']))->readModel->id;
        $structures = [
            'ADESS-FR' => $this->createStructure->execute(new CreateStructureRequest($admin, 'ADESS-FR', 'ADESS France', 'national', ['fr'], 'FR', $international))->readModel->id,
            'ADESS-BE' => $this->createStructure->execute(new CreateStructureRequest($admin, 'ADESS-BE', 'ADESS Belgique', 'national', ['fr', 'nl'], 'BE', $international))->readModel->id,
            'ADESS-CI' => $this->createStructure->execute(new CreateStructureRequest($admin, 'ADESS-CI', 'ADESS Côte d\'Ivoire', 'national', ['fr'], 'CI', $international))->readModel->id,
        ];

        $members = [
            DemoDirectory::COORDINATOR => ['Chloé Martin', 'ADESS-FR', 'coordinator'],
            DemoDirectory::STRUCTURE_ADMIN => ['Marc Durand', 'ADESS-FR', 'admin'],
            DemoDirectory::REVIEWER => ['Rémi Bernard', 'ADESS-FR', 'coordinator'],
            DemoDirectory::VOLUNTEER => ['Léa Petit', 'ADESS-FR', 'member'],
            DemoDirectory::BELGIAN_ADMIN => ['Sofie Peeters', 'ADESS-BE', 'admin'],
            DemoDirectory::APPLICANT => ['Nina Kouassi', null, null],
            DemoDirectory::PRESIDENT => ['Paule Lefèvre', null, null],
            DemoDirectory::REPRESENTATIVE => ['Olga Moreau', null, null],
            DemoDirectory::ORGANISATION_USER => ['Omar Diallo', null, null],
            DemoDirectory::OTHER_REPRESENTATIVE => ['Bruno Lambert', null, null],
        ];
        foreach ($members as $email => [$name, $structure, $role]) {
            $id = $this->register->execute(new RegisterAccountRequest($email, $name, DemoDirectory::PASSWORD))->readModel->id;
            $this->review->execute(new ReviewAccountRequest($admin, $id, 'validate'));
            if ('admin' === $role || DemoDirectory::PRESIDENT === $email) {
                // Administering a structure and holding a power both make the second factor mandatory.
                $this->secondFactor->enrol($id);
            }
            if (null !== $structure && null !== $role) {
                $this->grant->execute(new GrantHabilitationRequest($admin, $structures[$structure], $email, $role));
                $this->memberships->save(Membership::start(MembershipId::make($this->idGenerator->generate()), AccountId::make($id), StructureId::make($structures[$structure]), $this->clock->now()));
            }
        }
        $this->register->execute(new RegisterAccountRequest(DemoDirectory::PENDING, 'Paul Attente', DemoDirectory::PASSWORD));

        foreach ([['first-aid', 'Premiers secours', 'First aid'], ['logistics', 'Logistique', 'Logistics'], ['crisis-management', 'Gestion de crise', 'Crisis management']] as [$code, $fr, $en]) {
            $this->createSkill->execute(new CreateSkillRequest($admin, $code, $fr, $en));
        }
        $this->createTheme->execute(new CreateThemeRequest($admin, 'food-aid', 'Aide alimentaire', 'Food aid', 'alimentaire, distribution, colis, repas, food'));
        $this->createTheme->execute(new CreateThemeRequest($admin, 'emergency', 'Urgence et crise', 'Emergency and crisis', 'crise, inondation, urgence, évacuation, flood'));

        $this->setAiBudget->execute(new SetAiBudgetRequest($admin, $structures['ADESS-FR'], 5000));
    }
}
