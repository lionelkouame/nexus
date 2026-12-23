<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Expertise;

use App\Application\UseCase\Expertise\GetExpertiseRequest\GetExpertiseRequestRequest;
use App\Application\UseCase\Expertise\GetExpertiseRequest\GetExpertiseRequestUseCase;
use App\Application\UseCase\Project\ListProjects\ListProjectsRequest;
use App\Application\UseCase\Project\ListProjects\ListProjectsUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * One request for expertise, as its reader may see it.
 */
#[IsGranted('ROLE_USER')]
final class ShowExpertiseController extends AbstractController
{
    public function __construct(
        private readonly GetExpertiseRequestUseCase $get,
        private readonly ListProjectsUseCase $listProjects,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/expertises/{id}', name: 'expertise_show', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        $expertise = $this->get->execute(new GetExpertiseRequestRequest($this->currentUser->id(), $id))->readModel;

        return $this->render('expertise/show.html.twig', [
            'expertise' => $expertise,
            'projects' => $expertise->coordinates && 'submitted' === $expertise->status ? $this->listProjects->execute(new ListProjectsRequest($this->currentUser->id(), $expertise->structureId))->readModel->projects : [],
        ]);
    }
}
