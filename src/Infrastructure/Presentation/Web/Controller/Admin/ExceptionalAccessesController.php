<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Admin;

use App\Application\UseCase\ExceptionalAccess\DecideExceptionalAccess\DecideExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\DecideExceptionalAccess\DecideExceptionalAccessUseCase;
use App\Application\UseCase\ExceptionalAccess\ListExceptionalAccesses\ListExceptionalAccessesRequest;
use App\Application\UseCase\ExceptionalAccess\ListExceptionalAccesses\ListExceptionalAccessesUseCase;
use App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess\RequestExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess\RequestExceptionalAccessUseCase;
use App\Application\UseCase\ExceptionalAccess\RevokeExceptionalAccess\RevokeExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\RevokeExceptionalAccess\RevokeExceptionalAccessUseCase;
use App\Application\UseCase\Structure\ListStructures\ListStructuresRequest;
use App\Application\UseCase\Structure\ListStructures\ListStructuresUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Exceptional accesses (issue #100): ask for one, approve or reject the request of another
 * administrator, end one early, and read the trace of their uses.
 */
#[IsGranted('ROLE_PLATFORM_ADMIN')]
final class ExceptionalAccessesController extends AbstractController
{
    public function __construct(
        private readonly ListExceptionalAccessesUseCase $list,
        private readonly RequestExceptionalAccessUseCase $request,
        private readonly DecideExceptionalAccessUseCase $decide,
        private readonly RevokeExceptionalAccessUseCase $revoke,
        private readonly ListStructuresUseCase $structures,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/admin/acces-exceptionnels', name: 'admin_exceptional_accesses', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        $actorId = $this->currentUser->id();
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('exceptional-access', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            $accessId = $request->request->getString('access');
            try {
                switch ($request->request->getString('action')) {
                    case 'request':
                        $this->request->execute(new RequestExceptionalAccessRequest($actorId, $request->request->getString('structure'), $request->request->getString('role'), $request->request->getString('justification'), $request->request->getInt('hours')));
                        $this->addFlash('success', 'exceptional_access.requested');
                        break;
                    case 'approve':
                    case 'reject':
                        $approve = 'approve' === $request->request->getString('action');
                        $this->decide->execute(new DecideExceptionalAccessRequest($actorId, $accessId, $approve));
                        $this->addFlash('success', $approve ? 'exceptional_access.approved' : 'exceptional_access.rejected');
                        break;
                    case 'revoke':
                        $this->revoke->execute(new RevokeExceptionalAccessRequest($actorId, $accessId));
                        $this->addFlash('success', 'exceptional_access.revoked');
                        break;
                }
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }

            return $this->redirectToRoute('admin_exceptional_accesses');
        }

        return $this->render('admin/exceptional_accesses.html.twig', [
            'accesses' => $this->list->execute(new ListExceptionalAccessesRequest($actorId))->readModel->items,
            'structures' => $this->structures->execute(new ListStructuresRequest())->readModel,
        ]);
    }
}
