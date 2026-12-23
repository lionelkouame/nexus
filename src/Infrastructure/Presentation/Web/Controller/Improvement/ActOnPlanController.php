<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Improvement;

use App\Application\UseCase\Improvement\AddActionProof\AddActionProofRequest;
use App\Application\UseCase\Improvement\AddActionProof\AddActionProofUseCase;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionRequest;
use App\Application\UseCase\Improvement\AdvancePlanAction\AdvancePlanActionUseCase;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionRequest;
use App\Application\UseCase\Improvement\DecidePlanSuggestion\DecidePlanSuggestionUseCase;
use App\Application\UseCase\Improvement\RecordPlanReview\RecordPlanReviewRequest;
use App\Application\UseCase\Improvement\RecordPlanReview\RecordPlanReviewUseCase;
use App\Application\UseCase\Improvement\ReexamineSuggestion\ReexamineSuggestionRequest;
use App\Application\UseCase\Improvement\ReexamineSuggestion\ReexamineSuggestionUseCase;
use App\Application\UseCase\Improvement\SchedulePlanReview\SchedulePlanReviewRequest;
use App\Application\UseCase\Improvement\SchedulePlanReview\SchedulePlanReviewUseCase;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\InvalidValueException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Decides on a suggestion, moves an action forward, adds a proof to it, or plans and notes a review.
 */
#[IsGranted('ROLE_USER')]
final class ActOnPlanController extends AbstractController
{
    public function __construct(
        private readonly DecidePlanSuggestionUseCase $decide,
        private readonly AdvancePlanActionUseCase $advance,
        private readonly AddActionProofUseCase $addProof,
        private readonly ReexamineSuggestionUseCase $reexamine,
        private readonly SchedulePlanReviewUseCase $scheduleReview,
        private readonly RecordPlanReviewUseCase $recordReview,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/espace/plan/{subject}/action', name: 'improvement_plan_action', methods: ['POST'])]
    public function __invoke(string $id, string $subject, Request $request): RedirectResponse
    {
        $post = $request->request;
        $action = $post->getString('action');
        if ($this->isCsrfTokenValid('plan-'.$subject, $post->getString('_token'))) {
            $actor = $this->currentUser->id();
            try {
                match ($action) {
                    'consult', 'accept', 'postpone', 'refuse', 'withdraw' => $this->decide->execute(new DecidePlanSuggestionRequest($actor, $subject, $action, $post->getString('reason'), $post->getString('review_on'), $post->getString('responsible'), $post->getString('due_on'), $post->getString('expected_proof'), $post->getString('related_item'))),
                    'start', 'declare', 'verify', 'close', 'reopen', 'reschedule', 'reassign' => $this->advance->execute(new AdvancePlanActionRequest($actor, $subject, $action, $post->getString('reason'), $post->getString('due_on'), $post->getString('responsible'))),
                    'reexamine_keep', 'reexamine_postpone', 'reexamine_reopen', 'reexamine_replace' => $this->reexamine->execute(new ReexamineSuggestionRequest($actor, $subject, $post->getString('change_id'), $post->getString('evolution'), substr($action, 10), $post->getString('reason'), $post->getString('review_on'))),
                    'schedule_review' => $this->scheduleReview->execute(new SchedulePlanReviewRequest($actor, $id, $post->getString('kind'), $post->getString('item'), $post->getString('next_review_on'), $post->getString('last_reviewed_on'))),
                    'record_review' => $this->recordReview->execute(new RecordPlanReviewRequest($actor, $subject, $post->getString('outcome'), $post->getString('follow_up'), $post->getString('next_review_on'))),
                    'add_proof' => $this->addProof->execute(new AddActionProofRequest($actor, $subject, $post->getString('proof'))),
                    default => throw new InvalidValueException('Unknown action.'),
                };
                $this->addFlash('success', 'improvement.done.'.$action);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('improvement_plan', ['id' => $id]);
    }
}
