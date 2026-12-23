<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Demonstration;

use App\Application\UseCase\Demonstration\GetDemoGame\GetDemoGameRequest;
use App\Application\UseCase\Demonstration\GetDemoGame\GetDemoGameUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The board of a fictitious game.
 */
#[IsGranted('ROLE_USER')]
final class DemoGameController extends AbstractController
{
    public function __construct(
        private readonly GetDemoGameUseCase $get,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/demonstrations/{id}', name: 'demo_game', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        return $this->render('demonstration/show.html.twig', ['game' => $this->get->execute(new GetDemoGameRequest($this->currentUser->id(), $id))->readModel]);
    }
}
