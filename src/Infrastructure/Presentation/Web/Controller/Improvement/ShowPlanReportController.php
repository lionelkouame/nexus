<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Improvement;

use App\Application\UseCase\Improvement\GetPlanReport\GetPlanReportRequest;
use App\Application\UseCase\Improvement\GetPlanReport\GetPlanReportUseCase;
use App\Domain\Exception\InvalidDataException;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The private report of an organisation, on screen.
 */
#[IsGranted('ROLE_USER')]
final class ShowPlanReportController extends AbstractController
{
    public function __construct(
        private readonly GetPlanReportUseCase $get,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/espace/rapport', name: 'plan_report', methods: ['GET'])]
    public function __invoke(string $id, Request $request): Response
    {
        $query = $request->query;
        try {
            $report = $this->get->execute(new GetPlanReportRequest($this->currentUser->id(), $id, $query->getString('from'), $query->getString('to')))->readModel;
        } catch (InvalidDataException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('plan_report', ['id' => $id]);
        }

        return $this->render('improvement/report.html.twig', ['report' => $report, 'periods' => self::periods()]);
    }

    /**
     * The last complete month, quarter and year.
     *
     * @return array<string, array{from: string, to: string}>
     */
    private static function periods(): array
    {
        $month = new \DateTimeImmutable('first day of this month');
        $quarter = $month->modify(\sprintf('-%d months', ((int) $month->format('n') - 1) % 3));
        $period = static fn (\DateTimeImmutable $end, string $length): array => ['from' => $end->modify($length)->format('Y-m-d'), 'to' => $end->modify('-1 day')->format('Y-m-d')];

        return [
            'month' => $period($month, '-1 month'),
            'quarter' => $period($quarter, '-3 months'),
            'year' => $period($month->setDate((int) $month->format('Y'), 1, 1), '-1 year'),
        ];
    }
}
