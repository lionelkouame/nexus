<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Improvement;

use App\Application\UseCase\Improvement\GetPlanReport\GetPlanReportRequest;
use App\Application\UseCase\Improvement\GetPlanReport\GetPlanReportUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The private report of an organisation, as a CSV file for its representatives.
 */
#[IsGranted('ROLE_USER')]
final class ExportPlanReportController extends AbstractController
{
    public function __construct(
        private readonly GetPlanReportUseCase $get,
        private readonly TranslatorInterface $translator,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/organisations/{id}/espace/rapport.csv', name: 'plan_report_export', methods: ['GET'])]
    public function __invoke(string $id, Request $request): Response
    {
        $query = $request->query;
        $report = $this->get->execute(new GetPlanReportRequest($this->currentUser->id(), $id, $query->getString('from'), $query->getString('to')))->readModel;
        $lines = [
            ['report.title', $report->organisationName],
            ['report.period', $report->from.' / '.$report->to],
            ['report.generated_at', $report->generatedAt->format(\DATE_ATOM)],
            ['report.retained', $report->measures->retained],
            ['report.done_rate', $report->measures->doneRate ?? $this->translator->trans('report.not_computable')],
            ['report.verified_rate', $report->measures->verifiedRate ?? $this->translator->trans('report.not_computable')],
            ['report.abandoned', $report->measures->abandoned],
            ['report.limits_text', ''],
        ];
        $csv = implode('', array_map(fn (array $line): string => self::line([$this->translator->trans($line[0]), (string) $line[1]]), $lines))."\n";
        $csv .= self::line(array_map(fn (string $key): string => $this->translator->trans('report.'.$key), ['action', 'responsible', 'state', 'due_on', 'expected_proof', 'proofs']));
        foreach ($report->actions as $action) {
            $csv .= self::line([$action->title, $action->responsibleName, $this->translator->trans('report.progress.'.$action->progress), $action->dueOn ?? '', $action->expectedProof, (string) $action->proofs]);
        }

        return new Response("\u{FEFF}".$csv, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, \sprintf('rapport-prive-%s-%s.csv', $report->from, $report->to)),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * A cell that a spreadsheet would run as a formula is turned into text.
     *
     * @param list<string> $cells
     */
    private static function line(array $cells): string
    {
        return implode(';', array_map(static fn (string $cell): string => '"'.str_replace('"', '""', 1 === preg_match('/^[=+\-@\t\r]/', $cell) ? "'".$cell : $cell).'"', $cells))."\n";
    }
}
