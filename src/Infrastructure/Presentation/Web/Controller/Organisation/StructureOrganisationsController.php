<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Organisation;

use App\Application\UseCase\Organisation\ListStructureOrganisations\ListStructureOrganisationsRequest;
use App\Application\UseCase\Organisation\ListStructureOrganisations\ListStructureOrganisationsUseCase;
use App\Application\UseCase\Structure\GetStructure\GetStructureRequest;
use App\Application\UseCase\Structure\GetStructure\GetStructureUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The organisations attached to a structure, their registration and the eligibility criteria.
 */
#[IsGranted('ROLE_USER')]
final class StructureOrganisationsController extends AbstractController
{
    public function __construct(
        private readonly GetStructureUseCase $getStructure,
        private readonly ListStructureOrganisationsUseCase $list,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/structures/{id}/organisations', name: 'structure_organisations', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        $list = $this->list->execute(new ListStructureOrganisationsRequest($this->currentUser->id(), $id));

        return $this->render('organisation/list.html.twig', [
            'structure' => $this->getStructure->execute(new GetStructureRequest($id))->readModel,
            'organisations' => $list->readModel,
            'criteria' => $list->criteria,
            'administers' => $list->administers,
            'decides' => $list->decides,
        ]);
    }
}
