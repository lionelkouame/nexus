<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Structure;

use App\Application\UseCase\Membership\ChangeMembership\ChangeMembershipRequest;
use App\Application\UseCase\Membership\ChangeMembership\ChangeMembershipUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * An administrator of the structure changes the category of a membership, suspends, reinstates or ends it.
 */
#[IsGranted('ROLE_USER')]
final class ChangeMembershipController extends AbstractController
{
    public function __construct(
        private readonly ChangeMembershipUseCase $useCase,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/structures/{id}/adhesions/{membershipId}', name: 'structure_membership_change', methods: ['POST'])]
    #[IsCsrfTokenValid(new Expression('"membership-" ~ args["membershipId"]'))]
    public function __invoke(string $id, string $membershipId, Request $request): RedirectResponse
    {
        $action = $request->request->getString('action');
        try {
            $this->useCase->execute(new ChangeMembershipRequest(
                $this->currentUser->id(),
                $membershipId,
                'category' === $action ? $request->request->getString('category') : null,
                'category' === $action ? null : $action,
            ));
            $this->addFlash('success', 'membership.changed');
        } catch (DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('structure_members', ['id' => $id]);
    }
}
