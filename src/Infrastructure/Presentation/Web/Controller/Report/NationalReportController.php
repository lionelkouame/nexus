<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Report;

use App\Application\UseCase\Report\GetNationalReport\GetNationalReportRequest;
use App\Application\UseCase\Report\GetNationalReport\GetNationalReportUseCase;
use App\Domain\Exception\InvalidDataException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The collective report of an association, for its administrators.
 */
#[IsGranted('ROLE_USER')]
final class NationalReportController extends AbstractController
{
    public function __construct(
        private readonly GetNationalReportUseCase $get,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/structures/{id}/bilan-collectif', name: 'national_report', methods: ['GET'])]
    public function __invoke(string $id, Request $request): Response
    {
        try {
            $report = $this->get->execute(new GetNationalReportRequest($this->currentUser->id(), $id, $request->query->getString('from'), $request->query->getString('to')))->readModel;
        } catch (InvalidDataException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('national_report', ['id' => $id]);
        }

        return $this->render('report/national.html.twig', ['report' => $report]);
    }
}
