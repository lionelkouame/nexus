<?php

declare(strict_types=1);

namespace App\Tests\Api\Report;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Entity\Organisation;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Activation\Component;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Report\CompleteQuarter;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\FakeComponentAccess;
use App\Tests\Support\OrganisationFactory;
use Symfony\Component\Uid\Uuid;

/**
 * Collective reports from what each organisation allows (issue #137, LOT 04 § 7). The organisations
 * are test data; some play real ones, some are marked fictitious.
 *
 * @phpstan-type Figures array{indicator: string, answers: array<string, int>, measures: array<string, ?int>}
 * @phpstan-type Figure array{measure: string, countries: array<string, int>, others?: int, total?: int, withheld: bool}
 * @phpstan-type Body array{levels: array<string, ?string>, decisions: list<array{level: string}>, organisations: int, fictitiousExcluded: int, indicators: list<Figures>, threshold: int, figures: list<Figure>}
 */
final class CollectiveReportApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string INTERNATIONAL = '/api/v1/international-report';

    /** @var array{international: string, france: string, belgium: string} */
    private array $network;

    protected function tearDown(): void
    {
        FakeComponentAccess::openAll();
        parent::tearDown();
    }

    public function testTheNationalReportCountsOnlyWhatIsAllowed(): void
    {
        $client = $this->open();
        [$alpha, $beta, $gamma, $delta] = [$this->organisation('Alpha'), $this->organisation('Bêta'), $this->organisation('Gamma'), $this->organisation('Delta')];
        $training = $this->organisation('Formation', fictitious: true);
        foreach ([$alpha, $beta, $gamma, $training] as $organisation) {
            $this->request($organisation, new \DateTimeImmutable());
        }
        $this->as($client, 'olga');
        self::assertSame(['observed_activity' => null, 'requests' => null, 'documented_actions' => null, 'collective_needs' => null], $this->get($client, $this->sharing($alpha))['levels']);
        foreach ([[$alpha, 'requests', 'national'], [$training, 'requests', 'national'], [$gamma, 'requests', 'none'], [$delta, 'requests', 'international'], [$delta, 'documented_actions', 'national']] as [$organisation, $indicator, $level]) {
            $this->post($client, $this->sharing($organisation), ['indicator' => $indicator, 'level' => $level], 200);
        }
        $url = "/api/v1/structures/{$this->network['france']}/collective-report";
        $this->get($client, $url, 403);

        $this->as($client, 'marc');
        $report = $this->get($client, $url);
        self::assertSame([4, 1], [$report['organisations'], $report['fictitiousExcluded']]);
        $indicators = array_column($report['indicators'], null, 'indicator');
        self::assertSame(['shared' => 1, 'no_activity' => 1, 'no_data' => 0, 'not_shared' => 1, 'no_answer' => 1], $indicators['requests']['answers']);
        self::assertSame(['expertise_requests' => 1], $indicators['requests']['measures']);
        self::assertSame(1, $indicators['documented_actions']['answers']['no_data']);
        self::assertSame(['actions_followed' => null, 'actions_documented' => null, 'actions_verified' => null], $indicators['documented_actions']['measures'], 'Nothing to count is not zero.');
        self::assertStringNotContainsString('Alpha', (string) $client->getResponse()?->getContent());
        $this->get($client, $url.'?from=2026-02-01&to=2026-01-01', 422);
        $this->get($client, '/api/v1/structures/0198a3a0-0000-7000-8000-000000000000/collective-report', 404);
        foreach ([$this->sharing($alpha), "/api/v1/organisations/{$alpha}/plan-report"] as $private) {
            $this->get($client, $private, 404);
        }

        // A withdrawal works at once.
        $this->as($client, 'olga');
        $decisions = $this->post($client, $this->sharing($alpha), ['indicator' => 'requests', 'level' => 'none'], 200)['decisions'];
        self::assertSame(['none', 'national'], array_column($decisions, 'level'));
        self::assertCount(2, $this->post($client, $this->sharing($alpha), ['indicator' => 'requests', 'level' => 'none'], 200)['decisions'], 'The same choice again decides nothing.');
        $this->as($client, 'marc');
        self::assertSame(['expertise_requests' => 0], array_column($this->get($client, $url)['indicators'], 'measures', 'indicator')['requests']);
    }

    public function testInternationalGetsAnonymisedTotalsOnceActivated(): void
    {
        $client = $this->open();
        $client->request('GET', self::INTERNATIONAL, ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);
        $past = new \DateTimeImmutable(CompleteQuarter::last(Day::of(new \DateTimeImmutable()))->firstDay()->value().' 12:00');
        $this->as($client, 'olga');
        $french = [];
        foreach (range(1, 6) as $number) {
            $organisation = $this->organisation("Organisation {$number}", 6 === $number ? 'belgium' : 'france', registeredAt: $past);
            $this->request($organisation, $past->modify('+10 days'));
            $this->post($client, $this->sharing($organisation), ['indicator' => 'requests', 'level' => 'international'], 200);
            $french[] = $organisation;
        }
        $training = $this->organisation('Formation', 'belgium', true, $past);
        $this->request($training, $past->modify('+10 days'));
        $this->post($client, $this->sharing($training), ['indicator' => 'requests', 'level' => 'international'], 200);

        $this->as($client, 'marc');
        $this->get($client, self::INTERNATIONAL, 403);
        $this->as($client, 'ines');
        FakeComponentAccess::close(Component::InternationalReports);
        $this->get($client, self::INTERNATIONAL, 403);
        FakeComponentAccess::openAll();
        $this->get($client, self::INTERNATIONAL.'?quarter=2026', 422);
        $this->get($client, "/api/v1/structures/{$this->network['france']}/collective-report", 403);
        $report = $this->get($client, self::INTERNATIONAL);
        $figure = self::requests($report);
        self::assertSame([5, 5, 5, true], [$report['threshold'], array_sum($figure['countries']), $figure['total'] ?? null, $figure['withheld']]);
        self::assertCount(1, $figure['countries']);
        self::assertStringNotContainsString('Organisation 1', (string) $client->getResponse()?->getContent());

        // One withdraws: France alone is too small, so both countries are put together.
        $this->as($client, 'olga');
        $this->post($client, $this->sharing($french[0]), ['indicator' => 'requests', 'level' => 'national'], 200);
        $this->as($client, 'ines');
        $figure = self::requests($this->get($client, self::INTERNATIONAL));
        self::assertSame([[], 5, 5, false], [$figure['countries'], $figure['others'] ?? null, $figure['total'] ?? null, $figure['withheld']]);
    }

    public function testOnlyARepresentativeDecides(): void
    {
        $client = $this->open();
        $alpha = $this->organisation('Alpha');
        $client->request('GET', $this->sharing($alpha), ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);
        $this->factory()->access($alpha, 'lina@adess.test');
        foreach (['lina' => 403, 'marc' => 404, 'ines' => 404] as $other => $status) {
            $this->as($client, $other);
            $this->get($client, $this->sharing($alpha), $status);
            $this->post($client, $this->sharing($alpha), ['indicator' => 'requests', 'level' => 'national'], $status);
        }
        $this->as($client, 'olga');
        $this->post($client, $this->sharing($alpha), ['indicator' => 'score', 'level' => 'national'], 422);
        $this->post($client, $this->sharing($alpha), ['indicator' => 'requests', 'level' => 'everyone'], 422);
    }

    /**
     * @param Body $report
     *
     * @return Figure
     */
    private static function requests(array $report): array
    {
        return array_column($report['figures'], null, 'measure')['expertise_requests'];
    }

    private function open(): Client
    {
        $client = static::createClient();
        $this->network = self::network();
        foreach (['marc' => 'france', 'ines' => 'international', 'olga' => null, 'lina' => null] as $name => $structure) {
            self::accounts()->create($name.'@adess.test', ucfirst($name));
            if (null !== $structure) {
                self::habilitations()->grant($name.'@adess.test', $this->network[$structure], 'admin');
            }
        }

        return $client;
    }

    /**
     * @param 'france'|'belgium' $structure
     */
    private function organisation(string $name, string $structure = 'france', bool $fictitious = false, ?\DateTimeImmutable $registeredAt = null): string
    {
        return $this->factory()->admitted($this->network[$structure], 'olga@adess.test', $name, $fictitious, $registeredAt);
    }

    private function request(string $organisationId, \DateTimeImmutable $submittedAt): void
    {
        $organisations = static::getContainer()->get(OrganisationRepositoryInterface::class);
        $organisation = $organisations->get(OrganisationId::make($organisationId));
        static::getContainer()->get(ExpertiseRepositoryInterface::class)->save(new ExpertiseRequest(ExpertiseRequestId::make(Uuid::v7()->toRfc4122()), $organisation->id(), $organisation->structureId(), false, new Label('Guide'), new Text('Test'), DeliverableKind::Guide, null, null, null, new Day('2099-01-01'), $organisation->registeredBy(), $submittedAt));
    }

    private function factory(): OrganisationFactory
    {
        $factory = static::getContainer()->get(OrganisationFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof OrganisationFactory);

        return $factory;
    }

    private function sharing(string $organisation): string
    {
        return "/api/v1/organisations/{$organisation}/indicator-sharing";
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return Body
     */
    private function post(Client $client, string $url, array $body, int $status): array
    {
        $response = $client->request('POST', $url, ['headers' => self::json(), 'json' => $body]);
        self::assertResponseStatusCodeSame($status, $url);
        /** @var Body $content */
        $content = $response->toArray(false);

        return $content;
    }

    /**
     * @return Body
     */
    private function get(Client $client, string $url, int $status = 200): array
    {
        $response = $client->request('GET', $url, ['headers' => self::json()]);
        self::assertResponseStatusCodeSame($status, $url);
        /** @var Body $content */
        $content = $response->toArray(false);

        return $content;
    }

    private function as(Client $client, string $name): void
    {
        $client->loginUser(self::accounts()->securityUser($name.'@adess.test'));
    }
}
