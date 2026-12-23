<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Participation;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Mission\ParticipationId;
use App\Domain\ValueObject\Mission\ParticipationStatus;
use PHPUnit\Framework\TestCase;

/**
 * A member who withdraws from a mission is asked for nothing more (LOT 04, § 5).
 */
final class ParticipationWithdrawalTest extends TestCase
{
    public function testAWithdrawnMemberIsNotRemindedAndMayApplyAgain(): void
    {
        $now = new \DateTimeImmutable('2026-12-23');
        $participation = Participation::assignDirectly(ParticipationId::make('p'), MissionId::make('m'), AccountId::make('lea'), AccountId::make('chloe'), $now);
        self::assertTrue($participation->remind($now));
        $participation->withdraw();
        self::assertTrue($participation->isWithdrawn());
        self::assertFalse($participation->isAssigned());
        self::assertFalse($participation->remind($now));

        $participation->applyAgain();
        self::assertSame([ParticipationStatus::Applied, null], [$participation->status(), $participation->assignedBy()]);
        $participation->assign(AccountId::make('chloe'), $now);
        self::assertTrue($participation->remind($now), 'A new assignment has its own reminder.');
    }
}
