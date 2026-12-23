<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Improvement;

use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionRequest;
use App\Application\UseCase\Improvement\SubmitSuggestion\SubmitSuggestionUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Adds a suggestion to a plan, from the space of the organisation or from its record.
 */
#[IsGranted('ROLE_USER')]
final class SubmitSuggestionController extends AbstractController
{
    public function __construct(
        private readonly SubmitSuggestionUseCase $submit,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/suggestions', name: 'suggestion_submit', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        $page = 'organisation_show' === $post->getString('from') ? 'organisation_show' : 'improvement_plan';
        if ($this->isCsrfTokenValid('suggestion-'.$id, $post->getString('_token'))) {
            try {
                $this->submit->execute(new SubmitSuggestionRequest($this->currentUser->id(), $id, $post->getString('title'), $post->getString('content'), $post->getString('nature'), $post->getString('finding'), $post->getString('reference_id'), $post->getString('source'), null, $post->getString('applicability'), $post->getString('limits'), $post->getString('justification')));
                $this->addFlash('success', 'organisation_show' === $page ? 'improvement.done.sent' : 'improvement.done.noted');
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute($page, ['id' => $id]);
    }
}
