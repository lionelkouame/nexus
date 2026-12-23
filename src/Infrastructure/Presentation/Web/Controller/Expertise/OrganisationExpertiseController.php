<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Expertise;

use App\Application\UseCase\Expertise\ListOrganisationExpertise\ListOrganisationExpertiseRequest;
use App\Application\UseCase\Expertise\ListOrganisationExpertise\ListOrganisationExpertiseUseCase;
use App\Application\UseCase\Expertise\SubmitExpertiseRequest\SubmitExpertiseRequestRequest;
use App\Application\UseCase\Expertise\SubmitExpertiseRequest\SubmitExpertiseRequestUseCase;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanRequest;
use App\Application\UseCase\Improvement\GetImprovementPlan\GetImprovementPlanUseCase;
use App\Application\UseCase\Skill\ListSkills\ListSkillsRequest;
use App\Application\UseCase\Skill\ListSkills\ListSkillsUseCase;
use App\Domain\Exception\InvalidDataException;
use App\Domain\Exception\Skill\SkillNotFoundException;
use App\Domain\ValueObject\Expertise\DeliverableKind;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The requests for expertise of an organisation, and a new one.
 */
#[IsGranted('ROLE_USER')]
final class OrganisationExpertiseController extends AbstractController
{
    public function __construct(
        private readonly ListOrganisationExpertiseUseCase $list,
        private readonly GetImprovementPlanUseCase $getPlan,
        private readonly ListSkillsUseCase $listSkills,
        private readonly SubmitExpertiseRequestUseCase $submit,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/espace/expertise', name: 'organisation_expertise', methods: ['GET', 'POST'])]
    public function __invoke(string $id, Request $request): Response
    {
        $post = $request->request;
        if ($request->isMethod('POST') && $this->isCsrfTokenValid('expertise-'.$id, $post->getString('_token'))) {
            try {
                $created = $this->submit->execute(new SubmitExpertiseRequestRequest($this->currentUser->id(), $id, $post->getString('subject'), $post->getString('scope'), $post->getString('deliverable'), $post->getString('wished_on'), $post->getString('skill'), $post->getString('reference_id'), $post->getString('source'), $post->getBoolean('share_name')))->readModel;
                $this->addFlash('success', 'expertise.done.submitted');

                return $this->redirectToRoute('expertise_show', ['id' => $created->id]);
            } catch (InvalidDataException|SkillNotFoundException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }

            return $this->redirectToRoute('organisation_expertise', ['id' => $id]);
        }
        $requests = $this->list->execute(new ListOrganisationExpertiseRequest($this->currentUser->id(), $id))->readModel;

        return $this->render('expertise/organisation.html.twig', [
            'requests' => $requests,
            'plan' => $this->getPlan->execute(new GetImprovementPlanRequest($this->currentUser->id(), $id))->readModel,
            'skills' => $this->listSkills->execute(new ListSkillsRequest())->readModel,
            'kinds' => array_column(DeliverableKind::cases(), 'value'),
        ]);
    }
}
