<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Expertise;

use App\Application\UseCase\Expertise\VolunteerForExpertise\VolunteerForExpertiseRequest;
use App\Application\UseCase\Expertise\VolunteerForExpertise\VolunteerForExpertiseUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * A member volunteers for a mission of expertise, with a declaration of interests.
 */
#[IsGranted('ROLE_USER')]
final class VolunteerForExpertiseController extends AbstractController
{
    public function __construct(
        private readonly VolunteerForExpertiseUseCase $volunteer,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/missions/{id}/expertise', name: 'mission_volunteer', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        if ($this->isCsrfTokenValid('volunteer-'.$id, $post->getString('_token'))) {
            try {
                $this->volunteer->execute(new VolunteerForExpertiseRequest($this->currentUser->id(), $id, $post->getBoolean('no_conflict'), $post->getString('conflict')));
                $this->addFlash('success', 'mission.applied');
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('project_show', ['id' => $post->getString('project')]);
    }
}
