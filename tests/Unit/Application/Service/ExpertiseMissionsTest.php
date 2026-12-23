<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Service;

use App\Application\Service\Expertise\ExpertiseMissions;
use App\Domain\Entity\ExpertCommitment;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Entity\Mission;
use App\Domain\Exception\Mission\InvalidAssignmentException;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Domain\ValueObject\Expertise\ExpertCommitmentId;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Project\ProjectId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Who can be assigned to a mission that answers a request for expertise (LOT 04, § 5).
 */
final class ExpertiseMissionsTest extends TestCase
{
    public function testAnOrdinaryMissionKeepsItsRules(): void
    {
        $missions = $this->missions(null, []);
        $missions->requireOrdinary(self::mission());
        $missions->requireAssignable(self::mission(), AccountId::make('lea'));
        self::assertSame([false, false], [$missions->isExpertise(self::mission()), $missions->isOver(self::mission())]);
    }

    public function testAVolunteerWithoutADeclaredConflictCanBeAssigned(): void
    {
        $missions = $this->missions(self::request(), ['lea' => null]);
        $missions->requireAssignable(self::mission(), AccountId::make('lea'));
        self::assertFalse($missions->isOver(self::mission()));

        $this->expectException(InvalidAssignmentException::class);
        $missions->requireOrdinary(self::mission());
    }

    /**
     * @param array<string, ?string> $declarations conflict declared by each volunteer
     */
    #[DataProvider('refusals')]
    public function testNobodyElseIsAssigned(array $declarations, bool $withdrawn): void
    {
        $request = self::request();
        if ($withdrawn) {
            $request->withdraw();
        }
        $missions = $this->missions($request, $declarations);
        self::assertSame($withdrawn, $missions->isOver(self::mission()));

        $this->expectException(InvalidAssignmentException::class);
        $missions->requireAssignable(self::mission(), AccountId::make('lea'));
    }

    /**
     * @return iterable<string, array{array<string, ?string>, bool}>
     */
    public static function refusals(): iterable
    {
        yield 'did not volunteer' => [['noe' => null], false];
        yield 'declared a conflict of interest' => [['lea' => 'Ancienne salariée'], false];
        yield 'the organisation withdrew its request' => [['lea' => null], true];
    }

    /**
     * @param array<string, ?string> $declarations
     */
    private function missions(?ExpertiseRequest $request, array $declarations): ExpertiseMissions
    {
        $expertise = $this->createStub(ExpertiseRepositoryInterface::class);
        $expertise->method('findByMission')->willReturn($request);
        $expertise->method('commitmentsOf')->willReturn(array_map(static fn (string $id, ?string $conflict): ExpertCommitment => new ExpertCommitment(ExpertCommitmentId::make('c'), ExpertiseRequestId::make('r'), AccountId::make($id), null === $conflict ? null : new Text($conflict), new \DateTimeImmutable('2026-12-23')), array_keys($declarations), $declarations));

        return new ExpertiseMissions($expertise);
    }

    private static function request(): ExpertiseRequest
    {
        $request = new ExpertiseRequest(ExpertiseRequestId::make('r'), OrganisationId::make('o'), StructureId::make('fr'), false, new Label('Guide'), new Text('Fictif'), DeliverableKind::Guide, null, null, null, new Day('2027-01-31'), AccountId::make('olga'), new \DateTimeImmutable('2026-12-23'));
        $request->accept(MissionId::make('m'), new Text('Aucun'));

        return $request;
    }

    private static function mission(): Mission
    {
        return new Mission(MissionId::make('m'), ProjectId::make('p'), StructureId::make('fr'), new Label('Guide'), new Text('Fictif'), new Day('2027-01-31'), null, AccountId::make('chloe'), new \DateTimeImmutable('2026-12-23'));
    }
}
