<?php

declare(strict_types=1);

namespace App\Tests\Api\Expertise;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\OrganisationFactory;
use App\Tests\Support\SkillFactory;

/**
 * The requests for expertise of the organisations (issue #135, LOT 04 § 5). Fictitious data only.
 *
 * @phpstan-type Version array{id: string, number: int, status: string, content: string, authorName?: string, reviewNote?: string}
 * @phpstan-type Body array{id: string, organisationName?: string, organisationId?: string, status: string, answer?: string, existingWork?: string, missionId?: string, late: bool, referenceEvolved: bool, deliverables: list<Version>, volunteers: list<array{accountId: string, name: string, conflict?: string, assigned: bool, skillVerified?: bool}>}
 */
final class ExpertiseApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const string UNKNOWN = '0198a3a0-0000-7000-8000-000000000000';
    private const array DELIVERABLE = ['content' => 'Guide fictif', 'sources' => 'SIM-REF-01 v1', 'limits' => 'Exemple sans portée réelle'];

    private string $france;
    private string $alpha;
    private string $project;

    public function testARequestIsAcceptedWorkedOnByAVolunteerReviewedAndDelivered(): void
    {
        $client = $this->open();
        $id = $this->submit($client);
        $url = "/api/v1/expertise-requests/{$id}";

        // The coordination reads the request, not who asks.
        $this->as($client, 'chloe');
        $seen = $this->get($client, $url);
        self::assertSame([null, null], [$seen['organisationName'] ?? null, $seen['organisationId'] ?? null]);
        $accept = ['decision' => 'accept', 'projectId' => $this->project, 'existingWork' => 'Aucun guide trouvé'];
        $this->post($client, $url.'/decision', ['existingWork' => ''] + $accept, 422);
        $this->post($client, $url.'/decision', ['projectId' => self::UNKNOWN] + $accept, 404);
        $this->post($client, $url.'/decision', ['dueOn' => self::day(-1)] + $accept, 422);
        self::assertArrayNotHasKey('missionId', $this->get($client, $url), 'A refused decision opens no mission.');
        $accepted = $this->post($client, $url.'/decision', $accept, 200);
        self::assertSame('in_progress', $accepted['status']);
        $mission = $accepted['missionId'] ?? '';
        self::assertStringNotContainsString('Alpha', (string) $client->request('GET', "/api/v1/projects/{$this->project}/missions", ['headers' => self::json()])->getContent());

        // Nobody is assigned without volunteering, nor with a conflict of interest.
        $lea = self::accounts()->securityUser('lea@adess.test')->id();
        $this->post($client, "/api/v1/missions/{$mission}/assignments", ['accountId' => $lea], 422);
        $volunteering = "/api/v1/missions/{$mission}/expert-applications";
        $this->as($client, 'noe');
        $this->post($client, $volunteering, ['noConflict' => true, 'conflict' => 'Ancien salarié'], 422);
        $this->post($client, $volunteering, [], 422);
        $this->post($client, $volunteering, ['conflict' => 'Ancien salarié (fictif)'], 201);
        $this->as($client, 'lea');
        $this->post($client, "/api/v1/missions/{$mission}/applications", [], 422);
        $this->get($client, $url, 404);
        $this->post($client, $volunteering, ['noConflict' => true], 201);
        $this->post($client, $volunteering, ['noConflict' => true], 409);
        $this->as($client, 'chloe');
        $volunteers = $this->get($client, $url)['volunteers'];
        self::assertSame(['Ancien salarié (fictif)', null], array_map(static fn (array $volunteer): ?string => $volunteer['conflict'] ?? null, $volunteers));
        $this->post($client, "/api/v1/missions/{$mission}/assignments", ['accountId' => $volunteers[0]['accountId']], 422);
        $this->post($client, $url.'/deliverables', self::DELIVERABLE, 403);
        $this->post($client, "/api/v1/missions/{$mission}/assignments", ['accountId' => $lea], 200);

        // Nothing reaches the organisation before a review by someone else.
        $this->as($client, 'lea');
        $this->post($client, $url.'/deliverables', ['limits' => ''] + self::DELIVERABLE, 422);
        $version = $this->post($client, $url.'/deliverables', self::DELIVERABLE, 201)['deliverables'][0];
        $this->post($client, $url.'/deliverables', self::DELIVERABLE, 422);
        $this->post($client, "/api/v1/expertise-deliverables/{$version['id']}/review", ['decision' => 'validate'], 403);
        $this->as($client, 'olga');
        self::assertSame([[], null, null], [$this->get($client, $url)['deliverables'], $this->get($client, $url)['existingWork'] ?? null, $this->get($client, $url)['missionId'] ?? null]);
        $this->post($client, "/api/v1/expertise-deliverables/{$version['id']}/review", ['decision' => 'validate'], 403);
        $this->as($client, 'chloe');
        $review = "/api/v1/expertise-deliverables/{$version['id']}/review";
        $this->post($client, $review, ['decision' => 'request_changes'], 422);
        $this->post($client, $review, ['decision' => 'request_changes', 'note' => 'Préciser les limites'], 200);
        $this->post($client, $review, ['decision' => 'validate'], 422);
        $this->post($client, '/api/v1/expertise-deliverables/'.self::UNKNOWN.'/review', ['decision' => 'validate'], 404);
        $this->as($client, 'lea');
        $second = $this->post($client, $url.'/deliverables', ['content' => 'Guide fictif, version 2'] + self::DELIVERABLE, 201)['deliverables'][0];
        $this->as($client, 'chloe');
        self::assertSame('delivered', $this->post($client, "/api/v1/expertise-deliverables/{$second['id']}/review", ['decision' => 'validate'], 200)['status']);
        $this->as($client, 'olga');
        $delivered = $this->get($client, $url);
        self::assertSame(['delivered', [[2, 'Guide fictif, version 2', null]]], [$delivered['status'], array_map(static fn (array $item): array => [$item['number'], $item['content'], $item['authorName'] ?? null], $delivered['deliverables'])], 'Only the validated version, without its author.');
        $inbox = (string) $client->request('GET', '/api/v1/me/notifications', ['headers' => self::json()])->getContent();
        self::assertStringContainsString('expertise_updated', $inbox);
        self::assertStringNotContainsString('Guide de continuité', $inbox);
        $this->post($client, $url.'/decision', ['decision' => 'withdraw'], 422);
    }

    public function testARequestIsDeclinedUnavailableOrWithdrawn(): void
    {
        $client = $this->open();
        [$declined, $unavailable, $withdrawn] = [$this->submit($client), $this->submit($client), $this->submit($client, ['shareName' => true])];
        $this->as($client, 'chloe');
        $names = array_column($client->request('GET', "/api/v1/structures/{$this->france}/expertise-requests", ['headers' => self::json()])->toArray(), 'organisationName', 'id');
        self::assertSame([$withdrawn => 'Alpha fictive'], $names, 'Only the organisation that chose to share its name is named.');
        $url = static fn (string $id): string => "/api/v1/expertise-requests/{$id}/decision";
        $this->post($client, $url($declined), ['decision' => 'decline'], 422);
        $this->post($client, $url($declined), ['decision' => 'decline', 'answer' => 'Hors de notre objet'], 200);
        $mission = $this->post($client, $url($unavailable), ['decision' => 'accept', 'projectId' => $this->project, 'existingWork' => 'Aucun'], 200)['missionId'] ?? '';
        $this->post($client, $url($unavailable), ['decision' => 'unavailable', 'answer' => 'Voir la fiche publique fictive'], 200);
        $this->post($client, $url($withdrawn), ['decision' => 'withdraw'], 403);
        $this->as($client, 'lea');
        $this->post($client, "/api/v1/missions/{$mission}/expert-applications", ['noConflict' => true], 422);
        $this->as($client, 'olga');
        self::assertSame(['unavailable', 'Voir la fiche publique fictive'], array_values(array_intersect_key($this->get($client, "/api/v1/expertise-requests/{$unavailable}"), ['status' => 1, 'answer' => 1])));
        $this->post($client, $url($withdrawn), ['decision' => 'decline', 'answer' => 'Non'], 403);
        self::assertSame('withdrawn', $this->post($client, $url($withdrawn), ['decision' => 'withdraw'], 200)['status']);
        self::assertCount(3, $client->request('GET', "/api/v1/organisations/{$this->alpha}/expertise-requests", ['headers' => self::json()])->toArray());
    }

    public function testAnExpertWithdrawsOrIsReleasedAndSomeoneElseIsAssigned(): void
    {
        $client = $this->open();
        $skills = static::getContainer()->get(SkillFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($skills instanceof SkillFactory);
        $skills->create('continuite', 'Continuité');
        $skills->verified('noe@adess.test', 'continuite');
        $url = '/api/v1/expertise-requests/'.$this->submit($client, ['skill' => 'continuite']);
        $this->as($client, 'chloe');
        $mission = '/api/v1/missions/'.($this->post($client, $url.'/decision', ['decision' => 'accept', 'projectId' => $this->project, 'existingWork' => 'Aucun'], 200)['missionId'] ?? '');
        $this->as($client, 'lea');
        $this->post($client, $mission.'/withdrawal', [], 422);
        foreach (['lea', 'noe'] as $volunteer) {
            $this->as($client, $volunteer);
            $this->post($client, $mission.'/expert-applications', ['noConflict' => true], 201);
        }
        $this->as($client, 'chloe');
        $volunteers = $this->get($client, $url)['volunteers'];
        self::assertSame(['Lea' => false, 'Noe' => true], array_column($volunteers, 'skillVerified', 'name'));
        [$lea, $noe] = array_column($volunteers, 'accountId');
        $this->post($client, $mission.'/assignments', ['accountId' => $lea], 200);

        // Léa withdraws: the coordination is told, and nothing more is asked of her.
        $this->as($client, 'lea');
        $this->post($client, $mission.'/withdrawal', ['accountId' => $noe], 403);
        $this->get($client, $url);
        self::assertSame('withdrawn', $this->post($client, $mission.'/withdrawal', [], 200)['status']);
        $this->post($client, $mission.'/withdrawal', [], 422);
        $this->get($client, $url, 404);
        $this->as($client, 'chloe');
        self::assertStringContainsString('mission_withdrawal', (string) $client->request('GET', '/api/v1/me/notifications', ['headers' => self::json()])->getContent());
        self::assertSame(['Noe'], array_column($this->get($client, $url)['volunteers'], 'name'));
        $this->post($client, $mission.'/assignments', ['accountId' => $lea], 422);

        // Noé is released; he volunteers again with a conflict, and his last declaration counts.
        $this->post($client, $mission.'/assignments', ['accountId' => $noe], 200);
        $this->post($client, $mission.'/withdrawal', ['accountId' => $noe], 200);
        $this->as($client, 'noe');
        self::assertStringContainsString('mission_released', (string) $client->request('GET', '/api/v1/me/notifications', ['headers' => self::json()])->getContent());
        $this->post($client, $mission.'/expert-applications', ['conflict' => 'Mission récente (fictif)'], 201);
        $this->as($client, 'chloe');
        $this->post($client, $mission.'/assignments', ['accountId' => $noe], 422);
        $this->as($client, 'lea');
        $this->post($client, $mission.'/expert-applications', ['noConflict' => true], 201);
        $this->as($client, 'chloe');
        $this->post($client, $mission.'/assignments', ['accountId' => $lea], 200);
        $this->post($client, '/api/v1/missions/'.self::UNKNOWN.'/withdrawal', [], 404);
    }

    public function testNobodyElseReachesARequest(): void
    {
        $client = $this->open();
        $requests = "/api/v1/organisations/{$this->alpha}/expertise-requests";
        $client->request('GET', $requests, ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);
        $id = $this->submit($client);
        foreach ([['subject' => ''], ['deliverable' => 'audit'], ['wishedOn' => self::day(-1)], ['referenceId' => self::UNKNOWN]] as $wrong) {
            $this->post($client, $requests, $wrong + self::request(), 422);
        }
        $this->post($client, $requests, ['skill' => 'inconnue'] + self::request(), 404);
        foreach (['lea' => 404, 'chloe' => 404, 'bruno' => 404] as $other => $status) {
            $this->as($client, $other);
            $this->post($client, $requests, self::request(), $status);
            $this->get($client, $requests, $status);
        }
        foreach (['lea', 'bruno'] as $other) {
            $this->as($client, $other);
            $this->get($client, "/api/v1/expertise-requests/{$id}", 404);
            $this->post($client, "/api/v1/expertise-requests/{$id}/decision", ['decision' => 'withdraw'], 404);
        }
        $this->as($client, 'lea');
        $this->get($client, "/api/v1/structures/{$this->france}/expertise-requests", 403);

        // A coordinator who also represents the organisation does not decide on its request.
        self::habilitations()->grant('olga@adess.test', $this->france, 'coordinator');
        $this->as($client, 'olga');
        $this->post($client, "/api/v1/expertise-requests/{$id}/decision", ['decision' => 'decline', 'answer' => 'Fictif'], 403);
    }

    private function open(): Client
    {
        $client = static::createClient();
        $this->france = self::network()['france'];
        foreach (['chloe' => 'coordinator', 'lea' => 'member', 'noe' => 'member', 'olga' => null, 'bruno' => null] as $name => $role) {
            self::accounts()->create($name.'@adess.test', ucfirst($name));
            if (null !== $role) {
                self::habilitations()->grant($name.'@adess.test', $this->france, $role);
            }
        }
        $factory = static::getContainer()->get(OrganisationFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof OrganisationFactory);
        $this->alpha = $factory->admitted($this->france, 'olga@adess.test');
        $factory->admitted($this->france, 'bruno@adess.test', 'Bêta fictive');
        $this->as($client, 'chloe');
        $this->project = $this->post($client, "/api/v1/structures/{$this->france}/projects", ['name' => 'Expertise fictive', 'description' => 'Projet fictif'], 201)['id'];
        $client->getCookieJar()->clear();

        return $client;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function submit(Client $client, array $body = []): string
    {
        $this->as($client, 'olga');

        return $this->post($client, "/api/v1/organisations/{$this->alpha}/expertise-requests", $body + self::request(), 201)['id'];
    }

    /**
     * @return array<string, string>
     */
    private static function request(): array
    {
        return ['subject' => 'Guide de continuité', 'scope' => 'Activité fictive', 'deliverable' => 'guide', 'wishedOn' => self::day(30)];
    }

    /**
     * @param array<string, mixed> $body
     *
     * @return Body
     */
    private function post(Client $client, string $url, array $body, int $status): array
    {
        $response = $client->request('POST', $url, ['headers' => self::json(), 'json' => [] === $body ? new \stdClass() : $body]);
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

    private static function day(int $offset): string
    {
        return new \DateTimeImmutable('today')->modify(\sprintf('%+d days', $offset))->format('Y-m-d');
    }
}
