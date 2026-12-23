<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Organisation;

use App\Application\UseCase\Organisation\GetOrganisation\GetOrganisationRequest;
use App\Application\UseCase\Organisation\GetOrganisation\GetOrganisationUseCase;
use App\Domain\ValueObject\Improvement\SuggestionFinding;
use App\Domain\ValueObject\Improvement\SuggestionNature;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The administrative record of an organisation, for the association.
 */
#[IsGranted('ROLE_USER')]
final class ShowOrganisationController extends AbstractController
{
    public function __construct(
        private readonly GetOrganisationUseCase $get,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}', name: 'organisation_show', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        return $this->render('organisation/show.html.twig', [
            'organisation' => $this->get->execute(new GetOrganisationRequest($this->currentUser->id(), $id))->readModel,
            'natures' => array_column(SuggestionNature::cases(), 'value'),
            'findings' => array_column(SuggestionFinding::cases(), 'value'),
        ]);
    }
}
