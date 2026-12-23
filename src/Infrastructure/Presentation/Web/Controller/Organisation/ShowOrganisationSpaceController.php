<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Organisation;

use App\Application\UseCase\Organisation\GetOrganisationSpace\GetOrganisationSpaceRequest;
use App\Application\UseCase\Organisation\GetOrganisationSpace\GetOrganisationSpaceUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The private space of an organisation, for the people who hold an access to it.
 */
#[IsGranted('ROLE_USER')]
final class ShowOrganisationSpaceController extends AbstractController
{
    public function __construct(
        private readonly GetOrganisationSpaceUseCase $get,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/espace', name: 'organisation_space', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        return $this->render('organisation/space.html.twig', ['space' => $this->get->execute(new GetOrganisationSpaceRequest($this->currentUser->id(), $id))->readModel]);
    }
}
