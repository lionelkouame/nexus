<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Report;

use App\Application\UseCase\Report\GetInternationalReport\GetInternationalReportRequest;
use App\Application\UseCase\Report\GetInternationalReport\GetInternationalReportUseCase;
use App\Domain\Exception\InvalidDataException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The anonymised totals of the network, for the administrators of International.
 */
#[IsGranted('ROLE_USER')]
final class InternationalReportController extends AbstractController
{
    public function __construct(
        private readonly GetInternationalReportUseCase $get,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/bilan-international', name: 'international_report', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        try {
            $report = $this->get->execute(new GetInternationalReportRequest($this->currentUser->id(), $request->query->getString('quarter')))->readModel;
        } catch (InvalidDataException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('international_report');
        }

        return $this->render('report/international.html.twig', ['report' => $report]);
    }
}
