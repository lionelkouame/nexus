<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Member;

use App\Application\UseCase\Account\ChangePassword\ChangePasswordRequest;
use App\Application\UseCase\Account\ChangePassword\ChangePasswordUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Presentation\Web\Form\Account\PasswordChangeData;
use App\Infrastructure\Presentation\Web\Form\Account\PasswordChangeType;
use App\Infrastructure\Security\Symfony\CurrentSession;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * "Mot de passe" in the member's space: change it with the current one.
 */
#[IsGranted('ROLE_USER')]
final class ChangeMyPasswordController extends AbstractController
{
    public function __construct(
        private readonly ChangePasswordUseCase $useCase,
        private readonly CurrentUser $currentUser,
        private readonly CurrentSession $currentSession,
    ) {}

    #[Route('/mon-espace/mot-de-passe', name: 'my_password', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        $data = new PasswordChangeData();
        $form = $this->createForm(PasswordChangeType::class, $data);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->useCase->execute(new ChangePasswordRequest($this->currentUser->id(), $data->currentPassword, $data->newPassword));
                $this->currentSession->goOn();
                $this->addFlash('success', 'password.changed');

                return $this->redirectToRoute('my_space');
            } catch (DomainException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('member/password.html.twig', ['form' => $form]);
    }
}
