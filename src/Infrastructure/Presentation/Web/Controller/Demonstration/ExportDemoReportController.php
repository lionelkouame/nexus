<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Demonstration;

use App\Application\UseCase\Demonstration\GetDemoGame\GetDemoGameRequest;
use App\Application\UseCase\Demonstration\GetDemoGame\GetDemoGameUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * The fictitious report of a game, as a file that cannot be taken for a real one.
 */
#[IsGranted('ROLE_USER')]
final class ExportDemoReportController extends AbstractController
{
    public function __construct(
        private readonly GetDemoGameUseCase $get,
        private readonly TranslatorInterface $translator,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/demonstrations/{id}/rapport-fictif.csv', name: 'demo_report_export', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        $game = $this->get->execute(new GetDemoGameRequest($this->currentUser->id(), $id))->readModel;
        $text = $this->translator->trans(...);
        $lines = [
            [$text('demo.banner'), ''],
            [$text('demo.day'), \sprintf('J+%d (%s)', $game->elapsedDays, $game->today)],
            [$text('report.retained'), (string) $game->measures->retained],
            [$text('report.done_rate'), (string) $game->measures->doneRate],
            [$text('report.verified_rate'), (string) $game->measures->verifiedRate],
            [$text('demo.outside'), $text('demo.suggestion.'.$game->suggestion)],
        ];
        foreach ($game->actions as $action) {
            $lines[] = [$text('demo.action.'.$action->code), $text('report.progress.'.$action->progress)];
        }
        $csv = implode('', array_map(static fn (array $line): string => '"'.implode('";"', array_map(static fn (string $cell): string => str_replace('"', '""', $cell), $line))."\"\n", $lines));

        return new Response("\u{FEFF}".$csv, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, \sprintf('SIMULATION-FICTIVE-J%d.csv', $game->elapsedDays)),
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
