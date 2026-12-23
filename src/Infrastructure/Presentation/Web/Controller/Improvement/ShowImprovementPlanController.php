<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Improvement;

use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanRequest;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanUseCase;
use App\Domain\ValueObject\Improvement\SuggestionFinding;
use App\Domain\ValueObject\Improvement\SuggestionNature;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The improvement plan of an organisation, in its private space.
 */
#[IsGranted('ROLE_USER')]
final class ShowImprovementPlanController extends AbstractController
{
    public function __construct(
        private readonly GetImprovementPlanUseCase $get,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/espace/plan', name: 'improvement_plan', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        return $this->render('improvement/plan.html.twig', [
            'plan' => $this->get->execute(new GetImprovementPlanRequest($this->currentUser->id(), $id))->readModel,
            'natures' => array_column(SuggestionNature::cases(), 'value'),
            'findings' => array_column(SuggestionFinding::cases(), 'value'),
        ]);
    }
}
