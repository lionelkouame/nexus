<?php

declare(strict_types=1);

namespace App\Tests\Functional\Scheduled;

use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionRequest;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionUseCase;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionRequest;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionUseCase;
use App\Application\UseCase\Improvement\RecordPlanReview\RecordPlanReviewRequest;
use App\Application\UseCase\Improvement\RecordPlanReview\RecordPlanReviewUseCase;
use App\Application\UseCase\Improvement\ReexamineSuggestion\ReexamineSuggestionRequest;
use App\Application\UseCase\Improvement\ReexamineSuggestion\ReexamineSuggestionUseCase;
use App\Application\UseCase\Improvement\SchedulePlanReview\SchedulePlanReviewRequest;
use App\Application\UseCase\Improvement\SchedulePlanReview\SchedulePlanReviewUseCase;
use App\Domain\Entity\Notification;
use App\Domain\Entity\PlanAction;
use App\Domain\Entity\PlanSuggestion;
use App\Domain\Entity\SourceChange;
use App\Domain\Entity\WatchedSource;
use App\Domain\Port\Repository\ImprovementPlanRepositoryInterface;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\Port\Repository\OrganisationRepositoryInterface;
use App\Domain\Port\Repository\WatchedSourceRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Improvement\PlanActionId;
use App\Domain\ValueObject\Improvement\PlanSuggestionId;
use App\Domain\ValueObject\Improvement\PlanSuggestionStatus;
use App\Domain\ValueObject\Improvement\SuggestionBasis;
use App\Domain\ValueObject\Improvement\SuggestionFinding;
use App\Domain\ValueObject\Improvement\SuggestionNature;
use App\Domain\ValueObject\Improvement\SuggestionOrigin;
use App\Domain\ValueObject\Notification\NotificationType;
use App\Domain\ValueObject\Organisation\OrganisationAccessId;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Watch\ChangeDates;
use App\Domain\ValueObject\Watch\ChangeNature;
use App\Domain\ValueObject\Watch\CheckFrequency;
use App\Domain\ValueObject\Watch\SourceAddress;
use App\Domain\ValueObject\Watch\SourceChangeId;
use App\Domain\ValueObject\Watch\WatchedSourceId;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\AccountFactory;
use App\Tests\Support\OrganisationFactory;
use App\Tests\Support\StructureFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Uid\Uuid;

/**
 * The reminders of the improvement plans, day after day (issue #133, LOT 04 § 2). Olga represents
 * Alpha and Omar has an access to it. Fictitious data only.
 */
final class PlanRemindersTest extends KernelTestCase
{
    use DatabaseResetTrait;

    private string $alpha;
    private string $olga;
    private string $omar;
    private string $omarAccess;

    protected function setUp(): void
    {
        self::bootKernel();
        $structures = $this->service(StructureFactory::class);
        $accounts = $this->service(AccountFactory::class);
        $organisations = $this->service(OrganisationFactory::class);
        $france = $structures->network()['france'];
        $this->olga = $accounts->create('olga@adess.test', 'Olga');
        $this->omar = $accounts->create('omar@adess.test', 'Omar');
        $this->alpha = $organisations->admitted($france, 'olga@adess.test');
        $this->omarAccess = $organisations->access($this->alpha, 'omar@adess.test');
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
        parent::tearDown();
    }

    public function testASuggestionWithoutADecisionIsRemindedTwiceThenNoMoreOnceDecided(): void
    {
        $suggestion = $this->suggestion('Contenu privé fictif');
        self::assertSame([0, 1, 0, 0], [$this->remindOn(6), $this->remindOn(7), $this->remindOn(7), $this->remindOn(8)]);
        $first = $this->unread($this->olga);
        self::assertCount(1, $first);
        self::assertSame([NotificationType::PlanReminder, 'Alpha fictive'], [$first[0]->type(), $first[0]->subject()], 'The notification names the organisation, never the content.');
        self::assertSame(PlanSuggestionStatus::Received, $this->plans()->getSuggestion(PlanSuggestionId::make($suggestion))->status(), 'Sending is not consulting.');

        self::assertSame(1, $this->remindOn(15));
        self::assertCount(1, $this->unread($this->olga), 'The second reminder replaces the first one.');
        self::assertSame([], $this->unread($this->omar), 'A suggestion is for the representatives.');

        $this->service(DecidePlanSuggestionUseCase::class)->execute(new DecidePlanSuggestionRequest($this->olga, $suggestion, 'postpone', 'Budget fictif', self::day(40)));
        self::assertSame([], $this->unread($this->olga), 'Decided: nothing waits any more.');
        self::assertSame([0, 1, 0], [$this->remindOn(39), $this->remindOn(40), $this->remindOn(41)], 'The day set by the organisation is respected.');
        $this->service(DecidePlanSuggestionUseCase::class)->execute(new DecidePlanSuggestionRequest($this->olga, $suggestion, 'refuse', 'Hors périmètre'));
        self::assertSame([0, 0], [$this->remindOn(80), \count($this->unread($this->olga))]);
    }

    public function testRemindersAreGroupedAndGoToThePersonInCharge(): void
    {
        $action = $this->action('Contacts', 40);
        $this->action('Continuité', 40);
        self::assertSame([0, 1, 0, 1, 0, 1, 0], [$this->remindOn(9), $this->remindOn(10), $this->remindOn(11), $this->remindOn(33), $this->remindOn(40), $this->remindOn(41), $this->remindOn(42)]);
        self::assertSame([1, 0], [\count($this->unread($this->omar)), \count($this->unread($this->olga))]);

        $advance = $this->service(AdvancePlanActionUseCase::class);
        $advance->execute(new AdvancePlanActionRequest($this->omar, $action, 'declare'));
        self::assertCount(1, $this->unread($this->omar), 'The other action still waits.');
        $advance->execute(new AdvancePlanActionRequest($this->olga, $action, 'reopen', 'Fictif'));
        self::assertSame(1, $this->remindOn(43), 'Reopened and late: it is reminded again.');
        $advance->execute(new AdvancePlanActionRequest($this->olga, $action, 'reschedule', 'Fictif', self::day(80)));
        self::assertSame([0, 1], [$this->remindOn(44), $this->remindOn(50)], 'The new due date has its own reminders.');
    }

    public function testWithoutAnAccessNothingIsReceivedAnyMore(): void
    {
        $this->action('Contacts', 20);
        self::assertSame(1, $this->remindOn(0));
        self::assertCount(1, $this->unread($this->omar));
        $organisations = $this->service(OrganisationRepositoryInterface::class);
        $access = $organisations->getAccess(OrganisationAccessId::make($this->omarAccess));
        $access->revoke();
        $organisations->saveAccess($access);
        self::assertSame(1, $this->remindOn(1), 'The representative takes over.');
        self::assertSame([0, 1], [\count($this->unread($this->omar)), \count($this->unread($this->olga))]);

        $organisation = $organisations->get(OrganisationId::make($this->alpha));
        $organisation->suspend();
        $organisations->save($organisation);
        self::assertSame(0, $this->remindOn(15), 'A closed space reminds nobody.');
    }

    public function testAReviewIsRemindedUntilItIsRecorded(): void
    {
        $review = $this->service(SchedulePlanReviewUseCase::class)->execute(new SchedulePlanReviewRequest($this->olga, $this->alpha, 'exercise', 'Exercice fictif', self::day(31)))->readModel->id;
        self::assertSame([0, 1, 1, 1, 0], [$this->remindOn(0), $this->remindOn(1), $this->remindOn(24), $this->remindOn(32), $this->remindOn(33)]);
        $recorded = $this->service(RecordPlanReviewUseCase::class)->execute(new RecordPlanReviewRequest($this->olga, $review, 'Fait'))->readModel;
        self::assertSame(['due_early', 'due_near', 'overdue'], array_column($recorded->reminders, 'step'));
        self::assertSame([true, true, true], array_column($recorded->reminders, 'settled'));
        self::assertSame([0, 0], [$this->remindOn(60), \count($this->unread($this->olga))]);
    }

    public function testAnEvolutionOfTheReferenceIsReportedThenConfirmed(): void
    {
        $sources = $this->service(WatchedSourceRepositoryInterface::class);
        $france = $this->service(OrganisationRepositoryInterface::class)->get(OrganisationId::make($this->alpha))->structureId();
        $source = new WatchedSource(WatchedSourceId::make(Uuid::v7()->toRfc4122()), $france, new Label('Source fictive'), new Label('Organisme fictif'), new SourceAddress('https://source.example/'), new Label('France'), CheckFrequency::Monthly, AccountId::make($this->olga), new \DateTimeImmutable());
        $sources->save($source);
        [$first, $second] = array_map(fn (int $number): SourceChange => new SourceChange(SourceChangeId::make(Uuid::v7()->toRfc4122()), $source->id(), $number, ChangeNature::Publication, new Label('SIM-REF-01 v'.$number), new Text('Fictif'), null, new ChangeDates(), AccountId::make($this->olga), new \DateTimeImmutable(self::day(0).' 10:00')), [1, 2]);
        $first->validate();
        $first->activate(new \DateTimeImmutable());
        $sources->saveChange($first);
        $id = PlanSuggestionId::make(Uuid::v7()->toRfc4122());
        $suggestion = new PlanSuggestion($id, OrganisationId::make($this->alpha), SuggestionOrigin::Organisation, new Label('Continuité'), new Text('Fictif'), new SuggestionBasis(SuggestionNature::VoluntaryOrientation, SuggestionFinding::Missing, $first->reference(), sourceChangeId: $first->id()), AccountId::make($this->olga), new \DateTimeImmutable(self::day(0).' 10:00'));
        $suggestion->postpone(new Text('Fictif'), new Day(self::day(200)), new \DateTimeImmutable());
        $this->plans()->saveSuggestion($suggestion);

        self::assertSame(0, $this->remindOn(0));
        $sources->saveChange($second);
        self::assertSame([1, 0], [$this->remindOn(1), $this->remindOn(2)]);
        $second->validate();
        $second->activate(new \DateTimeImmutable());
        $first->replace();
        $sources->saveChange($first);
        $sources->saveChange($second);
        self::assertSame([1, 0], [$this->remindOn(3), $this->remindOn(4)]);
        $this->service(ReexamineSuggestionUseCase::class)->execute(new ReexamineSuggestionRequest($this->olga, $id->value(), $second->id()->value(), 'replaced', 'postpone', 'Fictif', self::day(20)));
        self::assertSame([], $this->unread($this->olga));
        self::assertSame([0, 1, 0], [$this->remindOn(19), $this->remindOn(20), $this->remindOn(21)]);
    }

    private function remindOn(int $day): int
    {
        Clock::set(new MockClock(self::day($day).' 07:00:00 UTC'));
        $result = self::runCommand('app:plans:remind');
        $this->assertCommandIsSuccessful($result);
        self::assertSame(1, preg_match('/(\d+) reminder/', $result->getDisplay(), $matches));

        return (int) $matches[1];
    }

    private function suggestion(string $title): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->plans()->saveSuggestion(new PlanSuggestion(PlanSuggestionId::make($id), OrganisationId::make($this->alpha), SuggestionOrigin::Association, new Label($title), new Text('Fictif'), new SuggestionBasis(SuggestionNature::VoluntaryOrientation, SuggestionFinding::Missing), AccountId::make($this->olga), new \DateTimeImmutable(self::day(0).' 10:00')));

        return $id;
    }

    private function action(string $title, int $dueIn): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->plans()->saveAction(new PlanAction(PlanActionId::make($id), OrganisationId::make($this->alpha), PlanSuggestionId::make(Uuid::v7()->toRfc4122()), new Label($title), AccountId::make($this->omar), new Day(self::day($dueIn)), new Label('Preuve'), null, AccountId::make($this->olga), new \DateTimeImmutable(self::day(0).' 10:00')));

        return $id;
    }

    /**
     * @return list<Notification>
     */
    private function unread(string $accountId): array
    {
        return $this->service(NotificationRepositoryInterface::class)->unreadOf(AccountId::make($accountId));
    }

    private function plans(): ImprovementPlanRepositoryInterface
    {
        return $this->service(ImprovementPlanRepositoryInterface::class);
    }

    private static function day(int $offset): string
    {
        return new \DateTimeImmutable('today')->modify(\sprintf('%+d days', $offset))->format('Y-m-d');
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
