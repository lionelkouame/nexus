<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Report;

use App\Application\UseCase\Report\DecideIndicatorSharing\DecideIndicatorSharingRequest;
use App\Application\UseCase\Report\DecideIndicatorSharing\DecideIndicatorSharingUseCase;
use App\Application\UseCase\Report\GetIndicatorSharing\GetIndicatorSharingRequest;
use App\Application\UseCase\Report\GetIndicatorSharing\GetIndicatorSharingUseCase;
use App\Domain\Exception\InvalidDataException;
use App\Domain\ValueObject\Report\SharedIndicator;
use App\Domain\ValueObject\Report\SharingLevel;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * What an organisation lets its association and International count.
 */
#[IsGranted('ROLE_USER')]
final class IndicatorSharingController extends AbstractController
{
    public function __construct(
        private readonly GetIndicatorSharingUseCase $get,
        private readonly DecideIndicatorSharingUseCase $decide,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/espace/partage', name: 'indicator_sharing', methods: ['GET', 'POST'])]
    public function __invoke(string $id, Request $request): Response
    {
        if ($request->isMethod('POST') && $this->isCsrfTokenValid('sharing-'.$id, $request->request->getString('_token'))) {
            try {
                foreach (SharedIndicator::cases() as $indicator) {
                    $level = $request->request->getString($indicator->value);
                    if ('' !== $level) {
                        $this->decide->execute(new DecideIndicatorSharingRequest($this->currentUser->id(), $id, $indicator->value, $level));
                    }
                }
                $this->addFlash('success', 'collective.saved');
            } catch (InvalidDataException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }

            return $this->redirectToRoute('indicator_sharing', ['id' => $id]);
        }

        return $this->render('report/sharing.html.twig', ['sharing' => $this->get->execute(new GetIndicatorSharingRequest($this->currentUser->id(), $id))->readModel, 'choices' => array_column(SharingLevel::cases(), 'value')]);
    }
}
