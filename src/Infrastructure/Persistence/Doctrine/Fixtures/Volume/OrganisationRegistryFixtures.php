<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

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
use App\Application\UseCase\Organisation\RetireEligibilityCriterion\RetireEligibilityCriterionRequest;
use App\Application\UseCase\Organisation\RetireEligibilityCriterion\RetireEligibilityCriterionUseCase;
use App\Domain\Entity\EligibilityCriterion;
use App\Domain\Exception\DomainException;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Structure\StructureId;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, organisations: invented organisations in every status, their representatives and
 * users (accesses in force, waiting, refused, revoked, expired), and the eligibility criteria.
 *
 * @phpstan-import-type DemoOrganisation from OrganisationCatalogue
 */
final class OrganisationRegistryFixtures extends Fixture implements DependentFixtureInterface
{
    public function __construct(
        private readonly Crew $crew,
        private readonly Registry $registry,
        private readonly OrganisationRepositoryInterface $organisations,
        private readonly RegisterOrganisationUseCase $register,
        private readonly ChangeOrganisationStatusUseCase $changeStatus,
        private readonly DesignateRepresentativeUseCase $designate,
        private readonly RequestOrganisationAccessUseCase $requestAccess,
        private readonly DecideOrganisationAccessUseCase $decideAccess,
        private readonly AddEligibilityCriterionUseCase $addCriterion,
        private readonly RetireEligibilityCriterionUseCase $retireCriterion,
        private readonly RecordEligibilityCheckUseCase $check,
        private readonly DecideEligibilityUseCase $decideEligibility,
    ) {}

    public function getDependencies(): array
    {
        return [GovernanceFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        try {
            foreach (OrganisationCatalogue::ORGANISATIONS as $code => $organisations) {
                $this->criteria($code);
                foreach ($organisations as $index => $organisation) {
                    $manager->clear();
                    $id = $this->organisation($code, $organisation);
                    if (Registry::works($organisation)) {
                        $manager->clear();
                        $this->eligibility($code, $id, $organisation['state'], max($organisation['day'] + 20, 'ADESS-FR' === $code ? -78 : -360), $index);
                    }
                }
            }
            $this->guidedOrganisation();
            $this->accesses();
        } finally {
            DemoClock::back();
        }
    }

    /**
     * @throws DomainException
     */
    private function criteria(string $code): void
    {
        $president = $this->crew->president($code);
        $structure = $this->crew->structure($code);
        DemoClock::travel('ADESS-FR' === $code ? -88 : -364);
        foreach (OrganisationCatalogue::CRITERIA as $label) {
            $criterion = $this->addCriterion->execute(new AddEligibilityCriterionRequest($president, $structure, $label))->readModel->id;
        }
        DemoClock::travel('ADESS-FR' === $code ? -84 : -362);
        $this->retireCriterion->execute(new RetireEligibilityCriterionRequest($president, $criterion));
    }

    /**
     * @param DemoOrganisation $organisation
     *
     * @throws DomainException
     */
    private function organisation(string $code, array $organisation): string
    {
        ['key' => $key, 'name' => $name, 'state' => $state, 'day' => $day] = $organisation;
        $admin = $this->crew->admin($code);
        DemoClock::travel($day);
        $id = $this->register->execute(new RegisterOrganisationRequest($admin, $this->crew->structure($code), $name, Registry::identifier($key, $name), str_ends_with($name, '(fictive)')))->readModel->id;
        if ('candidate' === $state) {
            return $id;
        }
        $representative = $this->crew->open(Registry::representative($key), $organisation['representative']);
        DemoClock::travel(min($day + 2, -1), '11:00');
        $this->changeStatus->execute(new ChangeOrganisationStatusRequest($admin, $id, 'admit', 'Convention '.strtoupper($key).' (exemple fictif)'));
        $access = $this->designate->execute(new DesignateRepresentativeRequest($admin, $id, Registry::representative($key), 'Lettre de désignation (exemple fictif)', DemoDirectory::day($day + 365)))->readModel->id;
        if ('designated' === $state) {
            return $id;
        }
        DemoClock::travel(min($day + 3, -1), '18:00');
        $this->decideAccess->execute(new DecideOrganisationAccessRequest($representative, $access, 'accept'));
        if (null !== $organisation['user']) {
            $user = $this->crew->open(Registry::user($key), $organisation['user']);
            $access = $this->request($representative, $id, Registry::user($key), $day + 350);
            DemoClock::travel($day + 4);
            $this->decideAccess->execute(new DecideOrganisationAccessRequest($admin, $access, 'grant'));
            DemoClock::travel($day + 5, '08:45');
            $this->decideAccess->execute(new DecideOrganisationAccessRequest($user, $access, 'accept'));
        }

        return $id;
    }

    /**
     * @throws DomainException
     */
    private function request(string $representative, string $organisation, string $email, int $end): string
    {
        return $this->requestAccess->execute(new RequestOrganisationAccessRequest($representative, $organisation, $email, DemoDirectory::day($end)))->readModel->id;
    }

    /**
     * Declared eligible once every criterion is met; one organisation misses a document, and the
     * document of another one is not valid any more.
     *
     * @throws DomainException
     */
    private function eligibility(string $code, string $organisation, string $state, int $day, int $index): void
    {
        $this->checks($code, $organisation, $day, 'ineligible' !== $state, 2 === $index ? -5 : 200 + $index);
        DemoClock::travel($day + 1);
        $request = 'ineligible' === $state
            ? new DecideEligibilityRequest($this->crew->president($code), $organisation, false, 'Un document manque au dossier (exemple fictif).')
            : new DecideEligibilityRequest($this->crew->president($code), $organisation, true);
        $this->decideEligibility->execute($request);
    }

    /**
     * @throws DomainException
     */
    private function checks(string $code, string $organisation, int $day, bool $complete, int $validUntil): void
    {
        $criteria = array_values(array_filter($this->organisations->criteriaOf(StructureId::make($this->crew->structure($code))), static fn (EligibilityCriterion $criterion): bool => $criterion->isActive()));
        DemoClock::travel($day);
        foreach ($criteria as $number => $criterion) {
            $met = $complete || 0 === $number;
            $this->check->execute(new RecordEligibilityCheckRequest($this->crew->admin($code), $organisation, $criterion->id()->value(), $met, \sprintf('Pièce fictive n° %d', $number + 1), $met ? DemoDirectory::day($validUntil) : null));
        }
    }

    /**
     * The criteria added here also hold for the organisation of the guided path: it stays eligible.
     *
     * @throws DomainException
     */
    private function guidedOrganisation(): void
    {
        $this->checks('ADESS-FR', $this->registry->organisation('ADESS-FR', 'FICTIF-ALPHA')->id()->value(), 0, true, 180);
    }

    /**
     * Accesses asked for by the representatives of three French organisations, one in each state.
     *
     * @throws DomainException
     */
    private function accesses(): void
    {
        $admin = $this->crew->admin('ADESS-FR');
        $organisation = $this->registry->organisation('ADESS-FR', 'TEST-TILLEULS')->id()->value();
        $representative = $this->crew->id(Registry::representative('tilleuls'));
        foreach ([
            ['attente', 'Nour Haddad', -2, 200, null],
            ['accordee', 'Quentin Vidal', -5, 200, 'grant'],
            ['refusee', 'Barbara Lindqvist', -40, 100, 'refuse'],
            ['revoquee', 'Sacha Morin', -90, 150, 'revoke'],
            ['expiree', 'Delphine Oury', -120, -30, 'accept'],
        ] as [$key, $name, $day, $end, $outcome]) {
            DemoClock::travel($day - 1);
            $person = $this->crew->open('acces.'.$key.'@adess.demo', $name);
            DemoClock::travel($day);
            $access = $this->request($representative, $organisation, 'acces.'.$key.'@adess.demo', $end);
            if (null === $outcome) {
                continue;
            }
            DemoClock::travel($day + 1);
            if ('refuse' === $outcome) {
                $this->decideAccess->execute(new DecideOrganisationAccessRequest($admin, $access, 'refuse', 'La demande ne précise pas la fonction de la personne.'));
                continue;
            }
            $this->decideAccess->execute(new DecideOrganisationAccessRequest($admin, $access, 'grant'));
            if ('grant' === $outcome) {
                continue;
            }
            $this->decideAccess->execute(new DecideOrganisationAccessRequest($person, $access, 'accept'));
            if ('revoke' === $outcome) {
                DemoClock::travel($day + 50);
                $this->decideAccess->execute(new DecideOrganisationAccessRequest($representative, $access, 'revoke', 'Changement de poste.'));
            }
        }
    }
}
