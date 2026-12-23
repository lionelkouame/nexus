<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Watch;

use App\Application\UseCase\Watch\DecideSource\DecideSourceRequest;
use App\Application\UseCase\Watch\DecideSource\DecideSourceUseCase;
use App\Application\UseCase\Watch\RecordSourceCheck\RecordSourceCheckRequest;
use App\Application\UseCase\Watch\RecordSourceCheck\RecordSourceCheckUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Records a check of a source, or the decision to authorise or withdraw it.
 */
#[IsGranted('ROLE_USER')]
final class ActOnSourceController extends AbstractController
{
    public function __construct(
        private readonly DecideSourceUseCase $decide,
        private readonly RecordSourceCheckUseCase $check,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/veille/{id}/action', name: 'source_action', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        if ($this->isCsrfTokenValid('source-'.$id, $request->request->getString('_token'))) {
            $action = $request->request->getString('action');
            $note = $request->request->getString('note');
            try {
                if (\in_array($action, ['unchanged', 'unreachable'], true)) {
                    $this->check->execute(new RecordSourceCheckRequest($this->currentUser->id(), $id, 'unchanged' === $action, $note));
                } else {
                    $this->decide->execute(new DecideSourceRequest($this->currentUser->id(), $id, $action, $note));
                }
                $this->addFlash('success', 'watch.done.'.$action);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('source_show', ['id' => $id]);
    }
}
