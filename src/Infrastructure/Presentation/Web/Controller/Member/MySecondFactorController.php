<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Member;

use App\Application\UseCase\Account\ActivateSecondFactor\ActivateSecondFactorRequest;
use App\Application\UseCase\Account\ActivateSecondFactor\ActivateSecondFactorUseCase;
use App\Application\UseCase\Account\DeactivateSecondFactor\DeactivateSecondFactorRequest;
use App\Application\UseCase\Account\DeactivateSecondFactor\DeactivateSecondFactorUseCase;
use App\Application\UseCase\Account\GetAccount\GetAccountRequest;
use App\Application\UseCase\Account\GetAccount\GetAccountUseCase;
use App\Application\UseCase\Account\ProposeSecondFactor\ProposeSecondFactorRequest;
use App\Application\UseCase\Account\ProposeSecondFactor\ProposeSecondFactorUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Security\Symfony\CurrentSession;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * "Double authentification" in the member's space: propose a secret, confirm it with a code
 * (recovery codes shown once), or deactivate it with a code.
 */
#[IsGranted('ROLE_USER')]
final class MySecondFactorController extends AbstractController
{
    public function __construct(
        private readonly GetAccountUseCase $getAccount,
        private readonly ProposeSecondFactorUseCase $propose,
        private readonly ActivateSecondFactorUseCase $activate,
        private readonly DeactivateSecondFactorUseCase $deactivate,
        private readonly CurrentUser $currentUser,
        private readonly CurrentSession $currentSession,
    ) {}

    #[Route('/mon-espace/double-authentification', name: 'my_second_factor', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        $actorId = $this->currentUser->id();
        $view = [];
        if ($request->isMethod('POST') && $this->isCsrfTokenValid('my-second-factor', $request->request->getString('_token'))) {
            try {
                $code = $request->request->getString('code');
                switch ($request->request->getString('action')) {
                    case 'propose':
                        $view = ['enrollment' => $this->propose->execute(new ProposeSecondFactorRequest($actorId))->readModel];
                        break;
                    case 'activate':
                        $view = ['recoveryCodes' => $this->activate->execute(new ActivateSecondFactorRequest($actorId, $code))->readModel->codes];
                        $this->currentSession->goOn();
                        break;
                    case 'deactivate':
                        $this->deactivate->execute(new DeactivateSecondFactorRequest($actorId, $code));
                        $this->currentSession->goOn();
                        $this->addFlash('success', 'second_factor.deactivated');
                        break;
                }
            } catch (DomainException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->render('member/second_factor.html.twig', $view + [
            'account' => $this->getAccount->execute(new GetAccountRequest($actorId))->readModel,
        ]);
    }
}
