<?php

declare(strict_types=1);

namespace App\Tests\Api\Mandate;

use ApiPlatform\Test\ApiTestCase;
use ApiPlatform\Test\Client;
use App\Domain\Port\Repository\AccountRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;

/**
 * Mandates, functions and delegations (issue #119, LOT 01 step 3): recorded from a proof, distinct
 * from the membership, the habilitation and the account.
 */
final class MandateApiTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    protected static ?bool $alwaysBootKernel = true;

    public function testAMandateIsRecordedFromItsProofThenEndedByADecision(): void
    {
        $client = static::createClient();
        $france = $this->team()['france'];
        $this->as($client, 'marc@adess.test');

        $mandate = $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test'))->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertSame(['president', true, 'acts_in_force', 'in_force', true], [$mandate['function'], $mandate['statutory'], $mandate['basis'], $mandate['status'], $mandate['signingPower']]);
        self::assertSame('PV de l\'assemblée du 12/12/2026 (fictif)', $mandate['designationReference']);
        self::assertIsString($mandate['id']);

        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('chloe@adess.test'));
        self::assertResponseStatusCodeSame(409, 'One president at a time.');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('chloe@adess.test', ['function' => 'board_member']));
        self::assertResponseStatusCodeSame(201);
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('chloe@adess.test', ['function' => 'board_member']));
        self::assertResponseStatusCodeSame(409, 'Not twice the same function for the same person.');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('lea@adess.test', ['function' => 'board_member']));
        self::assertResponseStatusCodeSame(201, 'Several people sit on the board.');

        self::assertCount(3, $client->request('GET', "/api/v1/structures/{$france}/mandates", ['headers' => self::json()])->toArray());
        $history = $client->request('GET', "/api/v1/structures/{$france}/decisions", ['headers' => self::json()])->toArray();
        self::assertSame('mandate_recorded', \is_array($history[0] ?? null) ? $history[0]['kind'] : null);

        $ended = $client->request('POST', "/api/v1/mandates/{$mandate['id']}/end", ['headers' => self::json(), 'json' => ['reference' => 'Démission reçue le 14/12/2026 (fictif)']])->toArray();
        self::assertResponseStatusCodeSame(200);
        self::assertSame(['ended', 'Démission reçue le 14/12/2026 (fictif)'], [$ended['status'], $ended['endReference']]);
        $client->request('POST', "/api/v1/mandates/{$mandate['id']}/end", ['headers' => self::json(), 'json' => ['reference' => 'Encore']]);
        self::assertResponseStatusCodeSame(422, 'Already ended.');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('chloe@adess.test'));
        self::assertResponseStatusCodeSame(201, 'The function is free again.');
    }

    public function testTheAdministrationRecordsADecisionAndNeverItsOwn(): void
    {
        $client = static::createClient();
        $network = $this->team();
        $france = $network['france'];

        $client->request('GET', "/api/v1/structures/{$france}/mandates", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(401);

        $this->as($client, 'lea@adess.test');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test'));
        self::assertResponseStatusCodeSame(403, 'A member records nothing.');
        $client->request('GET', "/api/v1/structures/{$france}/mandates", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);

        $this->as($client, 'marc@adess.test');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('marc@adess.test'));
        self::assertResponseStatusCodeSame(403, 'Nobody records their own mandate.');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test', ['designationReference' => '']));
        self::assertResponseStatusCodeSame(422, 'No mandate without the reference of its proof.');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test', ['function' => 'king']));
        self::assertResponseStatusCodeSame(422, 'Only the functions of the reference list.');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test', ['function' => 'guarantee_council_member']));
        self::assertResponseStatusCodeSame(422, 'The guarantee council belongs to the international structure.');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test', ['endsOn' => '2020-01-01']));
        self::assertResponseStatusCodeSame(422, 'The term ends after it starts.');
        $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('nobody@adess.test'));
        self::assertResponseStatusCodeSame(404);
        $client->request('POST', '/api/v1/structures/0198a3a0-0000-7000-8000-000000000000/mandates', self::mandate('paule@adess.test'));
        self::assertResponseStatusCodeSame(404);
        $client->request('POST', '/api/v1/mandates/not-an-id/end', ['headers' => self::json(), 'json' => ['reference' => 'X']]);
        self::assertResponseStatusCodeSame(404);
        $client->request('POST', "/api/v1/structures/{$network['belgium']}/mandates", self::mandate('paule@adess.test'));
        self::assertResponseStatusCodeSame(403, 'An administrator of another structure records nothing here.');

        self::signedInAs($client, 'admin@adess.test', platformAdmin: true);
        $recorded = $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test'))->toArray();
        self::assertResponseStatusCodeSame(201, 'Recording the decision is an administrative act.');
        self::assertIsString($recorded['id']);
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'It opens no content.');

        $this->as($client, 'paule@adess.test');
        self::assertCount(1, $client->request('GET', "/api/v1/structures/{$france}/mandates", ['headers' => self::json()])->toArray(), 'The holder of a function reads the register of their structure.');
        $client->request('POST', "/api/v1/mandates/{$recorded['id']}/end", ['headers' => self::json(), 'json' => ['reference' => 'X']]);
        self::assertResponseStatusCodeSame(403, 'A mandate gives no administrative right.');
        $client->request('GET', "/api/v1/structures/{$france}/studies", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403, 'Nor any right on the content: only a habilitation does.');
    }

    public function testThePresidentDelegatesAPowerAndADelegateDoesNotDelegateInTurn(): void
    {
        $client = static::createClient();
        $france = $this->team()['france'];
        $this->as($client, 'marc@adess.test');
        $mandate = $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test'))->toArray();

        $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('chloe@adess.test'));
        self::assertResponseStatusCodeSame(403, 'Administering the structure gives no power to delegate.');

        $this->as($client, 'paule@adess.test');
        $delegation = $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('chloe@adess.test'))->toArray();
        self::assertResponseStatusCodeSame(201);
        self::assertSame(['approve_exceptional_access', 'in_force', $mandate['id']], [$delegation['power'], $delegation['status'], $delegation['mandateId']]);
        self::assertIsString($delegation['id']);
        $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('chloe@adess.test'));
        self::assertResponseStatusCodeSame(409, 'Not twice the same power to the same person.');
        $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('paule@adess.test'));
        self::assertResponseStatusCodeSame(403, 'Nobody delegates to themselves.');
        $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('lea@adess.test', ['power' => 'everything']));
        self::assertResponseStatusCodeSame(422);
        $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('lea@adess.test', ['endsOn' => self::day('+800 days')]));
        self::assertResponseStatusCodeSame(422, 'Not beyond the mandate.');
        $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('nobody@adess.test'));
        self::assertResponseStatusCodeSame(404);

        $this->as($client, 'chloe@adess.test');
        $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('lea@adess.test'));
        self::assertResponseStatusCodeSame(403, 'A delegate does not delegate in turn.');
        self::assertCount(1, $client->request('GET', "/api/v1/structures/{$france}/delegations", ['headers' => self::json()])->toArray(), 'A delegate reads the register of the structure.');

        $this->as($client, 'lea@adess.test');
        $client->request('POST', "/api/v1/delegations/{$delegation['id']}/revocation", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(403);

        $this->as($client, 'chloe@adess.test');
        $revoked = $client->request('POST', "/api/v1/delegations/{$delegation['id']}/revocation", ['headers' => self::json()])->toArray();
        self::assertResponseStatusCodeSame(200, 'The delegate gives it up.');
        self::assertSame('revoked', $revoked['status']);
        $client->request('POST', "/api/v1/delegations/{$delegation['id']}/revocation", ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(422);
        $client->request('POST', '/api/v1/delegations/0198a3a0-0000-7000-8000-000000000000/revocation', ['headers' => self::json()]);
        self::assertResponseStatusCodeSame(404);
    }

    public function testADelegationLapsesWithTheMandateAndASuspendedAccountKeepsItsMandate(): void
    {
        $client = static::createClient();
        $france = $this->team()['france'];
        $this->as($client, 'marc@adess.test');
        $mandate = $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('paule@adess.test'))->toArray();
        self::assertIsString($mandate['id']);
        self::assertIsString($mandate['accountId']);
        $prepared = $client->request('POST', "/api/v1/structures/{$france}/mandates", self::mandate('lea@adess.test', ['function' => 'treasurer', 'basis' => 'target_2027']))->toArray();
        self::assertSame('prepared', $prepared['status'], 'A mandate on the 2027 target texts is prepared, without effect.');

        $this->as($client, 'paule@adess.test');
        $client->request('POST', "/api/v1/structures/{$france}/delegations", self::delegation('chloe@adess.test'));
        self::assertResponseStatusCodeSame(201);

        $accounts = static::getContainer()->get(AccountRepositoryInterface::class);
        $paule = $accounts->get(AccountId::make($mandate['accountId']));
        $paule->setStatus(AccountStatus::Suspended);
        $accounts->save($paule);

        $this->as($client, 'marc@adess.test');
        $mandates = $client->request('GET', "/api/v1/structures/{$france}/mandates", ['headers' => self::json()])->toArray();
        $kept = array_values(array_filter($mandates, static fn (mixed $each): bool => \is_array($each) && 'president' === $each['function']));
        self::assertSame(['in_force', false], [$kept[0]['status'] ?? null, $kept[0]['accountActive'] ?? null], 'Suspending the account does not end the mandate.');

        $client->request('POST', "/api/v1/mandates/{$mandate['id']}/end", ['headers' => self::json(), 'json' => ['reference' => 'Décision du CA du 14/12/2026 (fictif)']]);
        self::assertResponseStatusCodeSame(200);
        $delegations = $client->request('GET', "/api/v1/structures/{$france}/delegations", ['headers' => self::json()])->toArray();
        self::assertSame('lapsed', \is_array($delegations[0] ?? null) ? $delegations[0]['status'] : null, 'The delegation lapses with the mandate.');
    }

    /**
     * ADESS France: Marc administers it, Chloé coordinates it, Léa is a member; Paule has an account only.
     *
     * @return array{international: string, france: string, belgium: string}
     */
    private function team(): array
    {
        $network = self::network();
        foreach (['marc@adess.test' => 'admin', 'chloe@adess.test' => 'coordinator', 'lea@adess.test' => 'member'] as $email => $role) {
            self::accounts()->create($email);
            self::habilitations()->grant($email, $network['france'], $role);
        }
        self::accounts()->create('paule@adess.test', 'Paule Présidente');
        self::accounts()->withSecondFactor('paule@adess.test');

        return $network;
    }

    private function as(Client $client, string $email): void
    {
        $client->loginUser(self::accounts()->securityUser($email));
    }

    /**
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    private static function mandate(string $account, array $changes = []): array
    {
        return ['headers' => self::json(), 'json' => $changes + ['account' => $account, 'function' => 'president', 'basis' => 'acts_in_force', 'designationReference' => 'PV de l\'assemblée du 12/12/2026 (fictif)', 'startsOn' => self::day('-30 days'), 'endsOn' => self::day('+365 days'), 'signingPower' => true]];
    }

    /**
     * @param array<string, mixed> $changes
     *
     * @return array<string, mixed>
     */
    private static function delegation(string $delegate, array $changes = []): array
    {
        return ['headers' => self::json(), 'json' => $changes + ['delegate' => $delegate, 'power' => 'approve_exceptional_access', 'object' => 'Approbation des accès exceptionnels pendant les congés', 'reference' => 'Délégation écrite du 13/12/2026 (fictive)', 'startsOn' => self::day('today'), 'endsOn' => self::day('+30 days')]];
    }

    private static function day(string $modifier): string
    {
        return new \DateTimeImmutable($modifier)->format('Y-m-d');
    }
}
