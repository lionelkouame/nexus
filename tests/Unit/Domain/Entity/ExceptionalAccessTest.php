<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\ExceptionalAccess;
use App\Domain\Exception\ExceptionalAccess\InvalidExceptionalAccessException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\ExceptionalAccess\ExceptionalAccessId;
use App\Domain\ValueObject\Habilitation\HabilitationRole;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ExceptionalAccessTest extends TestCase
{
    public function testItOpensOnlyOnceApprovedByAnotherPersonAndEndsByItself(): void
    {
        $access = self::request(4);
        $approval = new \DateTimeImmutable('2026-12-11 10:00');

        self::assertFalse($access->isActiveAt($approval));
        self::assertSame('requested', $access->statusAt($approval));
        $access->approve(AccountId::make('bea'), $approval);

        self::assertTrue($access->isActiveAt($approval->modify('+3 hours 59 minutes')));
        self::assertFalse($access->isActiveAt($approval->modify('+4 hours')));
        self::assertSame('expired', $access->statusAt($approval->modify('+5 hours')));
    }

    public function testNobodyApprovesTheirOwnRequest(): void
    {
        $this->expectException(ActionNotAllowedException::class);
        self::request(4)->approve(AccountId::make('ada'), new \DateTimeImmutable());
    }

    public function testADecisionIsTakenOnce(): void
    {
        $access = self::request(4);
        $access->reject(AccountId::make('bea'), new \DateTimeImmutable());

        $this->expectException(InvalidExceptionalAccessException::class);
        $access->approve(AccountId::make('bea'), new \DateTimeImmutable());
    }

    public function testItIsRevokedEarlyOnlyWhileInForce(): void
    {
        $access = self::request(4);
        $now = new \DateTimeImmutable('2026-12-11 10:00');
        $access->approve(AccountId::make('bea'), $now);
        $access->revoke(AccountId::make('ada'), $now->modify('+1 hour'));

        self::assertFalse($access->isActiveAt($now->modify('+2 hours')));
        self::assertSame('revoked', $access->statusAt($now));
        $this->expectException(InvalidExceptionalAccessException::class);
        $access->revoke(AccountId::make('ada'), $now->modify('+2 hours'));
    }

    public function testUsesCloseInTimeAreTracedOnce(): void
    {
        $access = self::request(4);
        $now = new \DateTimeImmutable('2026-12-11 10:00');

        self::assertTrue($access->recordUse($now));
        self::assertFalse($access->recordUse($now->modify('+30 seconds')));
        self::assertTrue($access->recordUse($now->modify('+61 seconds')));
    }

    /**
     * @return iterable<string, array{int, HabilitationRole, string}>
     */
    public static function invalidRequests(): iterable
    {
        yield 'no duration' => [0, HabilitationRole::Member, 'Contrôle d\'un signalement de contenu illicite.'];
        yield 'more than 24 hours' => [25, HabilitationRole::Member, 'Contrôle d\'un signalement de contenu illicite.'];
        yield 'administration of the structure' => [2, HabilitationRole::Admin, 'Contrôle d\'un signalement de contenu illicite.'];
        yield 'no real justification' => [2, HabilitationRole::Member, 'Contrôle.'];
    }

    #[DataProvider('invalidRequests')]
    public function testARequestIsJustifiedLimitedAndNeverGivesTheAdministration(int $hours, HabilitationRole $role, string $justification): void
    {
        $this->expectException(InvalidExceptionalAccessException::class);
        ExceptionalAccess::request(ExceptionalAccessId::make('x'), AccountId::make('ada'), StructureId::make('fr'), $role, new Text($justification), $hours, new \DateTimeImmutable());
    }

    private static function request(int $hours): ExceptionalAccess
    {
        return ExceptionalAccess::request(ExceptionalAccessId::make('x'), AccountId::make('ada'), StructureId::make('fr'), HabilitationRole::Coordinator, new Text('Contrôle d\'un signalement de contenu illicite.'), $hours, new \DateTimeImmutable('2026-12-11 09:00'));
    }
}
