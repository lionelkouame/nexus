<?php

declare(strict_types=1);

namespace App\Tests\Functional\Fixtures;

use ApiPlatform\Test\ApiTestCase;
use App\Domain\ValueObject\Account\AccountStatus;
use App\Domain\ValueObject\Ai\SuggestionStatus;
use App\Domain\ValueObject\Contribution\ContributionStatus;
use App\Domain\ValueObject\Document\DocumentVersionStatus;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessStatus;
use App\Domain\ValueObject\Exercise\ExerciseStatus;
use App\Domain\ValueObject\Expertise\DeliverableStatus;
use App\Domain\ValueObject\Expertise\ExpertiseStatus;
use App\Domain\ValueObject\Improvement\EvolutionKind;
use App\Domain\ValueObject\Improvement\PlanActionStatus;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Improvement\PlanSuggestionStatus;
use App\Domain\ValueObject\Improvement\ReexaminationOutcome;
use App\Domain\ValueObject\Knowledge\ArticleStatus;
use App\Domain\ValueObject\Knowledge\DiffusionLevel;
use App\Domain\ValueObject\Mandate\MandateFunction;
use App\Domain\ValueObject\Mandate\Power;
use App\Domain\ValueObject\Membership\ApplicationStatus;
use App\Domain\ValueObject\Membership\MembershipCategory;
use App\Domain\ValueObject\Membership\MembershipStatus;
use App\Domain\ValueObject\Mission\ParticipationStatus;
use App\Domain\ValueObject\Organisation\OrganisationAccessStatus;
use App\Domain\ValueObject\Organisation\OrganisationEventKind;
use App\Domain\ValueObject\Organisation\OrganisationStatus;
use App\Domain\ValueObject\Publication\PublicationStatus;
use App\Domain\ValueObject\Study\StudyStatus;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\SourceStatus;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use App\Tests\Api\AuthenticationTrait;
use App\Tests\Api\DatabaseResetTrait;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * All the demo data (make fixtures) loads through the use cases, and shows each component in each of
 * its statuses. Loaded once, without the debug mode: there is a lot of it.
 */
final class VolumeFixturesTest extends ApiTestCase
{
    use AuthenticationTrait;
    use DatabaseResetTrait;

    /** @var array<string, class-string<\BackedEnum>> every value of the enumeration is found in the column */
    private const array COVERED = [
        'accounts.status' => AccountStatus::class,
        'membership_applications.status' => ApplicationStatus::class,
        'memberships.status' => MembershipStatus::class,
        'memberships.category' => MembershipCategory::class,
        'mission_participations.status' => ParticipationStatus::class,
        'contributions.status' => ContributionStatus::class,
        'knowledge_articles.status' => ArticleStatus::class,
        'knowledge_articles.level' => DiffusionLevel::class,
        'ai_suggestions.status' => SuggestionStatus::class,
        'exercises.status' => ExerciseStatus::class,
        'studies.status' => StudyStatus::class,
        'publications.status' => PublicationStatus::class,
        'document_versions.status' => DocumentVersionStatus::class,
        'mandates.held_function' => MandateFunction::class,
        'delegations.power' => Power::class,
        'exceptional_accesses.status' => ExceptionalAccessStatus::class,
        'watched_sources.status' => SourceStatus::class,
        'source_changes.status' => ChangeStatus::class,
        'organisations.status' => OrganisationStatus::class,
        'organisation_accesses.status' => OrganisationAccessStatus::class,
        'organisation_events.kind' => OrganisationEventKind::class,
        'plan_suggestions.status' => PlanSuggestionStatus::class,
        'plan_actions.status' => PlanActionStatus::class,
        'plan_events.kind' => PlanEventKind::class,
        'plan_reexaminations.evolution' => EvolutionKind::class,
        'plan_reexaminations.outcome' => ReexaminationOutcome::class,
        'expertise_requests.status' => ExpertiseStatus::class,
        'expertise_deliverables.status' => DeliverableStatus::class,
    ];

    protected static ?bool $alwaysBootKernel = true;

    public function testAllTheDemoDataShowsEachComponentInEachOfItsStatuses(): void
    {
        $client = static::createClient(['debug' => false]);
        $command = new CommandTester(new Application(self::$kernel ?? throw new \LogicException('No kernel.'))->find('doctrine:fixtures:load'));
        $command->execute(['--no-interaction' => true], ['interactive' => false]);
        $command->assertCommandIsSuccessful();
        $connection = self::getContainer()->get(Connection::class);

        $missing = [];
        foreach (self::COVERED as $column => $enumeration) {
            [$table, $name] = explode('.', $column);
            $present = $connection->fetchFirstColumn(\sprintf('SELECT DISTINCT %s FROM %s', $name, $table));
            foreach ($enumeration::cases() as $case) {
                if (!\in_array($case->value, $present, true)) {
                    $missing[] = $column.' '.$case->value;
                }
            }
        }
        self::assertSame([], $missing, 'Every status can be seen in the application.');

        self::assertSame(0, $connection->fetchOne("SELECT COUNT(*) FROM accounts WHERE email NOT LIKE '%@adess.demo'"), 'Nobody can be written to.');
        self::assertSame(0, $connection->fetchOne("SELECT COUNT(*) FROM organisations WHERE name NOT LIKE '%(fictive)' AND name NOT LIKE '%(exemple)'"), 'Every organisation says that it is invented.');
        self::assertSame(0, $connection->fetchOne('SELECT COUNT(*) FROM activity_log_entries WHERE created_at > NOW() + INTERVAL \'1 day\''), 'The history stops today.');

        $directory = self::getContainer()->get(DemoDirectory::class);
        $france = $directory->structure('ADESS-FR');
        $client->loginUser(self::accounts()->securityUser(DemoDirectory::STRUCTURE_ADMIN));
        $organisations = $client->request('GET', "/api/v1/structures/{$france}/organisations", ['headers' => self::json()])->toArray();
        self::assertSame([true], array_column(array_filter($organisations, static fn (mixed $organisation): bool => \is_array($organisation) && 'Organisation Alpha (fictive)' === $organisation['name']), 'eligible'), 'The organisation of the guided path stays eligible.');
        $report = $client->request('GET', "/api/v1/structures/{$france}/collective-report", ['headers' => self::json()])->toArray();
        self::assertGreaterThanOrEqual(5, $report['organisations'], 'The national report has figures to show.');
    }
}
