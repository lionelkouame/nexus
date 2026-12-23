<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Organisation;
use App\Domain\Entity\OrganisationAccess;
use App\Domain\Entity\OrganisationCheck;
use App\Domain\Exception\Organisation\InvalidOrganisationException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Organisation\EligibilityCriterionId;
use App\Domain\ValueObject\Organisation\EligibilityDecision;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationCheckId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Organisation\OrganisationStatus;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrganisationTest extends TestCase
{
    public function testAdmittingDeclaresNothingAboutTheEligibility(): void
    {
        $organisation = self::organisation();
        self::assertFalse($organisation->isAdmitted());
        $organisation->admit(new Label('Convention fictive'));
        self::assertTrue($organisation->isAdmitted());
        self::assertSame('Convention fictive', $organisation->agreementReference()?->value());
        self::assertSame(EligibilityDecision::NotDecided, $organisation->eligibility());
    }

    public function testItIsNotEligibleWhileAConditionIsMissing(): void
    {
        $organisation = self::organisation();
        $organisation->admit(new Label('Convention fictive'));
        try {
            $organisation->declareEligible(['criteria_not_met']);
            self::fail('A missing condition was ignored.');
        } catch (InvalidOrganisationException) {
        }
        self::assertSame(EligibilityDecision::NotDecided, $organisation->eligibility());
    }

    public function testASuspensionCancelsTheEligibilityWhichIsDecidedAgain(): void
    {
        $organisation = self::organisation();
        $organisation->admit(new Label('Convention fictive'));
        $organisation->declareEligible([]);
        $organisation->suspend();
        $organisation->reinstate();
        self::assertTrue($organisation->isAdmitted());
        self::assertSame(EligibilityDecision::NotDecided, $organisation->eligibility());
    }

    public function testAnEndIsFinal(): void
    {
        $organisation = self::organisation();
        $organisation->admit(new Label('Convention fictive'));
        $organisation->end();
        self::assertSame(OrganisationStatus::Ended, $organisation->status());

        $this->expectException(InvalidOrganisationException::class);
        $organisation->reinstate();
    }

    public function testOnlyAnAdmittedOrganisationOpensAccesses(): void
    {
        $this->expectException(InvalidOrganisationException::class);
        self::organisation()->takeNextAccessNumber();
    }

    public function testAnAccessOpensOnlyOnceGrantedThenAccepted(): void
    {
        $now = self::at('2026-12-23');
        $access = self::request('2027-01-31');
        self::assertFalse($access->isInForceAt($now));
        try {
            $access->accept($now);
            self::fail('An access was accepted before being granted.');
        } catch (InvalidOrganisationException) {
        }
        $access->grant($now);
        self::assertFalse($access->isInForceAt($now), 'The person has accepted nothing yet.');
        $access->accept($now);
        self::assertTrue($access->isInForceAt(self::at('2027-01-31')), 'The last day is included.');
        self::assertFalse($access->isInForceAt(self::at('2027-02-01')));
        self::assertSame('expired', $access->statusAt(self::at('2027-02-01')));
    }

    public function testARevokedAccessNeverComesBack(): void
    {
        $access = self::request('2027-01-31');
        $access->revoke();
        self::assertFalse($access->isOpenAt(self::at('2026-12-23')));

        $this->expectException(InvalidOrganisationException::class);
        $access->grant(self::at('2026-12-23'));
    }

    public function testAnExpiredRequestIsNotGranted(): void
    {
        $this->expectException(InvalidOrganisationException::class);
        self::request('2026-12-24')->grant(self::at('2026-12-25'));
    }

    #[DataProvider('invalidEnds')]
    public function testAnAccessIsAlwaysLimitedInTime(string $endsOn): void
    {
        $this->expectException(InvalidOrganisationException::class);
        self::request($endsOn);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidEnds(): iterable
    {
        yield 'past' => ['2026-12-22'];
        yield 'too far' => ['2027-12-25'];
    }

    public function testAVerificationExpiresWithItsProof(): void
    {
        $check = new OrganisationCheck(OrganisationCheckId::make('k'), OrganisationId::make('o'), EligibilityCriterionId::make('e'), true, new Label('Reçu fictif'), new Day('2026-12-31'), AccountId::make('marc'), self::at('2026-12-23'));
        self::assertTrue($check->isMetAt(self::at('2026-12-31')));
        self::assertFalse($check->isMetAt(self::at('2027-01-01')));
    }

    private static function organisation(): Organisation
    {
        return new Organisation(OrganisationId::make('o'), StructureId::make('fr'), new Label('Organisation fictive'), new Label('FICTIF-001'), AccountId::make('marc'), self::at('2026-12-23'));
    }

    private static function request(string $endsOn): OrganisationAccess
    {
        return OrganisationAccess::request(OrganisationAccessId::make('a'), OrganisationId::make('o'), 1, AccountId::make('omar'), new Day($endsOn), AccountId::make('olga'), self::at('2026-12-23'));
    }

    private static function at(string $day): \DateTimeImmutable
    {
        return new \DateTimeImmutable($day.' 10:00');
    }
}
