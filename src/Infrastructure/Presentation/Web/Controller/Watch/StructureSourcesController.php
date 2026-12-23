<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Watch;

use App\Application\UseCase\Structure\GetStructure\GetStructureRequest;
use App\Application\UseCase\Structure\GetStructure\GetStructureUseCase;
use App\Application\UseCase\Watch\ListStructureSources\ListStructureSourcesRequest;
use App\Application\UseCase\Watch\ListStructureSources\ListStructureSourcesUseCase;
use App\Application\UseCase\Watch\ProposeSource\ProposeSourceRequest;
use App\Application\UseCase\Watch\ProposeSource\ProposeSourceUseCase;
use App\Domain\Exception\DomainException;
use App\Infrastructure\Presentation\Web\Form\Watch\SourceData;
use App\Infrastructure\Presentation\Web\Form\Watch\SourceType;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The official sources a structure follows, and the proposal of a new one by its coordinators.
 */
#[IsGranted('ROLE_USER')]
final class StructureSourcesController extends AbstractController
{
    public function __construct(
        private readonly GetStructureUseCase $getStructure,
        private readonly ListStructureSourcesUseCase $list,
        private readonly ProposeSourceUseCase $propose,
        private readonly CurrentUser $currentUser,
    ) {}

    #[Route('/structures/{id}/veille', name: 'structure_sources', methods: ['GET', 'POST'])]
    public function __invoke(string $id, Request $request): Response
    {
        $structure = $this->getStructure->execute(new GetStructureRequest($id))->readModel;
        $sources = $this->list->execute(new ListStructureSourcesRequest($this->currentUser->id(), $id));

        $data = new SourceData();
        $form = $this->createForm(SourceType::class, $data);
        $form->handleRequest($request);
        if ($sources->manages && $form->isSubmitted() && $form->isValid()) {
            try {
                $source = $this->propose->execute(new ProposeSourceRequest($this->currentUser->id(), $id, $data->name, $data->publisher, $data->address, $data->territory, $data->frequency))->readModel;
                $this->addFlash('success', 'watch.done.proposed');

                return $this->redirectToRoute('source_show', ['id' => $source->id]);
            } catch (DomainException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('watch/list.html.twig', [
            'structure' => $structure,
            'sources' => $sources->readModel,
            'manages' => $sources->manages,
            'form' => $form,
        ]);
    }
}
