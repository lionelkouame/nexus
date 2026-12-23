<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Organisation;

use App\Application\UseCase\Organisation\RequestOrganisationAccess\RequestOrganisationAccessRequest;
use App\Application\UseCase\Organisation\RequestOrganisationAccess\RequestOrganisationAccessUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * A representative asks for the access of a person to the space.
 */
#[IsGranted('ROLE_USER')]
final class RequestOrganisationAccessController extends AbstractController
{
    public function __construct(
        private readonly RequestOrganisationAccessUseCase $requestAccess,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/espace/acces', name: 'organisation_access_request', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        if ($this->isCsrfTokenValid('organisation-space-'.$id, $post->getString('_token'))) {
            try {
                $this->requestAccess->execute(new RequestOrganisationAccessRequest($this->currentUser->id(), $id, $post->getString('email'), $post->getString('ends_on')));
                $this->addFlash('success', 'organisation.done.request');
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('organisation_space', ['id' => $id]);
    }
}
