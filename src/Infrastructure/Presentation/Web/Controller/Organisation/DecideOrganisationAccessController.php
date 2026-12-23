<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Organisation;

use App\Application\UseCase\Organisation\DecideOrganisationAccess\DecideOrganisationAccessRequest;
use App\Application\UseCase\Organisation\DecideOrganisationAccess\DecideOrganisationAccessUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Grants, refuses, accepts or revokes an access, then goes back to the page it was decided from.
 */
#[IsGranted('ROLE_USER')]
final class DecideOrganisationAccessController extends AbstractController
{
    public function __construct(
        private readonly DecideOrganisationAccessUseCase $decide,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/acces-organisations/{id}/decision', name: 'organisation_access_decision', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        if ($this->isCsrfTokenValid('organisation-access-'.$id, $post->getString('_token'))) {
            $decision = $post->getString('decision');
            try {
                $this->decide->execute(new DecideOrganisationAccessRequest($this->currentUser->id(), $id, $decision, $post->getString('reason')));
                $this->addFlash('success', 'organisation.done.access_'.$decision);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }
        $from = $post->getString('from');
        $organisation = $post->getString('organisation');
        if ('' !== $organisation && \in_array($from, ['organisation_show', 'organisation_space'], true)) {
            return $this->redirectToRoute($from, ['id' => $organisation]);
        }

        return $this->redirectToRoute('my_space');
    }
}
