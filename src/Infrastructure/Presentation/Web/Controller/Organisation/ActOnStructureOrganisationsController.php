<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Organisation;

use App\Application\UseCase\Organisation\AddEligibilityCriterion\AddEligibilityCriterionRequest;
use App\Application\UseCase\Organisation\AddEligibilityCriterion\AddEligibilityCriterionUseCase;
use App\Application\UseCase\Organisation\RegisterOrganisation\RegisterOrganisationRequest;
use App\Application\UseCase\Organisation\RegisterOrganisation\RegisterOrganisationUseCase;
use App\Application\UseCase\Organisation\RetireEligibilityCriterion\RetireEligibilityCriterionRequest;
use App\Application\UseCase\Organisation\RetireEligibilityCriterion\RetireEligibilityCriterionUseCase;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\InvalidValueException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Registers an organisation, sets an eligibility criterion or stops using one.
 */
#[IsGranted('ROLE_USER')]
final class ActOnStructureOrganisationsController extends AbstractController
{
    public function __construct(
        private readonly RegisterOrganisationUseCase $register,
        private readonly AddEligibilityCriterionUseCase $addCriterion,
        private readonly RetireEligibilityCriterionUseCase $retireCriterion,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/structures/{id}/organisations/action', name: 'structure_organisations_action', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        $action = $post->getString('action');
        if ($this->isCsrfTokenValid('organisations-'.$id, $post->getString('_token'))) {
            $actor = $this->currentUser->id();
            try {
                match ($action) {
                    'register' => $this->register->execute(new RegisterOrganisationRequest($actor, $id, $post->getString('name'), $post->getString('legal_identifier'), $post->getBoolean('fictitious'))),
                    'add_criterion' => $this->addCriterion->execute(new AddEligibilityCriterionRequest($actor, $id, $post->getString('label'))),
                    'retire_criterion' => $this->retireCriterion->execute(new RetireEligibilityCriterionRequest($actor, $post->getString('criterion'))),
                    default => throw new InvalidValueException('Unknown action.'),
                };
                $this->addFlash('success', 'organisation.done.'.$action);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('structure_organisations', ['id' => $id]);
    }
}
