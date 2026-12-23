<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Organisation\EligibilityConditions;
use App\Domain\Entity\EligibilityCriterion;
use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\OrganisationCheck;
use App\Domain\Port\Clock\ClockInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationCheckId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\TestCase;

final class EligibilityConditionsTest extends TestCase
{
    private const string NOW = '2026-12-23 10:00';

    public function testNoCriterionMeansNoEligibility(): void
    {
        self::assertSame(['no_criteria'], $this->conditions([], [])->missing(self::admitted()));
    }

    public function testARepresentativeWhoAcceptedNothingIsNotInPlace(): void
    {
        $criterion = self::criterion('c1');

        self::assertSame(['no_representative'], $this->conditions([$criterion], [self::check('c1', true)], accepted: false)->missing(self::admitted()));
    }

    public function testTheLastVerificationOfACriterionCounts(): void
    {
        $criteria = [self::criterion('c1'), self::criterion('c2')];

        self::assertSame(['criteria_not_met'], $this->conditions($criteria, [self::check('c1', true)])->missing(self::admitted()), 'One criterion was never verified.');
        self::assertSame(['criteria_not_met'], $this->conditions($criteria, [self::check('c1', false), self::check('c2', true), self::check('c1', true)])->missing(self::admitted()));
        self::assertSame([], $this->conditions($criteria, [self::check('c1', true), self::check('c2', true), self::check('c1', false)])->missing(self::admitted()));
    }

    public function testMeetingEveryConditionDecidesNothing(): void
    {
        $organisation = self::admitted();
        $conditions = $this->conditions([self::criterion('c1')], [self::check('c1', true)]);
        self::assertFalse($conditions->isEligible($organisation));

        $organisation->declareEligible($conditions->missing($organisation));
        self::assertTrue($conditions->isEligible($organisation));
        self::assertFalse($this->conditions([self::criterion('c1')], [self::check('c1', true, '2026-12-22')])->isEligible($organisation), 'An expired proof suspends the effect of the decision.');
    }

    /**
     * @param list<EligibilityCriterion> $criteria
     * @param list<OrganisationCheck>    $checks   from the most recent
     */
    private function conditions(array $criteria, array $checks, bool $accepted = true): EligibilityConditions
    {
        $now = new \DateTimeImmutable(self::NOW);
        $access = OrganisationAccess::designate(OrganisationAccessId::make('a'), OrganisationId::make('o'), 1, AccountId::make('olga'), new Label('Désignation fictive'), new Day('2027-06-30'), AccountId::make('marc'), $now);
        if ($accepted) {
            $access->accept($now);
        }
        $organisations = $this->createStub(OrganisationRepositoryInterface::class);
        $organisations->method('accessesOf')->willReturn([$access]);
        $organisations->method('criteriaOf')->willReturn($criteria);
        $organisations->method('checksOf')->willReturn($checks);
        $clock = $this->createStub(ClockInterface::class);
        $clock->method('now')->willReturn($now);

        return new EligibilityConditions($organisations, $clock);
    }

    private static function admitted(): Organisation
    {
        $organisation = new Organisation(OrganisationId::make('o'), StructureId::make('fr'), new Label('Organisation fictive'), new Label('FICTIF-001'), AccountId::make('marc'), new \DateTimeImmutable(self::NOW));
        $organisation->admit(new Label('Convention fictive'));

        return $organisation;
    }

    private static function criterion(string $id): EligibilityCriterion
    {
        return new EligibilityCriterion(EligibilityCriterionId::make($id), StructureId::make('fr'), new Label('Critère '.$id), AccountId::make('paule'), new \DateTimeImmutable(self::NOW));
    }

    private static function check(string $criterion, bool $met, ?string $validUntil = null): OrganisationCheck
    {
        return new OrganisationCheck(OrganisationCheckId::make('k'), OrganisationId::make('o'), EligibilityCriterionId::make($criterion), $met, new Label('Preuve fictive'), null === $validUntil ? null : new Day($validUntil), AccountId::make('marc'), new \DateTimeImmutable(self::NOW));
    }
}
