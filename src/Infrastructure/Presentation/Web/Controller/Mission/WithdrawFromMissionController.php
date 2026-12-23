<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Mission;

use App\Application\UseCase\Mission\WithdrawFromMission\WithdrawFromMissionRequest;
use App\Application\UseCase\Mission\WithdrawFromMission\WithdrawFromMissionUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * A participant withdraws from a mission, or a coordinator releases them.
 */
#[IsGranted('ROLE_USER')]
final class WithdrawFromMissionController extends AbstractController
{
    public function __construct(
        private readonly WithdrawFromMissionUseCase $useCase,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/missions/{id}/retrait', name: 'mission_withdraw', methods: ['POST'])]
    public function __invoke(string $id, Request $request): RedirectResponse
    {
        $post = $request->request;
        $account = $post->getString('account');
        if ($this->isCsrfTokenValid('withdraw-'.$id, $post->getString('_token'))) {
            try {
                $this->useCase->execute(new WithdrawFromMissionRequest($this->currentUser->id(), $id, $account));
                $this->addFlash('success', '' === $account ? 'mission.withdrawn' : 'mission.released');
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return '' === $account
            ? $this->redirectToRoute('project_show', ['id' => $post->getString('project')])
            : $this->redirectToRoute('mission_staffing', ['id' => $id]);
    }
}
