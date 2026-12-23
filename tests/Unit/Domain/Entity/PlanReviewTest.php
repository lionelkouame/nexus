<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\PlanReview;
use App\Domain\Exception\Improvement\InvalidPlanException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\PlanReviewId;
use App\Domain\ValueObject\Improvement\PlanReviewKind;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use PHPUnit\Framework\TestCase;

/**
 * The reviews an organisation plans (LOT 04, § 2).
 */
final class PlanReviewTest extends TestCase
{
    public function testAReviewKeepsItsResultAndMayHaveNoNextDay(): void
    {
        $review = self::review('2026-12-31');
        self::assertFalse($review->isOverdueAt(new \DateTimeImmutable('2026-12-31')));
        self::assertTrue($review->isOverdueAt(new \DateTimeImmutable('2027-01-01')));
        $review->record(new Text('Contacts fictifs à jour'), null, null, new \DateTimeImmutable('2027-01-02'));
        self::assertSame(['2027-01-02', null, 'Contacts fictifs à jour'], [$review->lastReviewedOn()?->value(), $review->nextReviewOn(), $review->outcome()?->value()]);
        self::assertFalse($review->isOverdueAt(new \DateTimeImmutable('2030-01-01')), 'Nothing is planned any more.');
    }

    public function testTheNextReviewIsNotInThePast(): void
    {
        $this->expectException(InvalidPlanException::class);
        self::review('2026-12-22');
    }

    public function testTheLastReviewIsNotInTheFuture(): void
    {
        $this->expectException(InvalidPlanException::class);
        self::review('2027-01-31', '2026-12-24');
    }

    private static function review(string $next, ?string $last = null): PlanReview
    {
        return new PlanReview(PlanReviewId::make('r'), OrganisationId::make('o'), PlanReviewKind::Document, new Label('Liste des contacts'), null === $last ? null : new Day($last), new Day($next), AccountId::make('olga'), new \DateTimeImmutable('2026-12-23'));
    }
}
