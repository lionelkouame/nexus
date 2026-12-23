<?php

declare(strict_types=1);

namespace App\Tests\Functional\Scheduled;

use App\Domain\Entity\ExpertiseRequest;
use App\Domain\Entity\Mission;
use App\Domain\Entity\Notification;
use App\Domain\Entity\Participation;
use App\Domain\Entity\Project;
use App\Domain\Port\Repository\ExpertiseRepositoryInterface;
use App\Domain\Port\Repository\MissionRepositoryInterface;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\Port\Repository\ProjectRepositoryInterface;
use App\Domain\ValueObject\Account\AccountId;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Domain\ValueObject\Expertise\ExpertiseRequestId;
use App\Domain\ValueObject\Mission\MissionId;
use App\Domain\ValueObject\Mission\ParticipationId;
use App\Domain\ValueObject\Notification\NotificationId;
use App\Domain\ValueObject\Notification\NotificationType;
use App\Domain\ValueObject\Organisation\OrganisationId;
use App\Domain\ValueObject\Project\ProjectId;
use App\Domain\ValueObject\Shared\Day;
use App\Domain\ValueObject\Shared\Label;
use App\Domain\ValueObject\Shared\SlugList;
use App\Domain\ValueObject\Shared\Text;
use App\Domain\ValueObject\Structure\StructureId;
use App\Tests\Api\DatabaseResetTrait;
use App\Tests\Support\AccountFactory;
use App\Tests\Support\StructureFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class ScheduledCommandsTest extends KernelTestCase
{
    use DatabaseResetTrait;

    protected function tearDown(): void
    {
        Clock::set(new \Symfony\Component\Clock\NativeClock());
        parent::tearDown();
    }

    public function testDigestsAreSentWhenDueAndOutsideQuietHours(): void
    {
        self::bootKernel();
        Clock::set(new MockClock('2026-12-01 08:00:00 UTC'));
        $lea = $this->accounts()->create('lea@adess.test', 'Léa');
        $this->accounts()->create('marc@adess.test', 'Marc');
        $this->notify($lea, 'Accueil');

        self::assertStringContainsString('1 digest(s) sent.', $this->display('app:notifications:send-digests'));
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertNotNull($email);
        self::assertEmailHtmlBodyContains($email, 'Accueil');
        self::assertEmailAddressContains($email, 'to', 'lea@adess.test');

        self::assertStringContainsString('0 digest(s) sent.', $this->display('app:notifications:send-digests'));
    }

    public function testVolunteersAreRemindedOnceOfMissionsDueSoon(): void
    {
        self::bootKernel();
        Clock::set(new MockClock('2026-12-01 07:00:00 UTC'));
        $network = $this->structures()->network();
        $lea = $this->accounts()->create('lea@adess.test', 'Léa');
        $this->mission($network['france'], 'Poste de secours', '2026-12-02', $lea);
        $this->mission($network['france'], 'Plus tard', '2026-12-20', $lea);

        self::assertStringContainsString('1 reminder(s) sent.', $this->display('app:missions:remind-due'));
        self::assertStringContainsString('0 reminder(s) sent.', $this->display('app:missions:remind-due'));
        $notifications = self::getContainer()->get(NotificationRepositoryInterface::class);
        $mine = $notifications->ofAccount(AccountId::make($lea));
        self::assertCount(1, $mine);
        self::assertSame(NotificationType::MissionDueSoon, $mine[0]->type());
        self::assertSame('Poste de secours', $mine[0]->subject());
    }

    public function testAMissionOfExpertiseIsNoLongerRemindedOnceTheRequestIsWithdrawn(): void
    {
        self::bootKernel();
        Clock::set(new MockClock('2026-12-01 07:00:00 UTC'));
        $network = $this->structures()->network();
        $lea = $this->accounts()->create('lea@adess.test', 'Léa');
        $this->mission($network['france'], 'Guide fictif', '2026-12-02', $lea);
        $missions = self::getContainer()->get(MissionRepositoryInterface::class)->dueBetween(new Day('2026-12-02'), new Day('2026-12-02'));
        $request = new ExpertiseRequest(ExpertiseRequestId::make(Uuid::v7()->toRfc4122()), OrganisationId::make(Uuid::v7()->toRfc4122()), StructureId::make($network['france']), false, new Label('Guide fictif'), new Text('Fictif'), DeliverableKind::Guide, null, null, null, new Day('2026-12-02'), AccountId::make($lea), new \DateTimeImmutable('2026-12-01'));
        $request->accept($missions[0]->id(), new Text('Aucun'));
        $request->withdraw();
        self::getContainer()->get(ExpertiseRepositoryInterface::class)->save($request);

        self::assertStringContainsString('0 reminder(s) sent.', $this->display('app:missions:remind-due'));
    }

    private function display(string $command): string
    {
        $result = self::runCommand($command);
        $this->assertCommandIsSuccessful($result);

        return $result->getDisplay();
    }

    private function notify(string $accountId, string $subject): void
    {
        $notifications = self::getContainer()->get(NotificationRepositoryInterface::class);
        $notifications->save(new Notification(NotificationId::make(Uuid::v7()->toRfc4122()), AccountId::make($accountId), NotificationType::MissionAssigned, $subject, new \DateTimeImmutable()));
    }

    private function mission(string $structureId, string $title, string $dueOn, string $volunteer): void
    {
        $projects = self::getContainer()->get(ProjectRepositoryInterface::class);
        $missions = self::getContainer()->get(MissionRepositoryInterface::class);
        $coordinator = AccountId::make($volunteer);
        $project = new Project(ProjectId::make(Uuid::v7()->toRfc4122()), StructureId::make($structureId), new Label('Projet'), new Text('Description'), new SlugList([]), $coordinator, new \DateTimeImmutable());
        $projects->save($project);
        $mission = new Mission(MissionId::make(Uuid::v7()->toRfc4122()), $project->id(), $project->structureId(), new Label($title), new Text('Description'), new Day($dueOn), null, $coordinator, new \DateTimeImmutable());
        $missions->save($mission);
        $missions->saveParticipation(Participation::assignDirectly(ParticipationId::make(Uuid::v7()->toRfc4122()), $mission->id(), AccountId::make($volunteer), $coordinator, new \DateTimeImmutable()));
    }

    private function accounts(): AccountFactory
    {
        $factory = self::getContainer()->get(AccountFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof AccountFactory);

        return $factory;
    }

    private function structures(): StructureFactory
    {
        $factory = self::getContainer()->get(StructureFactory::class); // @phpstan-ignore symfonyContainer.serviceNotFound
        \assert($factory instanceof StructureFactory);

        return $factory;
    }
}
