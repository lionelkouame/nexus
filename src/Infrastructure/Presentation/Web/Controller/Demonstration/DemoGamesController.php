<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Demonstration;

use App\Application\UseCase\Demonstration\CreateDemoGame\CreateDemoGameRequest;
use App\Application\UseCase\Demonstration\CreateDemoGame\CreateDemoGameUseCase;
use App\Application\UseCase\Demonstration\ListDemoGames\ListDemoGamesRequest;
use App\Application\UseCase\Demonstration\ListDemoGames\ListDemoGamesUseCase;
use App\Application\UseCase\Habilitation\ListMyHabilitations\ListMyHabilitationsRequest;
use App\Application\UseCase\Habilitation\ListMyHabilitations\ListMyHabilitationsUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The demonstrations a person manages or is invited to, and a new one.
 */
#[IsGranted('ROLE_USER')]
final class DemoGamesController extends AbstractController
{
    public function __construct(
        private readonly ListDemoGamesUseCase $list,
        private readonly CreateDemoGameUseCase $create,
        private readonly ListMyHabilitationsUseCase $habilitations,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/demonstrations', name: 'demo_games', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        $actor = $this->currentUser->id();
        $post = $request->request;
        if ($request->isMethod('POST') && $this->isCsrfTokenValid('demo-games', $post->getString('_token'))) {
            try {
                $game = $this->create->execute(new CreateDemoGameRequest($actor, $post->getString('structure'), $post->getString('name'), $post->getString('reference_on')))->readModel;

                return $this->redirectToRoute('demo_game', ['id' => $game->id]);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }

            return $this->redirectToRoute('demo_games');
        }

        return $this->render('demonstration/list.html.twig', ['games' => $this->list->execute(new ListDemoGamesRequest($actor))->readModel, 'habilitations' => $this->habilitations->execute(new ListMyHabilitationsRequest($actor))->readModel]);
    }
}
