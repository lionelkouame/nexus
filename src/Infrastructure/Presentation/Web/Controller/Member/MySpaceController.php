<?php

declare(strict_types=1);

namespace App\Infrastructure\Presentation\Web\Controller\Member;

use App\Application\UseCase\Habilitation\ListMyHabilitations\ListMyHabilitationsRequest;
use App\Application\UseCase\Habilitation\ListMyHabilitations\ListMyHabilitationsUseCase;
use App\Application\UseCase\Mandate\ListMyFunctions\ListMyFunctionsRequest;
use App\Application\UseCase\Mandate\ListMyFunctions\ListMyFunctionsUseCase;
use App\Application\UseCase\Membership\ListMyMemberships\ListMyMembershipsRequest;
use App\Application\UseCase\Membership\ListMyMemberships\ListMyMembershipsUseCase;
use App\Application\UseCase\Organisation\ListMyOrganisations\ListMyOrganisationsRequest;
use App\Application\UseCase\Organisation\ListMyOrganisations\ListMyOrganisationsUseCase;
use App\Infrastructure\Security\Symfony\CurrentUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * The member's home: their structures and roles, their memberships, and the functions they hold.
 */
#[IsGranted('ROLE_USER')]
final class MySpaceController extends AbstractController
{
    public function __construct(
        private readonly ListMyHabilitationsUseCase $useCase,
        private readonly CurrentUser $currentUser,
        private readonly ListMyMembershipsUseCase $memberships,
        private readonly ListMyFunctionsUseCase $functions,
        private readonly ListMyOrganisationsUseCase $organisations,
    ) {}

    #[Route('/mon-espace', name: 'my_space', methods: ['GET'])]
    public function __invoke(): Response
    {
        return $this->render('member/my_space.html.twig', [
            'habilitations' => $this->useCase->execute(new ListMyHabilitationsRequest($this->currentUser->id()))->readModel,
            'memberships' => $this->memberships->execute(new ListMyMembershipsRequest($this->currentUser->id()))->readModel,
            'functions' => $this->functions->execute(new ListMyFunctionsRequest($this->currentUser->id()))->readModel,
            'organisations' => $this->organisations->execute(new ListMyOrganisationsRequest($this->currentUser->id()))->readModel,
        ]);
    }
}
