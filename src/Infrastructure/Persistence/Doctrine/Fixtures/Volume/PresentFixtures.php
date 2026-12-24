<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Demonstration\CreateDemoGame\CreateDemoGameRequest;
use App\Application\UseCase\Demonstration\CreateDemoGame\CreateDemoGameUseCase;
use App\Application\UseCase\Demonstration\InviteDemoGuest\InviteDemoGuestRequest;
use App\Application\UseCase\Demonstration\InviteDemoGuest\InviteDemoGuestUseCase;
use App\Application\UseCase\Demonstration\PlayDemoGame\PlayDemoGameRequest;
use App\Application\UseCase\Demonstration\PlayDemoGame\PlayDemoGameUseCase;
use App\Application\UseCase\Demonstration\RevokeDemoGuest\RevokeDemoGuestRequest;
use App\Application\UseCase\Demonstration\RevokeDemoGuest\RevokeDemoGuestUseCase;
use App\Application\UseCase\Improvement\RemindImprovementPlans\RemindImprovementPlansRequest;
use App\Application\UseCase\Improvement\RemindImprovementPlans\RemindImprovementPlansUseCase;
use App\Application\UseCase\Mission\RemindDueMissions\RemindDueMissionsRequest;
use App\Application\UseCase\Mission\RemindDueMissions\RemindDueMissionsUseCase;
use App\Domain\Exception\DomainException;
use App\Domain\Port\Repository\NotificationRepositoryInterface;
use App\Domain\ReadModel\Demonstration\DemoGuestDetails;
use App\Domain\ValueObject\Account\AccountId;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, last part: demonstration games at several steps with their guests, the reminders of
 * the day, and older notifications already read by most people.
 */
final class PresentFixtures extends Fixture implements DependentFixtureInterface
{
    /** Notifications received since are left unread. */
    private const int UNREAD_DAYS = 9;

    /**
     * Structure, name, day of creation, day of the scenario, moves and days that go by.
     *
     * @var list<array{string, string, int, int, list<string|int>}>
     */
    private const array GAMES = [
        ['ADESS-FR', 'Partie vierge, à jouer', -1, 0, []],
        ['ADESS-FR', 'Réunion d\'information de l\'automne', -70, -70, ['declare_b3', 7, 'validate_reference', 'reopen_b1', 8, 'redeclare_b1', 'accept_suggestion', 15, 'verify_b2', 'declare_b4']],
        ['ADESS-FR', 'Atelier des bénévoles', -20, -20, ['validate_reference', 10, 'keep_b1', 'postpone_b4', 'postpone_suggestion']],
        ['ADESS-FR', 'Une année qui passe sans décision', -15, -15, [60, 60, 60, 60, 60, 60]],
        ['ADESS-BE', 'Présentation au comité', -30, -30, [15, 'refuse_suggestion', 'ask_help', 'verify_b2']],
        ['ADESS-BE', 'Partie de l\'équipe flamande', -5, -5, ['validate_reference', 'reopen_b1', 30]],
        ['ADESS-CI', 'Démonstration aux relais de quartier', -12, -12, ['ask_help', 20, 'accept_suggestion', 'declare_b3']],
        ['ADESS-CA', 'Répétition avant la rencontre', -3, -3, ['declare_b4', 12]],
    ];

    public function __construct(
        private readonly Crew $crew,
        private readonly CreateDemoGameUseCase $createGame,
        private readonly PlayDemoGameUseCase $play,
        private readonly InviteDemoGuestUseCase $invite,
        private readonly RevokeDemoGuestUseCase $revoke,
        private readonly NotificationRepositoryInterface $notifications,
        private readonly RemindDueMissionsUseCase $remindMissions,
        private readonly RemindImprovementPlansUseCase $remindPlans,
    ) {}

    public function getDependencies(): array
    {
        return [ActivityFixtures::class, SitesFixtures::class, ImprovementFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        try {
            foreach (self::GAMES as $turn => [$code, $name, $day, $reference, $moves]) {
                $this->game($this->crew->coordinator($code, $turn), $code, $name, $day, $reference, $moves);
            }
        } finally {
            DemoClock::back();
        }
        $manager->clear();
        $this->remindMissions->execute(new RemindDueMissionsRequest(7));
        $this->remindPlans->execute(new RemindImprovementPlansRequest());
        $manager->clear();
        $this->readNotifications($manager);
    }

    /**
     * @param list<string|int> $moves
     *
     * @throws DomainException
     */
    private function game(string $coordinator, string $code, string $name, int $day, int $reference, array $moves): void
    {
        DemoClock::travel($day, '09:30');
        $game = $this->createGame->execute(new CreateDemoGameRequest($coordinator, $this->crew->structure($code), $name, DemoDirectory::day($reference)))->readModel->id;
        foreach ($moves as $move) {
            $this->play->execute(\is_int($move) ? new PlayDemoGameRequest($coordinator, $game, days: $move) : new PlayDemoGameRequest($coordinator, $game, $move));
        }
        if ('ADESS-FR' !== $code) {
            return;
        }
        foreach ([[Registry::representative('phare'), 0, 60], [Registry::representative('serres'), 0, 3], [Registry::user('phare'), 5, 30]] as [$guest, $start, $end]) {
            $this->invite->execute(new InviteDemoGuestRequest($coordinator, $game, $guest, DemoDirectory::day($day + $start), DemoDirectory::day($day + $end)));
        }
        $last = $this->invite->execute(new InviteDemoGuestRequest($coordinator, $game, Registry::representative('halle-verte'), DemoDirectory::day($day), DemoDirectory::day($day + 30)))->readModel->guests;
        $revoked = array_find($last, static fn (DemoGuestDetails $guest): bool => 'Blandine Roux-Mercier' === $guest->name) ?? throw new \LogicException('The guest was just invited.');
        $this->revoke->execute(new RevokeDemoGuestRequest($coordinator, $revoked->id));
    }

    /**
     * Two people out of three read their notifications the evening they came.
     *
     * @throws DomainException
     */
    private function readNotifications(ObjectManager $manager): void
    {
        $limit = new \DateTimeImmutable(\sprintf('-%d days', self::UNREAD_DAYS));
        foreach (Cast::codes() as $code) {
            $manager->clear();
            $people = [...Cast::members($code), ...('ADESS-FR' === $code ? [DemoDirectory::ADMIN, DemoDirectory::COORDINATOR, DemoDirectory::STRUCTURE_ADMIN, DemoDirectory::VOLUNTEER] : [])];
            foreach ($people as $index => $email) {
                if (2 === $index % 3) {
                    continue;
                }
                foreach ($this->notifications->unreadOf(AccountId::make($this->crew->id($email))) as $notification) {
                    if ($notification->createdAt() < $limit) {
                        $notification->markRead($notification->createdAt()->modify('+3 hours'));
                        $this->notifications->save($notification);
                    }
                }
            }
        }
    }
}
