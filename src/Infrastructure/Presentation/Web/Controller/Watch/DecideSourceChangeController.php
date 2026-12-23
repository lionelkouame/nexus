<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Watch;

use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeRequest;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Validates, rejects, uses as the active reference or withdraws a change seen in a source.
 */
#[IsGranted('ROLE_USER')]
final class DecideSourceChangeController extends AbstractController
{
    public function __construct(
        private readonly DecideSourceChangeUseCase $decide,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/veille/{id}/evolutions/{changeId}/decision', name: 'source_change_decision', methods: ['POST'])]
    public function __invoke(string $id, string $changeId, Request $request): RedirectResponse
    {
        if ($this->isCsrfTokenValid('source-change-'.$changeId, $request->request->getString('_token'))) {
            $decision = $request->request->getString('decision');
            try {
                $this->decide->execute(new DecideSourceChangeRequest($this->currentUser->id(), $changeId, $decision, $request->request->getString('reason')));
                $this->addFlash('success', 'watch.done.change_'.$decision);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('source_show', ['id' => $id]);
    }
}
