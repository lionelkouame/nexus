<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Expertise;

use App\Application\UseCase\Expertise\DecideExpertiseRequest\DecideExpertiseRequestRequest;
use App\Application\UseCase\Expertise\DecideExpertiseRequest\DecideExpertiseRequestUseCase;
use App\Application\UseCase\Expertise\ReviewDeliverable\ReviewDeliverableRequest;
use App\Application\UseCase\Expertise\ReviewDeliverable\ReviewDeliverableUseCase;
use App\Application\UseCase\Expertise\SubmitDeliverable\SubmitDeliverableRequest;
use App\Application\UseCase\Expertise\SubmitDeliverable\SubmitDeliverableUseCase;
use App\Application\UseCase\Mission\AssignVolunteer\AssignVolunteerRequest;
use App\Application\UseCase\Mission\AssignVolunteer\AssignVolunteerUseCase;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\InvalidValueException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Decides on a request, submits a version of its deliverable or reviews one.
 */
#[IsGranted('ROLE_USER')]
final class ActOnExpertiseController extends AbstractController
{
    public function __construct(
        private readonly DecideExpertiseRequestUseCase $decide,
        private readonly SubmitDeliverableUseCase $submit,
        private readonly ReviewDeliverableUseCase $review,
        private readonly AssignVolunteerUseCase $assign,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/expertises/{id}/action', name: 'expertise_action', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        $action = $post->getString('action');
        if ($this->isCsrfTokenValid('expertise-'.$id, $post->getString('_token'))) {
            $actor = $this->currentUser->id();
            try {
                match ($action) {
                    'accept', 'decline', 'unavailable', 'withdraw' => $this->decide->execute(new DecideExpertiseRequestRequest($actor, $id, $action, $post->getString('answer'), $post->getString('project'), $post->getString('due_on'), $post->getString('existing_work'))),
                    'deliver' => $this->submit->execute(new SubmitDeliverableRequest($actor, $id, $post->getString('content'), $post->getString('sources'), $post->getString('limits'))),
                    'validate', 'request_changes' => $this->review->execute(new ReviewDeliverableRequest($actor, $post->getString('version'), $action, $post->getString('note'))),
                    'assign' => $this->assign->execute(new AssignVolunteerRequest($actor, $post->getString('mission'), $post->getString('account'))),
                    default => throw new InvalidValueException('Unknown action.'),
                };
                $this->addFlash('success', 'expertise.done.'.$action);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('expertise_show', ['id' => $id]);
    }
}
