<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Organisation;

use App\Application\UseCase\Organisation\ChangeOrganisationStatus\ChangeOrganisationStatusRequest;
use App\Application\UseCase\Organisation\ChangeOrganisationStatus\ChangeOrganisationStatusUseCase;
use App\Application\UseCase\Organisation\DecideEligibility\DecideEligibilityRequest;
use App\Application\UseCase\Organisation\DecideEligibility\DecideEligibilityUseCase;
use App\Application\UseCase\Organisation\DesignateRepresentative\DesignateRepresentativeRequest;
use App\Application\UseCase\Organisation\DesignateRepresentative\DesignateRepresentativeUseCase;
use App\Application\UseCase\Organisation\RecordEligibilityCheck\RecordEligibilityCheckRequest;
use App\Application\UseCase\Organisation\RecordEligibilityCheck\RecordEligibilityCheckUseCase;
use App\Domain\Exception\DomainException;
use App\Domain\Exception\InvalidValueException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Decides on an organisation: its status, a criterion, its eligibility or its representative.
 */
#[IsGranted('ROLE_USER')]
final class ActOnOrganisationController extends AbstractController
{
    public function __construct(
        private readonly ChangeOrganisationStatusUseCase $changeStatus,
        private readonly RecordEligibilityCheckUseCase $check,
        private readonly DecideEligibilityUseCase $decide,
        private readonly DesignateRepresentativeUseCase $designate,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/action', name: 'organisation_action', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        $action = $post->getString('action');
        if ($this->isCsrfTokenValid('organisation-'.$id, $post->getString('_token'))) {
            $actor = $this->currentUser->id();
            try {
                match ($action) {
                    'admit', 'suspend', 'reinstate', 'end' => $this->changeStatus->execute(new ChangeOrganisationStatusRequest($actor, $id, $action, $post->getString('note'), $post->getString('note'))),
                    'met', 'not_met' => $this->check->execute(new RecordEligibilityCheckRequest($actor, $id, $post->getString('criterion'), 'met' === $action, $post->getString('reference'), $post->getString('valid_until'))),
                    'eligible', 'not_eligible' => $this->decide->execute(new DecideEligibilityRequest($actor, $id, 'eligible' === $action, $post->getString('reason'))),
                    'designate' => $this->designate->execute(new DesignateRepresentativeRequest($actor, $id, $post->getString('email'), $post->getString('reference'), $post->getString('ends_on'))),
                    default => throw new InvalidValueException('Unknown action.'),
                };
                $this->addFlash('success', 'organisation.done.'.$action);
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('organisation_show', ['id' => $id]);
    }
}
