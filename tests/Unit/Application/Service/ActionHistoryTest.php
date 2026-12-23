<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Improvement\ActionHistory;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanEvent;
use App\Domain\ReadModel\Improvement\PlanMeasures;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\ActionProgress;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanEventId;
use App\Domain\ValueObject\Improvement\PlanEventKind;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Where an action stood on a given day, from its history (LOT 04, § 6).
 */
final class ActionHistoryTest extends TestCase
{
    /**
     * @param list<array{string, PlanEventKind, ?string}> $events day, kind and new due date
     */
    #[DataProvider('histories')]
    public function testAnActionIsInOneStateOnlyOnAGivenDay(array $events, string $day, ?string $dueOn, ?ActionProgress $expected): void
    {
        self::assertSame($expected, self::history($events)->progressOn(self::action($dueOn), new Day($day)));
    }

    /**
     * @return iterable<string, array{list<array{string, PlanEventKind, ?string}>, string, ?string, ?ActionProgress}>
     */
    public static function histories(): iterable
    {
        $declared = ['2026-12-05', PlanEventKind::ActionDeclared, null];
        $verified = ['2026-12-06', PlanEventKind::ActionVerified, null];
        $closed = ['2026-12-07', PlanEventKind::ActionClosed, null];
        $reopened = ['2026-12-08', PlanEventKind::ActionReopened, null];
        $postponed = ['2026-12-12', PlanEventKind::ActionRescheduled, '2026-12-31'];
        yield 'not accepted yet' => [[], '2026-11-30', '2026-12-10', null];
        yield 'open' => [[], '2026-12-10', '2026-12-10', ActionProgress::OpenOnTime];
        yield 'late' => [[], '2026-12-11', '2026-12-10', ActionProgress::OpenLate];
        yield 'without a due date' => [[], '2027-12-11', null, ActionProgress::OpenWithoutDueDate];
        yield 'declared' => [[$declared], '2026-12-20', '2026-12-10', ActionProgress::Declared];
        yield 'before it was declared' => [[$declared], '2026-12-04', '2026-12-10', ActionProgress::OpenOnTime];
        yield 'verified then closed stays done' => [[$declared, $verified, $closed], '2026-12-07', '2026-12-10', ActionProgress::Verified];
        yield 'reopened is not done' => [[$declared, $verified, $closed, $reopened], '2026-12-08', '2026-12-10', ActionProgress::OpenOnTime];
        yield 'the day before the reopening' => [[$declared, $verified, $closed, $reopened], '2026-12-07', '2026-12-10', ActionProgress::Verified];
        yield 'closed without completion' => [[$closed], '2026-12-07', '2026-12-10', ActionProgress::Abandoned];
        yield 'late the day before the postponement' => [[$postponed], '2026-12-11', '2026-12-10', ActionProgress::OpenLate];
        yield 'postponed before the history kept the date' => [[['2026-12-12', PlanEventKind::ActionRescheduled, null]], '2026-12-12', '2026-12-31', ActionProgress::OpenOnTime];
        yield 'on time once postponed' => [[$postponed], '2026-12-12', '2026-12-10', ActionProgress::OpenOnTime];
    }

    public function testARateWithoutARetainedActionCannotBeWorkedOut(): void
    {
        $none = new PlanMeasures('2026-12-23', 0, 0, 0, 0, 0, 3, 0);
        self::assertSame([0, null, null], [$none->retained, $none->doneRate, $none->verifiedRate], 'Abandoned actions are not in the denominator.');
        $some = new PlanMeasures('2026-12-23', 6, 2, 3, 1, 0, 5, 1);
        self::assertSame([12, 66.7, 50.0], [$some->retained, $some->doneRate, $some->verifiedRate]);
    }

    /**
     * @param list<array{string, PlanEventKind, ?string}> $events
     */
    private static function history(array $events): ActionHistory
    {
        return new ActionHistory(array_map(static fn (array $event): PlanEvent => new PlanEvent(PlanEventId::make('e'), OrganisationId::make('o'), 'a', $event[1], null, AccountId::make('olga'), new \DateTimeImmutable($event[0].' 15:00'), null === $event[2] ? null : new Day($event[2])), $events));
    }

    private static function action(?string $dueOn): PlanAction
    {
        return new PlanAction(PlanActionId::make('a'), OrganisationId::make('o'), PlanSuggestionId::make('s'), new Label('Action'), AccountId::make('omar'), null === $dueOn ? null : new Day($dueOn), new Label('Preuve'), null, AccountId::make('olga'), new \DateTimeImmutable('2026-12-01 10:00'));
    }
}
