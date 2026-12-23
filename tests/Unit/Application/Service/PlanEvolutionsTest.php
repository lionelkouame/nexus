<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Improvement\PlanEvolutions;
use App\Domain\Entity\PlanReexamination;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Entity\SourceChange;
use App\Domain\Entity\WatchedSource;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\EvolutionKind;
use App\Domain\ValueObject\Improvement\PlanReexaminationId;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Improvement\ReexaminationOutcome;
use App\Domain\ValueObject\Improvement\SuggestionBasis;
use App\Domain\ValueObject\Improvement\SuggestionFinding;
use App\Domain\ValueObject\Improvement\SuggestionNature;
use App\Domain\ValueObject\Improvement\SuggestionOrigin;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Domain\ValueObject\Watch\ChangeDates;
use App\Domain\ValueObject\Watch\ChangeNature;
use App\Domain\ValueObject\Watch\ChangeStatus;
use App\Domain\ValueObject\Watch\CheckFrequency;
use App\Domain\ValueObject\Watch\SourceAddress;
use App\Domain\ValueObject\Watch\SourceChangeId;
use App\Domain\ValueObject\Watch\WatchedSourceId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What a representative is told when the reference behind a suggestion evolves (LOT 04, § 4).
 */
final class PlanEvolutionsTest extends TestCase
{
    /**
     * @param list<ChangeStatus>  $former   steps of the reference of the suggestion
     * @param list<ChangeStatus>  $later    steps of the change reported afterwards
     * @param list<EvolutionKind> $expected
     */
    #[DataProvider('evolutions')]
    public function testTheKindOfAnEvolutionSaysHowSureItIs(array $former, ChangeNature $nature, array $later, array $expected): void
    {
        $evolutions = $this->watching(self::change('v1', 1, ChangeNature::Publication, $former), self::change('v2', 2, $nature, $later))->of(self::suggestion());
        self::assertSame($expected, array_column($evolutions, 'kind'));
    }

    /**
     * @return iterable<string, array{list<ChangeStatus>, ChangeNature, list<ChangeStatus>, list<EvolutionKind>}>
     */
    public static function evolutions(): iterable
    {
        $active = [ChangeStatus::Validated, ChangeStatus::Active];
        yield 'reported' => [$active, ChangeNature::Modification, [], [EvolutionKind::Signal]];
        yield 'validated, not in use' => [$active, ChangeNature::Modification, [ChangeStatus::Validated], [EvolutionKind::Signal]];
        yield 'a proposal stays a signal' => [$active, ChangeNature::Proposal, [ChangeStatus::Validated], [EvolutionKind::Signal]];
        yield 'rejected' => [$active, ChangeNature::Modification, [ChangeStatus::Rejected], []];
        yield 'in use' => [[...$active, ChangeStatus::Replaced], ChangeNature::Modification, $active, [EvolutionKind::Replaced]];
        yield 'repeal reported' => [$active, ChangeNature::Repeal, [], [EvolutionKind::Signal]];
        yield 'repeal validated' => [$active, ChangeNature::Repeal, [ChangeStatus::Validated], [EvolutionKind::Repealed]];
        yield 'withdrawn' => [[...$active, ChangeStatus::Withdrawn], ChangeNature::Modification, [ChangeStatus::Rejected], [EvolutionKind::NoLongerValid]];
        yield 'replaced by a version withdrawn since' => [[...$active, ChangeStatus::Replaced], ChangeNature::Modification, [...$active, ChangeStatus::Withdrawn], [EvolutionKind::NoLongerValid]];
    }

    public function testADecisionHoldsForThatEvolutionOnlyAndUntilTheDayChosen(): void
    {
        $former = self::change('v1', 1, ChangeNature::Publication, [ChangeStatus::Validated, ChangeStatus::Active]);
        $later = self::change('v2', 2, ChangeNature::Modification, []);
        $kept = self::decision(ReexaminationOutcome::Keep, null);
        self::assertFalse($this->watching($former, $later, [$kept])->of(self::suggestion())[0]->pending);
        $later->validate();
        $later->activate(new \DateTimeImmutable('2026-12-23'));
        $former->replace();
        self::assertTrue($this->watching($former, $later, [$kept])->of(self::suggestion())[0]->pending, 'Once confirmed, it is another evolution.');

        $signal = self::change('v2', 2, ChangeNature::Modification, []);
        $former = self::change('v1', 1, ChangeNature::Publication, [ChangeStatus::Validated, ChangeStatus::Active]);
        $postponed = self::decision(ReexaminationOutcome::Postpone, '2027-01-10');
        self::assertFalse($this->watching($former, $signal, [$postponed], '2027-01-09')->of(self::suggestion())[0]->pending);
        self::assertTrue($this->watching($former, $signal, [$postponed], '2027-01-10')->of(self::suggestion())[0]->pending);
    }

    public function testARefusedSuggestionIsNotConcerned(): void
    {
        $suggestion = self::suggestion();
        $suggestion->refuse(new Text('Hors périmètre'));
        self::assertSame([], $this->watching(self::change('v1', 1, ChangeNature::Publication, []), self::change('v2', 2, ChangeNature::Modification, []))->of($suggestion));
    }

    /**
     * @param list<PlanReexamination> $decisions
     */
    private function watching(SourceChange $former, SourceChange $later, array $decisions = [], string $today = '2026-12-23'): PlanEvolutions
    {
        $sources = $this->createStub(WatchedSourceRepositoryInterface::class);
        $sources->method('getChange')->willReturn($former);
        $sources->method('changesOf')->willReturn([$later, $former]);
        $sources->method('get')->willReturn(new WatchedSource(WatchedSourceId::make('w'), StructureId::make('fr'), new Label('Source fictive'), new Label('Organisme fictif'), new SourceAddress('https://source.example/'), new Label('France'), CheckFrequency::Monthly, AccountId::make('chloe'), new \DateTimeImmutable('2026-12-01')));
        $plans = $this->createStub(ImprovementPlanRepositoryInterface::class);
        $plans->method('reexaminationsOf')->willReturn($decisions);
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable($today));

        return new PlanEvolutions($sources, $plans, $clock);
    }

    /**
     * @param list<ChangeStatus> $steps
     */
    private static function change(string $id, int $number, ChangeNature $nature, array $steps): SourceChange
    {
        $change = new SourceChange(SourceChangeId::make($id), WatchedSourceId::make('w'), $number, $nature, new Label('SIM-REF-01 '.$id), new Text('Fictif'), null, new ChangeDates(), AccountId::make('chloe'), new \DateTimeImmutable('2026-12-10'));
        foreach ($steps as $step) {
            match ($step) {
                ChangeStatus::Validated => $change->validate(),
                ChangeStatus::Active => $change->activate(new \DateTimeImmutable('2026-12-11')),
                ChangeStatus::Replaced => $change->replace(),
                ChangeStatus::Rejected => $change->reject(),
                ChangeStatus::Withdrawn => $change->withdraw(),
                ChangeStatus::ToVerify => null,
            };
        }

        return $change;
    }

    private static function decision(ReexaminationOutcome $outcome, ?string $reviewOn): PlanReexamination
    {
        return new PlanReexamination(PlanReexaminationId::make('d'), OrganisationId::make('o'), PlanSuggestionId::make('s'), SourceChangeId::make('v2'), EvolutionKind::Signal, $outcome, new Text('Motif'), null === $reviewOn ? null : new Day($reviewOn), AccountId::make('olga'), new \DateTimeImmutable('2026-12-23'));
    }

    private static function suggestion(): PlanSuggestion
    {
        return new PlanSuggestion(PlanSuggestionId::make('s'), OrganisationId::make('o'), SuggestionOrigin::Organisation, new Label('Continuité'), new Text('Fictif'), new SuggestionBasis(SuggestionNature::VoluntaryOrientation, SuggestionFinding::Missing, new Label('SIM-REF-01 v1'), sourceChangeId: SourceChangeId::make('v1')), AccountId::make('olga'), new \DateTimeImmutable('2026-12-12'));
    }
}
