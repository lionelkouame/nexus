<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Watch;

use App\Application\UseCase\Watch\GetSource\GetSourceRequest;
use App\Application\UseCase\Watch\GetSource\GetSourceUseCase;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeRequest;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Presentation\Web\Form\Watch\SourceChangeData;
use App\Infrastructure\Presentation\Web\Form\Watch\SourceChangeType;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * A watched source: its active reference; for those who manage the watch, the changes, the
 * history and the report of a new change.
 */
#[IsGranted('ROLE_USER')]
final class ShowSourceController extends AbstractController
{
    public function __construct(
        private readonly GetSourceUseCase $get,
        private readonly ReportSourceChangeUseCase $report,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/veille/{id}', name: 'source_show', methods: ['GET', 'POST'])]
    public function __invoke(string $id, Request $request): Response
    {
        $source = $this->get->execute(new GetSourceRequest($this->currentUser->id(), $id))->readModel;
        $data = new SourceChangeData();
        $form = $this->createForm(SourceChangeType::class, $data);
        $form->handleRequest($request);
        if ($source->managed && $form->isSubmitted() && $form->isValid()) {
            try {
                $this->report->execute(new ReportSourceChangeRequest($this->currentUser->id(), $id, $data->nature, $data->reference, $data->summary, $data->limits, $data->publishedOn, $data->inForceOn, $data->appliesOn, $data->transposedBy));
                $this->addFlash('success', 'watch.done.reported');

                return $this->redirectToRoute('source_show', ['id' => $id]);
            } catch (DomainException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('watch/show.html.twig', ['source' => $source, 'form' => $form]);
    }
}
