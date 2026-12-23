<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\ActionCompletion;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanActionStatus;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Improvement\PlanSuggestionStatus;
use App\Domain\ValueObject\Improvement\SuggestionBasis;
use App\Domain\ValueObject\Improvement\SuggestionFinding;
use App\Domain\ValueObject\Improvement\SuggestionNature;
use App\Domain\ValueObject\Improvement\SuggestionOrigin;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The suggestions and the actions of an improvement plan (LOT 04, § 1).
 */
final class ImprovementPlanTest extends TestCase
{
    public function testAPostponedSuggestionIsStillToBeDecidedAndARefusedOneIsNot(): void
    {
        $suggestion = self::suggestion();
        $suggestion->postpone(new Text('Budget fictif'), new Day('2027-02-01'), self::at('2026-12-23'));
        self::assertSame('2027-02-01', $suggestion->reviewOn()?->value());
        $suggestion->refuse(new Text('Hors périmètre'));
        self::assertSame(PlanSuggestionStatus::Refused, $suggestion->status());
        self::assertNull($suggestion->reviewOn(), 'Nothing is to be examined again.');

        $this->expectException(InvalidPlanException::class);
        $suggestion->accept(null);
    }

    public function testASuggestionIsNotPostponedToThePast(): void
    {
        $this->expectException(InvalidPlanException::class);
        self::suggestion()->postpone(new Text('Motif'), new Day('2026-12-22'), self::at('2026-12-23'));
    }

    /**
     * @param array{SuggestionNature, SuggestionFinding, ?Label, ?Text} $basis
     */
    #[DataProvider('incompleteBases')]
    public function testWhatASuggestionClaimsIsJustified(array $basis): void
    {
        [$nature, $finding, $reference, $justification] = $basis;
        $this->expectException(InvalidPlanException::class);
        new SuggestionBasis($nature, $finding, $reference, justification: $justification);
    }

    /**
     * @return iterable<string, array{array{SuggestionNature, SuggestionFinding, ?Label, ?Text}}>
     */
    public static function incompleteBases(): iterable
    {
        yield 'not applicable without a reason' => [[SuggestionNature::VoluntaryOrientation, SuggestionFinding::NotApplicable, null, null]];
        yield 'obligation without a source' => [[SuggestionNature::ConfirmedObligation, SuggestionFinding::Missing, null, new Text('Motif')]];
        yield 'obligation without a justification' => [[SuggestionNature::ConfirmedObligation, SuggestionFinding::Missing, new Label('SIM-REF-01 v1'), null]];
    }

    public function testDeclaredVerifiedAndClosedAreThreeDifferentThings(): void
    {
        $action = self::action();
        $action->start();
        $action->declareDone(AccountId::make('omar'));
        self::assertSame([PlanActionStatus::DeclaredDone, ActionCompletion::Declared], [$action->status(), $action->completion()]);
        try {
            $action->verify(AccountId::make('olga'), false);
            self::fail('An action was verified without a proof.');
        } catch (InvalidPlanException) {
        }
        $action->verify(AccountId::make('olga'), true);
        $action->close(null);
        self::assertSame([PlanActionStatus::Closed, ActionCompletion::Verified], [$action->status(), $action->completion()], 'Closing keeps what was established.');
    }

    public function testNobodyVerifiesTheirOwnDeclaration(): void
    {
        $action = self::action();
        $action->declareDone(AccountId::make('omar'));

        $this->expectException(ActionNotAllowedException::class);
        $action->verify(AccountId::make('omar'), true);
    }

    public function testClosingBeforeCompletionGivesItsReasonAndEstablishesNothing(): void
    {
        $action = self::action();
        try {
            $action->close(null);
            self::fail('An unfinished action was closed without a reason.');
        } catch (InvalidPlanException) {
        }
        $action->close(new Text('Devenue sans objet'));
        self::assertSame(ActionCompletion::None, $action->completion());
    }

    public function testReopeningStartsANewRoundWhereNothingIsEstablished(): void
    {
        $action = self::action();
        $action->declareDone(AccountId::make('omar'));
        $action->verify(AccountId::make('olga'), true);
        $action->reopen();
        self::assertSame([PlanActionStatus::Reopened, ActionCompletion::None, 2], [$action->status(), $action->completion(), $action->round()]);
    }

    public function testBeingLateIsDeducedAndStopsWithTheCompletion(): void
    {
        $action = self::action('2026-12-31');
        self::assertFalse($action->isLateAt(self::at('2026-12-31')), 'The due day itself is not late.');
        self::assertTrue($action->isLateAt(self::at('2027-01-01')));
        self::assertSame(PlanActionStatus::ToDo, $action->status(), 'Being late changes nothing by itself.');
        $action->reschedule(new Day('2027-01-31'), self::at('2027-01-01'));
        self::assertFalse($action->isLateAt(self::at('2027-01-01')));
        self::assertSame('2026-12-31', $action->initialDueOn()?->value(), 'An authorised postponement stays visible.');
        $action->declareDone(AccountId::make('omar'));
        self::assertFalse($action->isLateAt(self::at('2027-03-01')));
        self::assertFalse(self::action(null)->isLateAt(self::at('2030-01-01')), 'No due date, no delay.');
    }

    private static function suggestion(): PlanSuggestion
    {
        return new PlanSuggestion(PlanSuggestionId::make('s'), OrganisationId::make('o'), SuggestionOrigin::Organisation, new Label('Plan de continuité'), new Text('Suggestion fictive.'), new SuggestionBasis(SuggestionNature::VoluntaryOrientation, SuggestionFinding::Missing), AccountId::make('olga'), self::at('2026-12-23'));
    }

    private static function action(?string $dueOn = '2027-01-31'): PlanAction
    {
        return new PlanAction(PlanActionId::make('a'), OrganisationId::make('o'), PlanSuggestionId::make('s'), new Label('Plan de continuité'), AccountId::make('omar'), null === $dueOn ? null : new Day($dueOn), new Label('Plan daté'), null, AccountId::make('olga'), self::at('2026-12-23'));
    }

    private static function at(string $day): \DateTimeImmutable
    {
        return new \DateTimeImmutable($day.' 10:00');
    }
}
