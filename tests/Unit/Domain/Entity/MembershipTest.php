<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Membership;
use App\Domain\Exception\Membership\InvalidMembershipChangeException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Membership\MembershipCategory;
use App\Domain\ValueObject\Membership\MembershipId;
use App\Domain\ValueObject\Membership\MembershipStatus;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\TestCase;

final class MembershipTest extends TestCase
{
    public function testAnAcceptedApplicationGivesAnActiveVolunteerMembership(): void
    {
        $membership = self::membership();

        self::assertTrue($membership->isActive());
        self::assertSame(MembershipCategory::Volunteer, $membership->category());
        self::assertEquals(new \DateTimeImmutable('2026-12-01'), $membership->effectiveFrom());
    }

    public function testItIsSuspendedReinstatedThenEndedForGood(): void
    {
        $membership = self::membership();
        $membership->changeStatus(MembershipStatus::Suspended);
        self::assertFalse($membership->isActive());
        $membership->changeStatus(MembershipStatus::Active);
        $membership->changeCategory(MembershipCategory::ExpertVolunteer);
        $membership->changeStatus(MembershipStatus::Ended);

        self::assertFalse($membership->isActive());
        self::assertSame(MembershipCategory::ExpertVolunteer, $membership->category(), 'Nothing is erased.');
        $this->expectException(InvalidMembershipChangeException::class);
        $membership->changeStatus(MembershipStatus::Active);
    }

    public function testAnEndedMembershipKeepsItsCategory(): void
    {
        $membership = self::membership();
        $membership->changeStatus(MembershipStatus::Ended);

        $this->expectException(InvalidMembershipChangeException::class);
        $membership->changeCategory(MembershipCategory::Honorary);
    }

    public function testANewAcceptedApplicationRestartsAnEndedMembership(): void
    {
        $membership = self::membership();
        $membership->changeCategory(MembershipCategory::Honorary);
        $membership->changeStatus(MembershipStatus::Ended);
        $membership->restart(new \DateTimeImmutable('2027-01-15'));

        self::assertTrue($membership->isActive());
        self::assertSame(MembershipCategory::Volunteer, $membership->category());
        self::assertEquals(new \DateTimeImmutable('2027-01-15'), $membership->effectiveFrom());
    }

    public function testAnActiveMembershipIsNotReactivated(): void
    {
        $this->expectException(InvalidMembershipChangeException::class);
        self::membership()->changeStatus(MembershipStatus::Active);
    }

    private static function membership(): Membership
    {
        return Membership::start(MembershipId::make('m'), AccountId::make('lea'), StructureId::make('fr'), new \DateTimeImmutable('2026-12-01'));
    }
}
