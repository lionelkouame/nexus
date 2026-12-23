<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\ExpertiseDeliverable;
use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Exception\Expertise\InvalidExpertiseException;
use App\Domain\Exception\Security\ActionNotAllowedException;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Domain\ValueObject\Expertise\DeliverableStatus;
use App\Domain\ValueObject\Expertise\ExpertiseDeliverableId;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Expertise\ExpertiseStatus;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use PHPUnit\Framework\TestCase;

/**
 * A request for expertise and the versions of its deliverable (LOT 04, § 5).
 */
final class ExpertiseTest extends TestCase
{
    public function testARequestIsAcceptedOnceAndLateIsDeduced(): void
    {
        $request = self::request();
        self::assertFalse($request->isLateAt(new \DateTimeImmutable('2027-01-31')));
        self::assertTrue($request->isLateAt(new \DateTimeImmutable('2027-02-01')));
        $request->accept(MissionId::make('m'), new Text('Aucun guide existant'));
        self::assertSame(ExpertiseStatus::InProgress, $request->status());
        $request->deliver();
        $request->deliver();
        self::assertFalse($request->isLateAt(new \DateTimeImmutable('2030-01-01')), 'Delivered: nothing is late.');

        $this->expectException(InvalidExpertiseException::class);
        $request->accept(MissionId::make('m2'), new Text('Encore'));
    }

    public function testNothingIsDeliveredBeforeSomeoneAcceptsTheRequest(): void
    {
        $this->expectException(InvalidExpertiseException::class);
        self::request()->deliver();
    }

    public function testAWithdrawnRequestStopsTheWork(): void
    {
        $request = self::request();
        $request->accept(MissionId::make('m'), new Text('Aucun'));
        $request->withdraw();

        $this->expectException(InvalidExpertiseException::class);
        $request->requireRunning();
    }

    public function testADeliverableIsReviewedOnceByAnotherPerson(): void
    {
        $deliverable = new ExpertiseDeliverable(ExpertiseDeliverableId::make('d'), ExpertiseRequestId::make('r'), 1, new Text('Guide fictif'), new Text('SIM-REF-01 v1'), new Text('Exemple'), AccountId::make('lea'), new \DateTimeImmutable('2027-01-10'));
        try {
            $deliverable->validate(AccountId::make('lea'), null, new \DateTimeImmutable('2027-01-11'));
            self::fail('The author reviewed their own work.');
        } catch (ActionNotAllowedException) {
        }
        $deliverable->validate(AccountId::make('chloe'), null, new \DateTimeImmutable('2027-01-11'));
        self::assertSame(DeliverableStatus::Validated, $deliverable->status());

        $this->expectException(InvalidExpertiseException::class);
        $deliverable->requestChanges(AccountId::make('chloe'), new Text('Trop tard'), new \DateTimeImmutable('2027-01-12'));
    }

    private static function request(): ExpertiseRequest
    {
        return new ExpertiseRequest(ExpertiseRequestId::make('r'), OrganisationId::make('o'), StructureId::make('fr'), false, new Label('Guide'), new Text('Fictif'), DeliverableKind::Guide, null, null, null, new Day('2027-01-31'), AccountId::make('olga'), new \DateTimeImmutable('2026-12-23'));
    }
}
