<?php

declare(strict_types=1);

namespace App\Tests\Api\Organisation;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Domain\ValueObject\Activation\Component;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\FakeComponentAccess;

/**
 * Member organisations and their private spaces (issue #128, LOT 01 step 4). Fictitious data only.
 *
 * @phpstan-type Access array{id: string, status: string, role: string, accountName: string}
 * @phpstan-type Body array{id: string, status: string, eligibility: string, eligible: bool, missing: list<string>, role: string, accesses: list<Access>, history: list<array{kind: string, subjectName: ?string, note: ?string}>}
 */
final class OrganisationApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string UNKNOWN = '0198a3a0-0000-7000-8000-000000000000';

    public function testASpaceIsOpenOnlyToThePeopleItsOrganisationDesignated(): void
    {
        $client = static::createClient();
        [$france, $international] = $this->team();
        $alpha = $this->admitted($client, $france, 'Alpha fictive', 'FICTIF-A');
        $beta = $this->admitted($client, $france, 'Bêta fictive', 'FICTIF-B');
        $this->represent($client, $alpha, 'olga@adess.test');
        $this->represent($client, $beta, 'bruno@adess.test');
        self::accounts()->create('inter@adess.test', secondFactor: true);
        self::habilitations()->grant('inter@adess.test', $international, 'admin');

        $this->as($client, 'olga@adess.test');
        $space = $this->get($client, "/api/v1/organisations/{$alpha}/space");
        self::assertSame(['representative', 1], [$space['role'], \count($space['accesses'])]);
        // Another organisation of the same association, a member, a coordinator, the administrator
        // of the association, its president, International and the platform administrator.
        $this->get($client, "/api/v1/organisations/{$beta}/space", 404);
        self::accounts()->create('ada@adess.test', platformAdmin: true);
        foreach (['bruno', 'lea', 'chloe', 'marc', 'paule', 'inter', 'ada'] as $outsider) {
            $this->as($client, $outsider.'@adess.test');
            $this->get($client, "/api/v1/organisations/{$alpha}/space", 404);
        }

        // Its administrative record belongs to the association, not to the organisation.
        foreach (['olga', 'bruno', 'lea', 'chloe', 'inter', 'ada'] as $outsider) {
            $this->as($client, $outsider.'@adess.test');
            $this->get($client, "/api/v1/organisations/{$alpha}", 404);
            $this->get($client, "/api/v1/structures/{$france}/organisations", 403);
        }
        foreach (['marc', 'paule'] as $reader) {
            $this->as($client, $reader.'@adess.test');
            self::assertSame('admitted', $this->get($client, "/api/v1/organisations/{$alpha}")['status']);
        }
    }

    public function testAnAccessIsAskedGrantedAcceptedThenWithdrawnAtOnce(): void
    {
        $client = static::createClient();
        [$france] = $this->team();
        $alpha = $this->admitted($client, $france, 'Alpha fictive', 'FICTIF-A');
        $this->represent($client, $alpha, 'olga@adess.test');
        $accesses = "/api/v1/organisations/{$alpha}/accesses";
        $request = ['email' => 'omar@adess.test', 'endsOn' => self::day(30)];

        $this->as($client, 'olga@adess.test');
        $this->post($client, $accesses, ['email' => 'nobody@adess.test'] + $request, 422);
        $this->post($client, $accesses, ['endsOn' => self::day(400)] + $request, 422);
        $this->post($client, $accesses, ['endsOn' => self::day(-1)] + $request, 422);
        $access = $this->post($client, $accesses, $request, 201);
        self::assertSame('requested', $access['status']);
        $this->post($client, $accesses, $request, 409);
        $decision = "/api/v1/organisation-accesses/{$access['id']}/decision";
        $this->post($client, $decision, ['decision' => 'grant'], 403);

        $this->as($client, 'omar@adess.test');
        $this->post($client, $decision, ['decision' => 'accept'], 422);
        $this->as($client, 'marc@adess.test');
        $this->post($client, $decision, ['decision' => 'grant'], 200);
        $this->post($client, $decision, ['decision' => 'accept'], 403);
        $this->as($client, 'omar@adess.test');
        $this->get($client, "/api/v1/organisations/{$alpha}/space", 404);
        self::assertSame('active', $this->post($client, $decision, ['decision' => 'accept'], 200)['status']);
        $space = $this->get($client, "/api/v1/organisations/{$alpha}/space");
        self::assertSame(['user', [], []], [$space['role'], $space['accesses'], $space['history']], 'A user does not see who else has access.');
        $this->post($client, $accesses, ['email' => 'lea@adess.test'] + $request, 403);

        $this->as($client, 'lea@adess.test');
        $this->post($client, $decision, ['decision' => 'revoke', 'reason' => 'x'], 404);
        $this->as($client, 'olga@adess.test');
        $this->post($client, $decision, ['decision' => 'revoke'], 422);
        $this->post($client, $decision, ['decision' => 'revoke', 'reason' => 'Départ fictif'], 200);
        $this->as($client, 'omar@adess.test');
        $this->get($client, "/api/v1/organisations/{$alpha}/space", 404);
        self::assertSame([], $client->request('GET', '/api/v1/me/organisations', ['headers' => self::json()])->toArray());
        $this->as($client, 'olga@adess.test');
        self::assertSame(['access_revoked', 'access_accepted', 'access_granted', 'access_requested'], array_column(\array_slice($this->get($client, "/api/v1/organisations/{$alpha}/space")['history'], 0, 4), 'kind'));
    }

    public function testTheEligibilityIsAHumanDecisionOnceEveryConditionIsMet(): void
    {
        $client = static::createClient();
        [$france] = $this->team();
        $alpha = $this->admitted($client, $france, 'Alpha fictive', 'FICTIF-A');
        $url = "/api/v1/organisations/{$alpha}";
        $criteria = "/api/v1/structures/{$france}/eligibility-criteria";

        $this->post($client, $criteria, ['label' => 'Critère'], 403);
        $this->as($client, 'paule@adess.test');
        self::assertSame(['no_representative', 'no_criteria'], $this->get($client, $url)['missing']);
        $this->post($client, $url.'/eligibility', ['eligible' => true], 422);
        $this->post($client, $criteria, ['label' => ''], 422);
        $criterion = $this->post($client, $criteria, ['label' => 'Cotisation fictive à jour'], 201)['id'];

        $this->represent($client, $alpha, 'olga@adess.test');
        $this->as($client, 'marc@adess.test');
        $check = ['criterionId' => $criterion, 'met' => true, 'reference' => 'Reçu fictif'];
        $this->post($client, $url.'/checks', ['criterionId' => self::UNKNOWN] + $check, 404);
        $checked = $this->post($client, $url.'/checks', $check, 201);
        self::assertSame([[], false, 'not_decided'], [$checked['missing'], $checked['eligible'], $checked['eligibility']], 'A payment alone decides nothing.');
        $this->post($client, $url.'/eligibility', ['eligible' => true], 403);

        $this->as($client, 'paule@adess.test');
        $this->post($client, $url.'/checks', $check, 403);
        $eligible = $this->post($client, $url.'/eligibility', ['eligible' => true], 200);
        self::assertTrue($eligible['eligible']);
        self::assertSame(['eligible', 'mandate:president'], [$eligible['history'][0]['kind'], $eligible['history'][0]['note']]);
        $this->as($client, 'olga@adess.test');
        self::assertTrue($this->get($client, $url.'/space')['eligible']);

        $this->as($client, 'marc@adess.test');
        $expired = $this->post($client, $url.'/checks', ['met' => false] + $check, 201);
        self::assertSame([false, 'eligible'], [$expired['eligible'], $expired['eligibility']], 'The decision has no effect while a condition is missing.');
        $this->as($client, 'paule@adess.test');
        $this->post($client, $url.'/eligibility', ['eligible' => false], 422);
        self::assertSame('not_eligible', $this->post($client, $url.'/eligibility', ['eligible' => false, 'reason' => 'Fictif'], 200)['eligibility']);
        $this->post($client, "/api/v1/eligibility-criteria/{$criterion}/retirement", null, 200);
        $this->post($client, "/api/v1/eligibility-criteria/{$criterion}/retirement", null, 422);
        self::assertSame([], $client->request('GET', $criteria, ['headers' => self::json()])->toArray());
    }

    public function testBeingEligibleDoesNotOpenGlobalCrisis(): void
    {
        $client = static::createClient();
        [$france] = $this->team();
        $alpha = $this->admitted($client, $france, 'Alpha fictive', 'FICTIF-A');
        $this->represent($client, $alpha, 'olga@adess.test');
        $this->as($client, 'paule@adess.test');
        $criterion = $this->post($client, "/api/v1/structures/{$france}/eligibility-criteria", ['label' => 'Critère fictif'], 201)['id'];
        $this->as($client, 'marc@adess.test');
        $this->post($client, "/api/v1/organisations/{$alpha}/checks", ['criterionId' => $criterion, 'met' => true, 'reference' => 'Preuve fictive'], 201);
        $this->as($client, 'paule@adess.test');
        self::assertTrue($this->post($client, "/api/v1/organisations/{$alpha}/eligibility", ['eligible' => true], 200)['eligible']);

        // Olga is also a member of the association: only the closure can refuse them the exercises.
        self::habilitations()->grant('olga@adess.test', $france, 'member');
        $this->as($client, 'olga@adess.test');
        $this->get($client, "/api/v1/structures/{$france}/exercises");
        FakeComponentAccess::close(Component::GlobalCrisis);
        try {
            $this->get($client, "/api/v1/structures/{$france}/exercises", 403);
        } finally {
            FakeComponentAccess::openAll();
        }
    }

    public function testASuspensionClosesTheSpaceAndAnEndRevokesEveryAccess(): void
    {
        $client = static::createClient();
        [$france] = $this->team();
        $alpha = $this->admitted($client, $france, 'Alpha fictive', 'FICTIF-A');
        $this->represent($client, $alpha, 'olga@adess.test');
        $status = "/api/v1/organisations/{$alpha}/status";

        $this->as($client, 'marc@adess.test');
        $this->post($client, $status, ['decision' => 'admit', 'reference' => 'Convention'], 422);
        $this->post($client, $status, ['decision' => 'suspend'], 422);
        $this->post($client, $status, ['decision' => 'suspend', 'reason' => 'Fictif'], 200);
        $this->as($client, 'olga@adess.test');
        $this->get($client, "/api/v1/organisations/{$alpha}/space", 404);
        $this->as($client, 'marc@adess.test');
        $this->post($client, $status, ['decision' => 'reinstate'], 200);
        $this->as($client, 'olga@adess.test');
        $this->get($client, "/api/v1/organisations/{$alpha}/space");
        $this->as($client, 'marc@adess.test');
        $ended = $this->post($client, $status, ['decision' => 'end', 'reason' => 'Fictif'], 200);
        self::assertSame(['ended', 'revoked'], [$ended['status'], $ended['accesses'][0]['status']]);
        $this->post($client, $status, ['decision' => 'reinstate'], 422);
    }

    public function testOnlyTheAdministratorsOfANationalAssociationRegisterOrganisations(): void
    {
        $client = static::createClient();
        [$france, $international] = $this->team();
        $url = "/api/v1/structures/{$france}/organisations";
        $body = ['name' => 'Alpha fictive', 'legalIdentifier' => 'FICTIF-A'];
        $this->get($client, $url, 401);

        $this->as($client, 'marc@adess.test');
        $alpha = $this->post($client, $url, $body, 201);
        self::assertSame('candidate', $alpha['status']);
        $this->post($client, $url, $body, 409);
        $this->post($client, $url, ['name' => ''] + $body, 422);
        $this->post($client, '/api/v1/structures/'.self::UNKNOWN.'/organisations', $body, 404);
        $representative = ['email' => 'olga@adess.test', 'reference' => 'Désignation fictive', 'endsOn' => self::day(30)];
        $this->post($client, "/api/v1/organisations/{$alpha['id']}/representatives", $representative, 422);
        $this->post($client, "/api/v1/organisations/{$alpha['id']}/status", ['decision' => 'admit'], 422);
        $this->post($client, "/api/v1/organisations/{$alpha['id']}/status", ['decision' => 'admit', 'reference' => 'Convention fictive'], 200);
        $this->post($client, "/api/v1/organisations/{$alpha['id']}/representatives", ['email' => 'marc@adess.test'] + $representative, 403);

        self::accounts()->create('inter@adess.test', secondFactor: true);
        self::habilitations()->grant('inter@adess.test', $international, 'admin');
        $this->as($client, 'inter@adess.test');
        $this->post($client, "/api/v1/structures/{$international}/organisations", $body, 422);
        self::accounts()->create('ada@adess.test', platformAdmin: true);
        foreach (['chloe', 'paule', 'ada'] as $other) {
            $this->as($client, $other.'@adess.test');
            $this->post($client, $url, $body, 403);
        }
    }

    /**
     * Marc administers ADESS France, Paule presides over it, Chloé coordinates it, Léa is a
     * member. Olga, Omar and Bruno have an account and no role in the network.
     *
     * @return array{string, string} France and International
     */
    private function team(): array
    {
        $network = self::network();
        foreach (['marc' => 'admin', 'chloe' => 'coordinator', 'lea' => 'member', 'paule' => null, 'olga' => null, 'omar' => null, 'bruno' => null] as $name => $role) {
            self::accounts()->create($name.'@adess.test', ucfirst($name), secondFactor: \in_array($name, ['marc', 'paule'], true));
            if (null !== $role) {
                self::habilitations()->grant($name.'@adess.test', $network['france'], $role);
            }
        }
        self::mandates()->record('paule@adess.test', $network['france']);

        return [$network['france'], $network['international']];
    }

    private function admitted(Client $client, string $structure, string $name, string $identifier): string
    {
        $this->as($client, 'marc@adess.test');
        $id = $this->post($client, "/api/v1/structures/{$structure}/organisations", ['name' => $name, 'legalIdentifier' => $identifier], 201)['id'];
        $this->post($client, "/api/v1/organisations/{$id}/status", ['decision' => 'admit', 'reference' => 'Convention fictive'], 200);

        return $id;
    }

    private function represent(Client $client, string $organisation, string $email): void
    {
        $this->as($client, 'marc@adess.test');
        $access = $this->post($client, "/api/v1/organisations/{$organisation}/representatives", ['email' => $email, 'reference' => 'Désignation fictive', 'endsOn' => self::day(90)], 201)['id'];
        $this->as($client, $email);
        $this->post($client, "/api/v1/organisation-accesses/{$access}/decision", ['decision' => 'accept'], 200);
    }

    /**
     * @param array<string, mixed>|null $body
     *
     * @return Body
     */
    private function post(Client $client, string $url, ?array $body, int $status): array
    {
        $response = $client->request('POST', $url, ['headers' => self::json()] + (null === $body ? [] : ['json' => $body]));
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

    private function as(Client $client, string $email): void
    {
        $client->loginUser(self::accounts()->securityUser($email));
    }

    private static function day(int $offset): string
    {
        return new \DateTimeImmutable('today')->modify(\sprintf('%+d days', $offset))->format('Y-m-d');
    }
}
