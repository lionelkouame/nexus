<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Demonstration;

use App\Application\UseCase\Demonstration\InviteDemoGuest\InviteDemoGuestRequest;
use App\Application\UseCase\Demonstration\InviteDemoGuest\InviteDemoGuestUseCase;
use App\Application\UseCase\Demonstration\PlayDemoGame\PlayDemoGameRequest;
use App\Application\UseCase\Demonstration\PlayDemoGame\PlayDemoGameUseCase;
use App\Application\UseCase\Demonstration\ResetDemoGame\ResetDemoGameRequest;
use App\Application\UseCase\Demonstration\ResetDemoGame\ResetDemoGameUseCase;
use App\Application\UseCase\Demonstration\RevokeDemoGuest\RevokeDemoGuestRequest;
use App\Application\UseCase\Demonstration\RevokeDemoGuest\RevokeDemoGuestUseCase;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\InvalidValueException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Plays, moves the time of the game, resets it, and opens or closes it to guests.
 */
#[IsGranted('ROLE_USER')]
final class ActOnDemoGameController extends AbstractController
{
    public function __construct(
        private readonly PlayDemoGameUseCase $play,
        private readonly ResetDemoGameUseCase $reset,
        private readonly InviteDemoGuestUseCase $invite,
        private readonly RevokeDemoGuestUseCase $revoke,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/demonstrations/{id}/action', name: 'demo_action', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        $action = $post->getString('action');
        if ($this->isCsrfTokenValid('demo-'.$id, $post->getString('_token'))) {
            $actor = $this->currentUser->id();
            try {
                match ($action) {
                    'advance' => $this->play->execute(new PlayDemoGameRequest($actor, $id, null, $post->getInt('days'))),
                    'play' => $this->play->execute(new PlayDemoGameRequest($actor, $id, $post->getString('move'))),
                    'reset' => $this->reset->execute(new ResetDemoGameRequest($actor, $id)),
                    'invite' => $this->invite->execute(new InviteDemoGuestRequest($actor, $id, $post->getString('email'), $post->getString('starts_on'), $post->getString('ends_on'))),
                    'revoke' => $this->revoke->execute(new RevokeDemoGuestRequest($actor, $post->getString('guest'))),
                    default => throw new InvalidValueException('Unknown action.'),
                };
                $this->addFlash('success', 'demo.done.'.$action);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('demo_game', ['id' => $id]);
    }
}
