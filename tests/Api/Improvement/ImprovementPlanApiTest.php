<?php

declare(strict_types=1);

namespace App\Tests\Api\Improvement;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\OrganisationFactory;

/**
 * The improvement plan of an organisation (issue #132, LOT 04 § 1). Fictitious data only.
 *
 * @phpstan-type Evolution array{changeId: string, kind: string, pending: bool, reference: string, summary: ?string, outcome: ?string, reviewOn: ?string}
 * @phpstan-type Suggestion array{id: string, evolutions: list<Evolution>, status: string, origin: string, reference: ?string, publishedOn: ?string, reviewOn: ?string, history: list<array{kind: string, note: ?string}>}
 * @phpstan-type Action array{id: string, toReexamine: bool, suggestionId: string, status: string, completion: string, late: bool, dueOn: ?string, initialDueOn: ?string, responsibleName: string, responsibleHasAccess: bool, proofs: list<array{reference: string, current: bool}>, history: list<array{kind: string, note: ?string}>}
 * @phpstan-type Body array{id: string, evolutions: list<Evolution>, status: string, completion: string, origin: string, reference: ?string, publishedOn: ?string, reviewOn: ?string, dueOn: ?string, initialDueOn: ?string, manages: bool, suggestions: list<Suggestion>, actions: list<Action>, references: list<array{id: string, reference: string}>, people: list<array{accessId: string, name: string}>, proofs: list<array{reference: string, current: bool}>, history: list<array{kind: string, note: ?string}>}
 */
final class ImprovementPlanApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    private const array SUGGESTION = ['title' => 'Plan de continuité', 'content' => 'Suggestion fictive.', 'nature' => 'voluntary_orientation', 'finding' => 'missing'];
    private const string UNKNOWN = '0198a3a0-0000-7000-8000-000000000000';

    public function testAnActionIsAcceptedCarriedOutVerifiedClosedAndReopenedWithItsProofs(): void
    {
        $client = static::createClient();
        [$alpha, $omar] = $this->alpha();
        $plan = "/api/v1/organisations/{$alpha}/plan";

        $this->as($client, 'olga@adess.test');
        $suggestion = $this->post($client, "/api/v1/organisations/{$alpha}/suggestions", self::SUGGESTION, 201);
        self::assertSame(['received', 'organisation', null], [$suggestion['status'], $suggestion['origin'], $suggestion['reference']]);
        self::assertSame([], $this->get($client, $plan)['actions'], 'A suggestion received opens nothing.');
        $decision = "/api/v1/plan-suggestions/{$suggestion['id']}/decision";
        $accept = ['decision' => 'accept', 'responsible' => $omar, 'dueOn' => self::day(20), 'expectedProof' => 'Plan daté'];
        $this->post($client, $decision, ['responsible' => self::UNKNOWN] + $accept, 422);
        $this->post($client, $decision, ['expectedProof' => ''] + $accept, 422);
        $this->post($client, $decision, ['dueOn' => self::day(-1)] + $accept, 422);
        self::assertSame([[], 'received'], [$this->get($client, $plan)['actions'], $this->get($client, $plan)['suggestions'][0]['status']], 'A refused request changes nothing.');
        self::assertSame('accepted', $this->post($client, $decision, $accept, 200)['status']);
        $this->post($client, $decision, $accept, 422);
        $action = $this->get($client, $plan)['actions'][0];
        self::assertSame([$suggestion['id'], 'to_do', 'none', 'Omar'], [$action['suggestionId'], $action['status'], $action['completion'], $action['responsibleName']]);
        $progress = "/api/v1/plan-actions/{$action['id']}/progress";
        $proofs = "/api/v1/plan-actions/{$action['id']}/proofs";

        // The person in charge sees this action, and no suggestion.
        $this->as($client, 'omar@adess.test');
        $own = $this->get($client, $plan);
        self::assertSame([false, 0, 1, 0], [$own['manages'], \count($own['suggestions']), \count($own['actions']), \count($own['people'])]);
        $this->post($client, $progress, ['step' => 'start'], 200);
        self::assertSame('declared', $this->post($client, $progress, ['step' => 'declare'], 200)['completion']);
        $this->post($client, $progress, ['step' => 'verify'], 403);

        $this->as($client, 'olga@adess.test');
        $this->post($client, $progress, ['step' => 'verify'], 422);
        $this->as($client, 'omar@adess.test');
        $this->post($client, $proofs, ['reference' => ''], 422);
        $this->post($client, $proofs, ['reference' => 'Plan fictif v1'], 201);
        $this->as($client, 'olga@adess.test');
        $this->post($client, $progress, ['step' => 'verify'], 200);
        self::assertSame(['closed', 'verified'], array_values(array_intersect_key($this->post($client, $progress, ['step' => 'close'], 200), ['status' => 1, 'completion' => 1])));
        $this->post($client, $proofs, ['reference' => 'Trop tard'], 422);
        $this->post($client, $progress, ['step' => 'reopen'], 422);
        $reopened = $this->post($client, $progress, ['step' => 'reopen', 'reason' => 'Référence fictive modifiée'], 200);
        self::assertSame(['reopened', 'none', [['Plan fictif v1', false]]], [$reopened['status'], $reopened['completion'], array_map(static fn (array $proof): array => [$proof['reference'], $proof['current']], $reopened['proofs'])]);
        self::assertSame(['action_started', 'action_declared', 'action_proof_added', 'action_verified', 'action_closed', 'action_reopened'], array_column($reopened['history'], 'kind'));

        $this->post($client, $progress, ['step' => 'reschedule', 'dueOn' => self::day(40)], 422);
        $rescheduled = $this->post($client, $progress, ['step' => 'reschedule', 'dueOn' => self::day(40), 'reason' => 'Fictif'], 200);
        self::assertSame([self::day(40), self::day(20)], [$rescheduled['dueOn'], $rescheduled['initialDueOn']]);
    }

    public function testRefusingOrPostponingOpensNoAction(): void
    {
        $client = static::createClient();
        [$alpha] = $this->alpha();
        $this->as($client, 'olga@adess.test');
        $ids = [];
        foreach ([1, 2, 3] as $number) {
            $ids[] = $this->post($client, "/api/v1/organisations/{$alpha}/suggestions", ['title' => 'Suggestion '.$number] + self::SUGGESTION, 201)['id'];
        }
        $url = static fn (string $id): string => "/api/v1/plan-suggestions/{$id}/decision";
        self::assertSame('consulted', $this->post($client, $url($ids[0]), ['decision' => 'consult'], 200)['status']);
        $this->post($client, $url($ids[0]), ['decision' => 'postpone', 'reason' => 'Budget'], 422);
        self::assertSame(self::day(30), $this->post($client, $url($ids[0]), ['decision' => 'postpone', 'reason' => 'Budget', 'reviewOn' => self::day(30)], 200)['reviewOn']);
        $this->post($client, $url($ids[1]), ['decision' => 'refuse'], 422);
        $this->post($client, $url($ids[1]), ['decision' => 'refuse', 'reason' => 'Hors périmètre'], 200);
        $this->post($client, $url($ids[2]), ['decision' => 'withdraw', 'reason' => 'Doublon'], 200);
        $plan = $this->get($client, "/api/v1/organisations/{$alpha}/plan");
        self::assertSame([['postponed', 'refused', 'withdrawn'], []], [array_column($plan['suggestions'], 'status'), $plan['actions']]);
    }

    public function testTheAssociationLeavesASuggestionAndReadsNothingBack(): void
    {
        $client = static::createClient();
        [$alpha, , $france] = $this->alpha();
        $suggestions = "/api/v1/organisations/{$alpha}/suggestions";
        $client->request('POST', $suggestions, ['headers' => self::json(), 'json' => self::SUGGESTION]);
        self::assertResponseStatusCodeSame(401);

        $this->as($client, 'marc@adess.test');
        $sent = $this->post($client, $suggestions, self::SUGGESTION, 201);
        self::assertSame('association', $sent['origin']);
        $this->as($client, 'olga@adess.test');
        $this->post($client, "/api/v1/plan-suggestions/{$sent['id']}/decision", ['decision' => 'refuse', 'reason' => 'Motif privé fictif'], 200);

        self::accounts()->create('bruno@adess.test', 'Bruno');
        $beta = self::organisations()->admitted($france, 'bruno@adess.test', 'Bêta fictive');
        foreach (['marc', 'chloe', 'bruno'] as $outsider) {
            $this->as($client, $outsider.'@adess.test');
            $this->get($client, "/api/v1/organisations/{$alpha}/plan", 404);
            $this->post($client, "/api/v1/plan-suggestions/{$sent['id']}/decision", ['decision' => 'consult'], 404);
        }
        $this->post($client, $suggestions, self::SUGGESTION, 404);
        self::assertSame([], $this->get($client, "/api/v1/organisations/{$beta}/plan")['suggestions']);
        $this->as($client, 'chloe@adess.test');
        $this->post($client, $suggestions, self::SUGGESTION, 404);
        $this->as($client, 'marc@adess.test');
        self::assertStringNotContainsString('Motif privé fictif', (string) $client->request('GET', "/api/v1/organisations/{$alpha}", ['headers' => self::json()])->getContent());
        $this->as($client, 'omar@adess.test');
        $this->post($client, $suggestions, self::SUGGESTION, 403);
    }

    public function testASuggestionCopiesAReferenceInUseInTheAssociation(): void
    {
        $client = static::createClient();
        [$alpha, , $france] = $this->alpha();
        $change = $this->activeReference($client, $france);
        $this->as($client, 'olga@adess.test');
        self::assertSame([['id' => $change, 'reference' => 'SIM-REF-01 v1']], array_map(static fn (array $reference): array => ['id' => $reference['id'], 'reference' => $reference['reference']], $this->get($client, "/api/v1/organisations/{$alpha}/plan")['references']));
        $suggestions = "/api/v1/organisations/{$alpha}/suggestions";
        $this->post($client, $suggestions, ['referenceId' => self::UNKNOWN] + self::SUGGESTION, 422);
        $this->post($client, $suggestions, ['nature' => 'confirmed_obligation'] + self::SUGGESTION, 422);
        $this->post($client, $suggestions, ['finding' => 'not_applicable'] + self::SUGGESTION, 422);
        $suggestion = $this->post($client, $suggestions, ['referenceId' => $change, 'nature' => 'confirmed_obligation', 'justification' => 'Périmètre fictif examiné'] + self::SUGGESTION, 201);
        self::assertSame(['SIM-REF-01 v1', '2026-01-10'], [$suggestion['reference'], $suggestion['publishedOn']]);
    }

    public function testAnImprovementOfAnExerciseReviewEntersTheSamePlan(): void
    {
        $client = static::createClient();
        [$alpha, , $france] = $this->alpha();
        $this->as($client, 'chloe@adess.test');
        $exercise = $this->post($client, "/api/v1/structures/{$france}/exercises", ['title' => 'Exercice fictif', 'scenario' => 'Scénario fictif', 'scheduledOn' => self::day(1)], 201)['id'];
        foreach (['start', 'finish'] as $transition) {
            $this->post($client, "/api/v1/exercises/{$exercise}/conduct", ['transition' => $transition], 200);
        }
        $lessons = $client->request('POST', "/api/v1/exercises/{$exercise}/lessons", ['headers' => self::json(), 'json' => ['kind' => 'improvement', 'content' => 'Mettre à jour les contacts']])->toArray()['lessons'];
        \assert(\is_array($lessons) && \is_array($lessons[0]) && \is_string($lessons[0]['id']));
        $body = ['lessonId' => $lessons[0]['id']] + self::SUGGESTION;

        $this->as($client, 'olga@adess.test');
        $this->post($client, "/api/v1/organisations/{$alpha}/suggestions", $body, 403);
        self::habilitations()->grant('olga@adess.test', $france, 'member');
        $this->as($client, 'olga@adess.test');
        self::assertSame('exercise_review', $this->post($client, "/api/v1/organisations/{$alpha}/suggestions", $body, 201)['origin']);
        $this->post($client, "/api/v1/organisations/{$alpha}/suggestions", ['lessonId' => self::UNKNOWN] + $body, 422);
    }

    public function testAReferenceThatEvolvesIsExaminedByTheOrganisationAlone(): void
    {
        $client = static::createClient();
        [$alpha, $omar, $france] = $this->alpha();
        $first = $this->activeReference($client, $france);
        $plan = "/api/v1/organisations/{$alpha}/plan";
        $this->as($client, 'olga@adess.test');
        $suggestion = $this->post($client, "/api/v1/organisations/{$alpha}/suggestions", ['referenceId' => $first] + self::SUGGESTION, 201)['id'];
        $this->post($client, "/api/v1/plan-suggestions/{$suggestion}/decision", ['decision' => 'accept', 'responsible' => $omar, 'expectedProof' => 'Plan daté'], 200);
        $action = $this->get($client, $plan)['actions'][0]['id'];
        self::assertFalse($this->get($client, $plan)['actions'][0]['toReexamine']);
        $this->as($client, 'omar@adess.test');
        $this->post($client, "/api/v1/plan-actions/{$action}/proofs", ['reference' => 'Plan fictif v1'], 201);
        $this->post($client, "/api/v1/plan-actions/{$action}/progress", ['step' => 'declare'], 200);
        $this->as($client, 'olga@adess.test');
        $this->post($client, "/api/v1/plan-actions/{$action}/progress", ['step' => 'verify'], 200);

        $second = $this->reportSecondVersion($client, $france);
        $this->as($client, 'olga@adess.test');
        $body = $this->get($client, $plan);
        self::assertSame([['signal', true, 'SIM-REF-01 v2', null]], array_map(static fn (array $evolution): array => [$evolution['kind'], $evolution['pending'], $evolution['reference'], $evolution['summary']], $body['suggestions'][0]['evolutions']), 'A content not validated is not shown.');
        self::assertSame([true, 'verified'], [$body['actions'][0]['toReexamine'], $body['actions'][0]['status']], 'Nothing is reopened by itself.');
        $url = "/api/v1/plan-suggestions/{$suggestion}/reexamination";
        $signal = ['changeId' => $second, 'evolution' => 'signal', 'reason' => 'Motif privé fictif'];
        foreach (['reopen', 'replace', 'postpone', 'unknown'] as $outcome) {
            $this->post($client, $url, ['outcome' => $outcome] + $signal, 422);
        }
        $this->post($client, $url, ['outcome' => 'keep', 'reason' => ''] + $signal, 422);
        $this->post($client, $url, ['outcome' => 'keep', 'changeId' => $first] + $signal, 422);
        self::assertFalse($this->post($client, $url, ['outcome' => 'keep'] + $signal, 200)['evolutions'][0]['pending']);

        $this->activate($client, $second);
        $this->as($client, 'olga@adess.test');
        $evolution = $this->get($client, $plan)['suggestions'][0]['evolutions'][0];
        self::assertSame(['replaced', true, 'Seconde version fictive'], [$evolution['kind'], $evolution['pending'], $evolution['summary']]);
        $confirmed = ['changeId' => $second, 'evolution' => 'replaced', 'outcome' => 'reopen', 'reason' => 'Motif privé fictif'];
        foreach (['omar', 'marc', 'chloe'] as $other) {
            $this->as($client, $other.'@adess.test');
            $this->post($client, $url, $confirmed, 404);
        }
        $this->as($client, 'olga@adess.test');
        self::assertSame('reopen', $this->post($client, $url, $confirmed, 200)['evolutions'][0]['outcome']);
        $reopened = $this->get($client, $plan)['actions'][0];
        self::assertSame(['reopened', 'none', false, [false]], [$reopened['status'], $reopened['completion'], $reopened['toReexamine'], array_column($reopened['proofs'], 'current')], 'The former proof is kept.');
        $this->post($client, $url, $confirmed, 422);

        $this->as($client, 'marc@adess.test');
        $watch = (string) $client->request('GET', "/api/v1/structures/{$france}/watched-sources", ['headers' => self::json()])->getContent();
        self::assertStringNotContainsString('Alpha', $watch);
        self::assertStringNotContainsString('Motif privé fictif', $watch);
    }

    public function testASuggestionIsReplacedByANewOneOnTheReferenceInUse(): void
    {
        $client = static::createClient();
        [$alpha, , $france] = $this->alpha();
        $first = $this->activeReference($client, $france);
        $this->as($client, 'olga@adess.test');
        $suggestions = "/api/v1/organisations/{$alpha}/suggestions";
        $replaced = $this->post($client, $suggestions, ['referenceId' => $first] + self::SUGGESTION, 201)['id'];
        $refused = $this->post($client, $suggestions, ['referenceId' => $first] + self::SUGGESTION, 201)['id'];
        $this->post($client, "/api/v1/plan-suggestions/{$refused}/decision", ['decision' => 'refuse', 'reason' => 'Hors périmètre'], 200);
        $second = $this->reportSecondVersion($client, $france);
        $this->activate($client, $second);

        $this->as($client, 'olga@adess.test');
        $body = ['changeId' => $second, 'evolution' => 'replaced', 'outcome' => 'replace', 'reason' => 'Nouvelle version'];
        $this->post($client, "/api/v1/plan-suggestions/{$refused}/reexamination", $body, 422);
        $this->post($client, "/api/v1/plan-suggestions/{$replaced}/reexamination", ['outcome' => 'reopen'] + $body, 422);
        $this->post($client, "/api/v1/plan-suggestions/{$replaced}/reexamination", $body, 200);
        $plan = $this->get($client, "/api/v1/organisations/{$alpha}/plan");
        self::assertSame([['withdrawn', 'refused', 'received'], ['SIM-REF-01 v1', 'SIM-REF-01 v1', 'SIM-REF-01 v2'], []], [array_column($plan['suggestions'], 'status'), array_column($plan['suggestions'], 'reference'), $plan['actions']]);

        $this->as($client, 'marc@adess.test');
        $this->post($client, "/api/v1/source-changes/{$second}/decision", ['decision' => 'withdraw', 'reason' => 'Validité non établie'], 200);
        $this->as($client, 'olga@adess.test');
        $latest = $plan['suggestions'][2]['id'];
        $gone = ['changeId' => $second, 'evolution' => 'no_longer_valid', 'reason' => 'Fictif'];
        $this->post($client, "/api/v1/plan-suggestions/{$latest}/reexamination", ['outcome' => 'replace'] + $gone, 422);
        $postponed = $this->post($client, "/api/v1/plan-suggestions/{$latest}/reexamination", ['outcome' => 'postpone', 'reviewOn' => self::day(10)] + $gone, 200)['evolutions'][0];
        self::assertSame([false, self::day(10)], [$postponed['pending'], $postponed['reviewOn']]);
    }

    public function testTheReportIsForTheRepresentativesAlone(): void
    {
        $client = static::createClient();
        [$alpha] = $this->alpha();
        $url = "/api/v1/organisations/{$alpha}/plan-report";
        $client->request('GET', $url, ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);
        $export = "/fr/organisations/{$alpha}/espace/rapport.csv";
        foreach (['omar' => 403, 'marc' => 404, 'chloe' => 404] as $other => $status) {
            $this->as($client, $other.'@adess.test');
            $this->get($client, $url, $status);
            $client->request('GET', $export);
            self::assertResponseStatusCodeSame($status, 'The export is as closed as the report.');
        }

        $this->as($client, 'olga@adess.test');
        $suggestion = $this->post($client, "/api/v1/organisations/{$alpha}/suggestions", ['title' => '=HYPERLINK("https://fictif.example")'] + self::SUGGESTION, 201)['id'];
        $report = $client->request('GET', $url, ['headers' => self::json()])->toArray();
        self::assertSame([new \DateTimeImmutable('today')->format('Y-m-01'), self::day(0), ['suggestion_received' => 1]], [$report['from'], $report['to'], $report['decided']]);
        self::assertIsArray($report['measures']);
        self::assertSame(0, $report['measures']['retained']);
        self::assertNull($report['measures']['doneRate'] ?? null, 'No denominator, no rate.');
        foreach (['from='.self::day(1), 'to='.self::day(1), 'from=hier'] as $period) {
            $this->get($client, $url.'?'.$period, 422);
        }

        $access = $this->get($client, "/api/v1/organisations/{$alpha}/plan")['people'][0]['accessId'];
        $this->post($client, "/api/v1/plan-suggestions/{$suggestion}/decision", ['decision' => 'accept', 'responsible' => $access, 'expectedProof' => 'Plan daté'], 200);
        $csv = $client->request('GET', $export)->getContent();
        self::assertResponseHeaderSame('content-type', 'text/csv; charset=UTF-8');
        self::assertStringContainsString('"\'=HYPERLINK(""https://fictif.example"")"', $csv, 'A title is never run as a formula.');
        self::assertStringContainsString('ne mesure ni la conformité', $csv);
    }

    public function testARepresentativePlansReviewsAndNotesTheirResult(): void
    {
        $client = static::createClient();
        [$alpha] = $this->alpha();
        $url = "/api/v1/organisations/{$alpha}/plan-reviews";
        $review = ['kind' => 'document', 'title' => 'Liste des contacts', 'nextReviewOn' => self::day(10)];
        $client->request('POST', $url, ['headers' => self::json(), 'json' => $review]);
        self::assertResponseStatusCodeSame(401);

        $this->as($client, 'olga@adess.test');
        foreach ([['kind' => 'person'], ['title' => ''], ['nextReviewOn' => self::day(-1)], ['nextReviewOn' => ''], ['lastReviewedOn' => self::day(1)]] as $wrong) {
            $this->post($client, $url, $wrong + $review, 422);
        }
        $id = $this->post($client, $url, $review, 201)['id'];
        $result = "/api/v1/plan-reviews/{$id}/result";
        $this->post($client, $result, ['outcome' => ''], 422);
        $recorded = $client->request('POST', $result, ['headers' => self::json(), 'json' => ['outcome' => 'Deux contacts fictifs changés', 'followUp' => 'Diffuser la liste', 'nextReviewOn' => self::day(100)]])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame([self::day(0), self::day(100), 'Diffuser la liste', false], [$recorded['lastReviewedOn'], $recorded['nextReviewOn'], $recorded['followUp'], $recorded['overdue']]);

        $this->as($client, 'omar@adess.test');
        $this->post($client, $url, $review, 403);
        $this->post($client, $result, ['outcome' => 'Fictif'], 404);
        $this->as($client, 'marc@adess.test');
        $this->post($client, $url, $review, 404);
        $this->post($client, $result, ['outcome' => 'Fictif'], 404);
        $this->post($client, '/api/v1/plan-reviews/'.self::UNKNOWN.'/result', ['outcome' => 'Fictif'], 404);
    }

    /**
     * Olga represents Alpha and Omar has an access to it; Marc administers the association and
     * Chloé coordinates it.
     *
     * @return array{string, string, string} the organisation, the access of Omar and the association
     */
    private function alpha(): array
    {
        $france = self::network()['france'];
        foreach (['marc' => 'admin', 'chloe' => 'coordinator', 'olga' => null, 'omar' => null] as $name => $role) {
            self::accounts()->create($name.'@adess.test', ucfirst($name), secondFactor: 'marc' === $name);
            if (null !== $role) {
                self::habilitations()->grant($name.'@adess.test', $france, $role);
            }
        }
        $alpha = self::organisations()->admitted($france, 'olga@adess.test');

        return [$alpha, self::organisations()->access($alpha, 'omar@adess.test'), $france];
    }

    /**
     * @return string the id of a change validated then put in use
     */
    private function activeReference(Client $client, string $france): string
    {
        self::accounts()->create('remi@adess.test', 'Rémi');
        self::habilitations()->grant('remi@adess.test', $france, 'coordinator');
        $this->as($client, 'chloe@adess.test');
        $source = $this->post($client, "/api/v1/structures/{$france}/watched-sources", ['name' => 'Source fictive', 'publisher' => 'Organisme fictif', 'address' => 'https://source.example/', 'territory' => 'France', 'frequency' => 'monthly'], 201)['id'];
        $this->as($client, 'marc@adess.test');
        $this->post($client, "/api/v1/watched-sources/{$source}/decision", ['decision' => 'authorise'], 200);
        $this->as($client, 'chloe@adess.test');
        $changes = $client->request('POST', "/api/v1/watched-sources/{$source}/changes", ['headers' => self::json(), 'json' => ['nature' => 'publication', 'reference' => 'SIM-REF-01 v1', 'summary' => 'Fictif', 'publishedOn' => '2026-01-10']])->toArray()['changes'];
        \assert(\is_array($changes) && \is_array($changes[0]) && \is_string($changes[0]['id']));
        $this->as($client, 'remi@adess.test');
        $this->post($client, "/api/v1/source-changes/{$changes[0]['id']}/decision", ['decision' => 'validate'], 200);
        $this->as($client, 'marc@adess.test');
        $this->post($client, "/api/v1/source-changes/{$changes[0]['id']}/decision", ['decision' => 'activate'], 200);

        return $changes[0]['id'];
    }

    /**
     * @return string the id of a second version, reported and not validated
     */
    private function reportSecondVersion(Client $client, string $france): string
    {
        $this->as($client, 'chloe@adess.test');
        $sources = $client->request('GET', "/api/v1/structures/{$france}/watched-sources", ['headers' => self::json()])->toArray();
        \assert(\is_array($sources[0]) && \is_string($sources[0]['id']));
        $changes = $client->request('POST', "/api/v1/watched-sources/{$sources[0]['id']}/changes", ['headers' => self::json(), 'json' => ['nature' => 'modification', 'reference' => 'SIM-REF-01 v2', 'summary' => 'Seconde version fictive']])->toArray()['changes'];
        \assert(\is_array($changes) && \is_array($changes[0]) && \is_string($changes[0]['id']));

        return $changes[0]['id'];
    }

    private function activate(Client $client, string $change): void
    {
        $this->as($client, 'remi@adess.test');
        $this->post($client, "/api/v1/source-changes/{$change}/decision", ['decision' => 'validate'], 200);
        $this->as($client, 'marc@adess.test');
        $this->post($client, "/api/v1/source-changes/{$change}/decision", ['decision' => 'activate'], 200);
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

    private function as(Client $client, string $email): void
    {
        $client->loginUser(self::accounts()->securityUser($email));
    }

    private static function organisations(): OrganisationFactory
    {
        $factory = static::getContainer()->get(OrganisationFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof OrganisationFactory);

        return $factory;
    }

    private static function day(int $offset): string
    {
        return new \DateTimeImmutable('today')->modify(\sprintf('%+d days', $offset))->format('Y-m-d');
    }
}
