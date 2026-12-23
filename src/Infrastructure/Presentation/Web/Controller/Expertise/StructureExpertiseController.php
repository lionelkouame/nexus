<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Expertise;

use App\Application\UseCase\Expertise\ListStructureExpertise\ListStructureExpertiseRequest;
use App\Application\UseCase\Expertise\ListStructureExpertise\ListStructureExpertiseUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The requests for expertise an association received.
 */
#[IsGranted('ROLE_USER')]
final class StructureExpertiseController extends AbstractController
{
    public function __construct(
        private readonly ListStructureExpertiseUseCase $list,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/structures/{id}/expertises', name: 'structure_expertise', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        return $this->render('expertise/structure.html.twig', ['requests' => $this->list->execute(new ListStructureExpertiseRequest($this->currentUser->id(), $id))->readModel]);
    }
}
