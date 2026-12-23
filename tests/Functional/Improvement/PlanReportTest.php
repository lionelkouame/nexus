<?php

declare(strict_types=1);

namespace App\Tests\Functional\Improvement;

use App\Application\UseCase\Improvement\AddActionProof\AddActionProofRequest;
use App\Application\UseCase\Improvement\AddActionProof\AddActionProofUseCase;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionRequest;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionUseCase;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionRequest;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionUseCase;
use App\Application\UseCase\Improvement\GetPlanReport\GetPlanReportRequest;
use App\Application\UseCase\Improvement\GetPlanReport\GetPlanReportUseCase;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionRequest;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionUseCase;
use App\Domain\Entity\PlanAction;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\ReadModel\Improvement\PlanReport;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\AccountFactory;
use App\Tests\Support\OrganisationFactory;
use App\Tests\Support\StructureFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;

/**
 * The acceptance case of LOT 04, § 8: four accepted actions, then the first one reopened the day
 * after. Fictitious data only.
 */
final class PlanReportTest extends KernelTestCase
{
    use DatabaseResetTrait;

    private const string START = '2026-12-12';

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    public function testTheRatesFollowTheReopeningAndThePastStaysTheSame(): void
    {
        self::bootKernel();
        $this->on('2026-12-01');
        $accounts = $this->service(AccountFactory::class);
        $organisations = $this->service(OrganisationFactory::class);
        $olga = $accounts->create('olga@adess.test', 'Olga');
        $omar = $accounts->create('omar@adess.test', 'Omar');
        $alpha = $organisations->admitted($this->service(StructureFactory::class)->network()['france'], 'olga@adess.test');
        $access = $organisations->access($alpha, 'omar@adess.test');

        $empty = $this->report($olga, $alpha, '2026-12-01');
        self::assertSame([0, null, null], [$empty->measures->retained, $empty->measures->doneRate, $empty->measures->verifiedRate]);

        $accept = function (string $title, string $dueOn) use ($olga, $alpha, $access): string {
            $suggestion = $this->service(SubmitSuggestionUseCase::class)->execute(new SubmitSuggestionRequest($olga, $alpha, $title, 'Fictif', 'voluntary_orientation', 'missing'))->readModel->id;
            $this->service(DecidePlanSuggestionUseCase::class)->execute(new DecidePlanSuggestionRequest($olga, $suggestion, 'accept', responsible: $access, dueOn: $dueOn, expectedProof: 'Preuve fictive'));
            $actions = $this->service(ImprovementPlanRepositoryInterface::class)->actionsOf(OrganisationId::make($alpha));

            return array_find($actions, static fn (PlanAction $action): bool => $action->title()->value() === $title)?->id()->value() ?? '';
        };
        $advance = fn (string $actor, string $action, string $step, ?string $reason = null): object => $this->service(AdvancePlanActionUseCase::class)->execute(new AdvancePlanActionRequest($actor, $action, $step, $reason));
        $continuity = $accept('B1 Plan de continuité', '2026-12-31');
        $contacts = $accept('B2 Contacts', '2026-12-31');
        $accept('B3 Exercice', '2026-12-19');
        $accept('B4 Coordination', '2026-12-11');
        $this->service(SubmitSuggestionUseCase::class)->execute(new SubmitSuggestionRequest($olga, $alpha, 'Suggestion distincte', 'Fictif', 'voluntary_orientation', 'missing'));
        $this->on('2026-12-05');
        foreach ([$continuity, $contacts] as $action) {
            $advance($omar, $action, 'declare');
        }
        $this->service(AddActionProofUseCase::class)->execute(new AddActionProofRequest($omar, $continuity, 'Plan fictif v1'));
        $advance($olga, $continuity, 'verify');

        $this->on(self::START);
        $first = $this->report($olga, $alpha, self::START);
        self::assertSame([4, 50.0, 25.0], [$first->measures->retained, $first->measures->doneRate, $first->measures->verifiedRate]);
        self::assertSame([1, 1, 1, 1, 1], [$first->measures->verified, $first->measures->declared, $first->measures->openOnTime, $first->measures->openLate, $first->undecided]);

        $this->on('2026-12-13');
        $advance($olga, $continuity, 'reopen', 'SIM-REF-01 v2');
        $second = $this->report($olga, $alpha, '2026-12-13');
        self::assertSame([4, 25.0, 0.0], [$second->measures->retained, $second->measures->doneRate, $second->measures->verifiedRate]);
        self::assertSame([50.0, 25.0], [$second->before->doneRate, $second->before->verifiedRate], 'The former day is worked out the same way.');
        self::assertSame(['action_reopened' => 1], $second->decided);
        self::assertSame(1, array_column($second->actions, 'proofs', 'title')['B1 Plan de continuité'], 'The former proof is kept.');
        self::assertSame([4, 50.0, 25.0], [$this->report($olga, $alpha, self::START)->measures->retained, $this->report($olga, $alpha, self::START)->measures->doneRate, $this->report($olga, $alpha, self::START)->measures->verifiedRate]);

        $advance($olga, $contacts, 'close');
        $advance($olga, $continuity, 'close', 'Sans objet');
        $third = $this->report($olga, $alpha, '2026-12-13');
        self::assertSame([3, 1, 33.3], [$third->measures->retained, $third->measures->abandoned, $third->measures->doneRate], 'Closed once done still counts; given up does not.');
    }

    private function report(string $actor, string $organisation, string $day): PlanReport
    {
        return $this->service(GetPlanReportUseCase::class)->execute(new GetPlanReportRequest($actor, $organisation, $day, $day))->readModel;
    }

    private function on(string $day): void
    {
        Clock::set(new MockClock($day.' 12:00:00 UTC'));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private function service(string $class): object
    {
        $service = self::getContainer()->get($class);
        \assert($service instanceof $class);

        return $service;
    }
}
