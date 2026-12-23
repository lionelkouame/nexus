<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Report\CollectiveFigures;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Entity\IndicatorDecision;
use App\Domain\Entity\Organisation;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\IndicatorSharingRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Improvement\ReportPeriod;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Report\AnswerState;
use App\Domain\ValueObject\Report\IndicatorDecisionId;
use App\Domain\ValueObject\Report\SharedIndicator;
use App\Domain\ValueObject\Report\SharingLevel;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\TestCase;

/**
 * What is counted of one organisation: only what it allowed (LOT 04, § 7).
 */
final class CollectiveFiguresTest extends TestCase
{
    public function testAPrivatePlanIsNotReadWithoutAnAuthorisation(): void
    {
        $plans = $this->createMock(ImprovementPlanRepositoryInterface::class);
        $plans->expects(self::never())->method(self::anything());
        $figures = $this->figures($plans, [['observed_activity', 'national'], ['observed_activity', 'none']], [])->of(self::organisation(), SharingLevel::National, self::period());
        self::assertSame([AnswerState::NotShared, AnswerState::NoAnswer], [$figures->answers['observed_activity'], $figures->answers['documented_actions']], 'The withdrawal counts, and silence is not a refusal.');
        self::assertSame([], $figures->values);
    }

    public function testInternationalNeedsItsOwnAuthorisation(): void
    {
        $figures = $this->figures($this->createStub(ImprovementPlanRepositoryInterface::class), [['requests', 'national'], ['collective_needs', 'international']], ['2026-08-15'])->of(self::organisation(), SharingLevel::International, self::period());
        self::assertSame([AnswerState::NotShared, AnswerState::Shared], [$figures->answers['requests'], $figures->answers['collective_needs']]);
        self::assertSame(['need_guide' => 1, 'need_template' => 0, 'need_recommendation' => 0, 'need_fictitious_exercise' => 0], $figures->values);
    }

    public function testNoActivityAndNoDataAreToldApart(): void
    {
        $figures = $this->figures($this->createStub(ImprovementPlanRepositoryInterface::class), [['requests', 'national'], ['observed_activity', 'national']], ['2026-11-15'])->of(self::organisation(), SharingLevel::National, self::period());
        self::assertSame([AnswerState::NoActivity, AnswerState::NoData], [$figures->answers['requests'], $figures->answers['observed_activity']], 'Its only request came later, and its plan was never used.');
        self::assertSame(['expertise_requests' => 0], $figures->values);
    }

    /**
     * @param list<array{string, string}> $decisions
     * @param list<string>                $requests  days of the requests for a guide
     */
    private function figures(ImprovementPlanRepositoryInterface $plans, array $decisions, array $requests): CollectiveFigures
    {
        $sharing = $this->createStub(IndicatorSharingRepositoryInterface::class);
        $sharing->method('decisionsOf')->willReturn(array_map(static fn (array $decision): IndicatorDecision => new IndicatorDecision(IndicatorDecisionId::make('d'), OrganisationId::make('o'), SharedIndicator::from($decision[0]), SharingLevel::from($decision[1]), AccountId::make('olga'), new \DateTimeImmutable('2026-07-01')), $decisions));
        $expertise = $this->createStub(ExpertiseRepositoryInterface::class);
        $expertise->method('ofOrganisation')->willReturn(array_map(static fn (string $day): ExpertiseRequest => new ExpertiseRequest(ExpertiseRequestId::make('r'), OrganisationId::make('o'), StructureId::make('fr'), false, new Label('Guide'), new Text('Fictif'), DeliverableKind::Guide, null, null, null, new Day('2027-01-31'), AccountId::make('olga'), new \DateTimeImmutable($day)), $requests));

        return new CollectiveFigures($this->createStub(OrganisationRepositoryInterface::class), $sharing, $plans, $expertise);
    }

    private static function organisation(): Organisation
    {
        return new Organisation(OrganisationId::make('o'), StructureId::make('fr'), new Label('Organisation fictive'), new Label('FICTIF-001'), AccountId::make('marc'), new \DateTimeImmutable('2026-01-01'));
    }

    private static function period(): ReportPeriod
    {
        return new ReportPeriod(new Day('2026-07-01'), new Day('2026-09-30'), new Day('2026-12-23'));
    }
}
