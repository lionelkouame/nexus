<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

use App\Application\UseCase\Document\ChangeDocumentVersionStatus\ChangeDocumentVersionStatusRequest;
use App\Application\UseCase\Document\ChangeDocumentVersionStatus\ChangeDocumentVersionStatusUseCase;
use App\Application\UseCase\Document\CreateDocument\CreateDocumentRequest;
use App\Application\UseCase\Document\CreateDocument\CreateDocumentUseCase;
use App\Application\UseCase\Document\PrepareDocumentVersion\PrepareDocumentVersionRequest;
use App\Application\UseCase\Document\PrepareDocumentVersion\PrepareDocumentVersionUseCase;
use App\Application\UseCase\Document\RenameDocument\RenameDocumentRequest;
use App\Application\UseCase\Document\RenameDocument\RenameDocumentUseCase;
use App\Application\UseCase\Document\ReviseDocumentVersion\ReviseDocumentVersionRequest;
use App\Application\UseCase\Document\ReviseDocumentVersion\ReviseDocumentVersionUseCase;
use App\Application\UseCase\ExceptionalAccess\DecideExceptionalAccess\DecideExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\DecideExceptionalAccess\DecideExceptionalAccessUseCase;
use App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess\RequestExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\RequestExceptionalAccess\RequestExceptionalAccessUseCase;
use App\Application\UseCase\ExceptionalAccess\RevokeExceptionalAccess\RevokeExceptionalAccessRequest;
use App\Application\UseCase\ExceptionalAccess\RevokeExceptionalAccess\RevokeExceptionalAccessUseCase;
use App\Application\UseCase\Mandate\EndMandate\EndMandateRequest;
use App\Application\UseCase\Mandate\EndMandate\EndMandateUseCase;
use App\Application\UseCase\Mandate\GrantDelegation\GrantDelegationRequest;
use App\Application\UseCase\Mandate\GrantDelegation\GrantDelegationUseCase;
use App\Application\UseCase\Mandate\RecordMandate\RecordMandateRequest;
use App\Application\UseCase\Mandate\RecordMandate\RecordMandateUseCase;
use App\Application\UseCase\Mandate\RevokeDelegation\RevokeDelegationRequest;
use App\Application\UseCase\Mandate\RevokeDelegation\RevokeDelegationUseCase;
use App\Application\UseCase\Project\ListProjects\ListProjectsRequest;
use App\Application\UseCase\Project\ListProjects\ListProjectsUseCase;
use App\Application\UseCase\Study\ListStudies\ListStudiesRequest;
use App\Application\UseCase\Study\ListStudies\ListStudiesUseCase;
use App\Application\UseCase\Watch\DecideSource\DecideSourceRequest;
use App\Application\UseCase\Watch\DecideSource\DecideSourceUseCase;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeRequest;
use App\Application\UseCase\Watch\DecideSourceChange\DecideSourceChangeUseCase;
use App\Application\UseCase\Watch\ProposeSource\ProposeSourceRequest;
use App\Application\UseCase\Watch\ProposeSource\ProposeSourceUseCase;
use App\Application\UseCase\Watch\RecordSourceCheck\RecordSourceCheckRequest;
use App\Application\UseCase\Watch\RecordSourceCheck\RecordSourceCheckUseCase;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeRequest;
use App\Application\UseCase\Watch\ReportSourceChange\ReportSourceChangeUseCase;
use App\Domain\Exception\DomainException;
use App\Domain\ReadModel\Document\DocumentVersionDetails;
use App\Domain\ReadModel\Watch\SourceChangeDetails;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoClock;
use App\Infrastructure\Persistence\Doctrine\Fixtures\DemoDirectory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Volume data, governance: functions and delegations in every state, exceptional accesses, documents
 * with their versions, and the sources followed by the watch. Every proof, every text and every
 * reference is imaginary: no real designation nor legal reference is stored.
 */
final class GovernanceFixtures extends Fixture implements DependentFixtureInterface
{
    /** The source whose reference is replaced once the plans of the organisations rest on it. */
    public const string EVOLVING_SOURCE = 'Portail fictif de la préparation';
    public const string EVOLVING_REFERENCE = 'Référence fictive PREP-07, version 1';

    /**
     * Functions of ADESS France: [rank, function, basis, start, end, signing power, day of record].
     */
    private const array FRENCH_MANDATES = [
        [8, 'treasurer', 'acts_in_force', -700, 30, true, -380],
        [9, 'secretary_general', 'acts_in_force', -800, -120, true, -379],
        [Cast::TREASURER, 'treasurer', 'acts_in_force', -94, 636, true, -94],
        [Cast::SECRETARY, 'secretary_general', 'acts_in_force', -110, 620, true, -110],
        [10, 'vice_president', 'acts_in_force', -90, 640, false, -88],
        [11, 'deputy_treasurer', 'acts_in_force', -90, 640, false, -88],
        [12, 'deputy_secretary_general', 'acts_in_force', 30, 760, false, -12],
        [13, 'board_member', 'acts_in_force', -90, 640, false, -87],
        [14, 'board_member', 'acts_in_force', -90, 640, false, -87],
        [15, 'board_member', 'acts_in_force', -400, -35, false, -370],
        [16, 'ethics_committee_member', 'acts_in_force', -60, 670, false, -58],
        [17, 'college_representative', 'target_2027', 20, 750, false, -9],
        [Cast::PRESIDENT, 'president', 'target_2027', 60, 1155, true, -8],
        [19, 'pole_lead', 'acts_in_force', -200, null, false, -198],
        [20, 'project_lead', 'acts_in_force', -150, 60, false, -148],
        [21, 'mission_lead', 'acts_in_force', -100, null, false, -99],
        [6, 'contributor', 'acts_in_force', -80, null, false, -79],
        [22, 'contracted_contributor', 'acts_in_force', -45, 135, false, -44],
    ];

    /** @var list<array{string, string, string|null, string, string}> */
    private const array DOCUMENTS = [
        ['CH-02', 'Charte de la communication (exemple fictif)', 'Charte', 'replaced', "Texte fictif de démonstration.\n\nToute prise de parole au nom de l'association est préparée avec la personne chargée de la communication."],
        ['PR-01', 'Procédure d\'accueil d\'un bénévole (exemple fictif)', 'Procédure', 'in_force', "Texte fictif de démonstration.\n\n1. Entretien d'accueil.\n2. Remise de la charte.\n3. Première mission en binôme.\n4. Bilan après un mois."],
        ['PR-02', 'Procédure de remboursement des frais (exemple fictif)', 'Procédure', 'approved', "Texte fictif de démonstration.\n\nLes frais engagés pour une mission sont remboursés sur justificatif, après accord préalable."],
        ['PR-03', 'Procédure de signalement (exemple fictif)', 'Procédure', 'in_force', "Texte fictif de démonstration.\n\nToute situation préoccupante est signalée le jour même au référent de la mission."],
        ['CV-01', 'Convention type de partenariat (exemple fictif)', 'Convention', 'preparatory', "Texte fictif de démonstration.\n\nObjet, durée, engagements de chaque partie, modalités de fin."],
        ['PV-01', 'Compte rendu type de réunion (exemple fictif)', 'Modèle', 'archived', "Texte fictif de démonstration.\n\nPrésents, ordre du jour, décisions, actions à suivre."],
        ['GU-01', 'Guide de tenue d\'une permanence (exemple fictif)', 'Guide', 'replaced', "Texte fictif de démonstration.\n\nOuvrir le local, accueillir, noter les demandes sans donnée personnelle inutile, fermer."],
        ['FI-01', 'Règles d\'engagement des dépenses (exemple fictif)', null, 'preparatory', "Texte fictif de démonstration.\n\nSeuils, signatures et pièces à conserver : à compléter."],
    ];

    public function __construct(
        private readonly Crew $crew,
        private readonly RecordMandateUseCase $recordMandate,
        private readonly EndMandateUseCase $endMandate,
        private readonly GrantDelegationUseCase $delegate,
        private readonly RevokeDelegationUseCase $revokeDelegation,
        private readonly RequestExceptionalAccessUseCase $requestAccess,
        private readonly DecideExceptionalAccessUseCase $decideAccess,
        private readonly RevokeExceptionalAccessUseCase $revokeAccess,
        private readonly ListProjectsUseCase $listProjects,
        private readonly ListStudiesUseCase $listStudies,
        private readonly CreateDocumentUseCase $createDocument,
        private readonly ChangeDocumentVersionStatusUseCase $changeDocument,
        private readonly PrepareDocumentVersionUseCase $prepareVersion,
        private readonly ReviseDocumentVersionUseCase $reviseVersion,
        private readonly RenameDocumentUseCase $renameDocument,
        private readonly ProposeSourceUseCase $propose,
        private readonly DecideSourceUseCase $decideSource,
        private readonly RecordSourceCheckUseCase $check,
        private readonly ReportSourceChangeUseCase $report,
        private readonly DecideSourceChangeUseCase $decideChange,
    ) {}

    public function getDependencies(): array
    {
        return [PeopleFixtures::class];
    }

    /**
     * @throws DomainException
     */
    public function load(ObjectManager $manager): void
    {
        try {
            $this->frenchMandates();
            $this->internationalMandates();
            foreach (Cast::codes() as $number => $code) {
                $manager->clear();
                if ('ADESS-FR' !== $code) {
                    $this->nationalMandates($code);
                }
                $this->documents($code, $number);
                $this->sources($code, $number);
            }
            $this->delegations();
            $this->exceptionalAccesses();
        } finally {
            DemoClock::back();
        }
    }

    /**
     * @throws DomainException
     */
    private function frenchMandates(): void
    {
        $admin = $this->crew->admin('ADESS-FR');
        $france = $this->crew->structure('ADESS-FR');
        foreach (self::FRENCH_MANDATES as $number => [$rank, $function, $basis, $start, $end, $signing, $day]) {
            DemoClock::travel($day, '14:30');
            $mandate = $this->recordMandate->execute(new RecordMandateRequest($admin, $france, Cast::person('ADESS-FR', $rank), $function, $basis, \sprintf('Décision n° %02d (exemple fictif)', $number + 1), DemoDirectory::day($start), null === $end ? null : DemoDirectory::day($end), $signing))->readModel->id;
            if (8 === $rank) {
                DemoClock::travel(-95);
                $this->endMandate->execute(new EndMandateRequest($admin, $mandate, 'Lettre de démission (exemple fictif)'));
            }
        }
    }

    /**
     * @throws DomainException
     */
    private function internationalMandates(): void
    {
        $admin = $this->crew->id(DemoDirectory::ADMIN);
        $international = $this->crew->structure('ADESS-INT');
        DemoClock::travel(-300);
        foreach ([
            [Cast::person('ADESS-CH', 6), 'president', true], [Cast::person('ADESS-CA', 6), 'secretary_general', true], [Cast::person('ADESS-BE', 7), 'treasurer', true],
            [Cast::person('ADESS-SN', 6), 'guarantee_council_coordinator', false], [Cast::person('ADESS-CM', 6), 'guarantee_council_member', false], [Cast::person('ADESS-CI', 6), 'guarantee_council_member', false],
            [Cast::INTERNATIONAL_COORDINATOR, 'pole_lead', false],
        ] as [$person, $function, $signing]) {
            $this->recordMandate->execute(new RecordMandateRequest($admin, $international, $person, $function, 'acts_in_force', 'Résolution de l\'instance internationale (exemple fictif)', DemoDirectory::day(-300), DemoDirectory::day(795), $signing));
        }
    }

    /**
     * @throws DomainException
     */
    private function nationalMandates(string $code): void
    {
        $structure = $this->crew->structure($code);
        $admin = $this->crew->admin($code);
        foreach ([[Cast::PRESIDENT, 'president', true], [Cast::TREASURER, 'treasurer', true], [Cast::SECRETARY, 'secretary_general', false], [6, 'board_member', false], [8, 'project_lead', false]] as [$rank, $function, $signing]) {
            DemoClock::travel(-370 + $rank, '15:10');
            $this->recordMandate->execute(new RecordMandateRequest($admin, $structure, Cast::person($code, $rank), $function, 'acts_in_force', 'Procès-verbal d\'assemblée (exemple fictif)', DemoDirectory::day(-375), DemoDirectory::day(720), $signing));
        }
    }

    /**
     * One delegation in each state, for ADESS France, and one in force elsewhere.
     *
     * @throws DomainException
     */
    private function delegations(): void
    {
        $president = $this->crew->president('ADESS-FR');
        $france = $this->crew->structure('ADESS-FR');
        foreach ([
            [Cast::SECRETARY, 'approve_exceptional_access', 'Accès exceptionnels en l\'absence de la présidente', -30, -30, 150, null],
            [10, 'decide_eligibility', 'Instruction des dossiers du trimestre', -70, -70, 60, -40],
            [Cast::TREASURER, 'authorise_diffusion', 'Diffusion des documents financiers', -80, -80, -20, null],
            [11, 'approve_document', 'Relecture des procédures', -5, 15, 200, null],
            [10, 'authorise_ai', 'Suivi des usages de l\'IA', -20, -20, 100, null],
        ] as [$rank, $power, $object, $day, $start, $end, $revoked]) {
            DemoClock::travel($day, '16:20');
            $delegation = $this->delegate->execute(new GrantDelegationRequest($president, $france, Cast::person('ADESS-FR', $rank), $power, $object, 'Décision de la présidence (exemple fictif)', DemoDirectory::day($start), DemoDirectory::day($end)))->readModel->id;
            if (null !== $revoked) {
                DemoClock::travel($revoked);
                $this->revokeDelegation->execute(new RevokeDelegationRequest($president, $delegation));
            }
        }
        DemoClock::travel(-25);
        $this->delegate->execute(new GrantDelegationRequest($this->crew->president('ADESS-BE'), $this->crew->structure('ADESS-BE'), Cast::person('ADESS-BE', Cast::SECRETARY), 'decide_eligibility', 'Dossiers des organisations flamandes', 'Décision de la présidence (exemple fictif)', DemoDirectory::day(-25), DemoDirectory::day(120)));
    }

    /**
     * The technical administrators asked for accesses: expired, rejected, revoked, waiting and in
     * force. Each use is traced by the platform itself.
     *
     * @throws DomainException
     */
    private function exceptionalAccesses(): void
    {
        $ada = $this->crew->id(DemoDirectory::ADMIN);
        $adam = $this->crew->id(Cast::SECOND_PLATFORM_ADMIN);
        foreach ([
            [$ada, 'ADESS-FR', 'coordinator', 8, 'Reprise d\'un projet affiché deux fois après un incident d\'affichage (exemple fictif).', -75, 'expired'],
            [$adam, 'ADESS-FR', 'member', 24, 'Vérification générale du contenu, sans incident précis (exemple fictif).', -50, 'rejected'],
            [$ada, 'ADESS-FR', 'member', 12, 'Contrôle d\'une étude illisible signalée par un membre (exemple fictif).', -35, 'revoked'],
            [$adam, 'ADESS-BE', 'coordinator', 4, 'Correction d\'une mission publiée dans le mauvais projet (exemple fictif).', -18, 'expired'],
            [$adam, 'ADESS-FR', 'coordinator', 6, 'Analyse d\'une erreur à l\'ouverture d\'un projet (exemple fictif).', -1, 'waiting'],
            [$ada, 'ADESS-CI', 'member', 2, 'Aide à la récupération d\'une fiche de connaissance (exemple fictif).', -2, 'waiting'],
            [$adam, 'ADESS-SN', 'member', 24, 'Suivi d\'un incident en cours sur la liste des études (exemple fictif).', 0, 'active'],
        ] as [$asker, $code, $role, $hours, $justification, $day, $end]) {
            $structure = $this->crew->structure($code);
            DemoClock::travel($day, '08:40');
            $access = $this->requestAccess->execute(new RequestExceptionalAccessRequest($asker, $structure, $role, $justification, $hours))->readModel->id;
            if ('waiting' === $end) {
                continue;
            }
            DemoClock::travel($day, '09:25');
            $this->decideAccess->execute(new DecideExceptionalAccessRequest($this->crew->president($code), $access, 'rejected' !== $end));
            if ('rejected' === $end) {
                continue;
            }
            DemoClock::travel($day, '09:50');
            $this->listProjects->execute(new ListProjectsRequest($asker, $structure));
            DemoClock::travel($day, '10:15');
            $this->listStudies->execute(new ListStudiesRequest($asker, $structure));
            if ('revoked' === $end) {
                DemoClock::travel($day, '11:00');
                $this->revokeAccess->execute(new RevokeExceptionalAccessRequest($asker, $access));
            }
        }
    }

    /**
     * @throws DomainException
     */
    private function documents(string $code, int $number): void
    {
        $structure = $this->crew->structure($code);
        $admin = $this->crew->admin($code);
        $documents = 'ADESS-FR' === $code ? self::DOCUMENTS : [self::DOCUMENTS[$number % 4], self::DOCUMENTS[4 + $number % 4], self::DOCUMENTS[($number + 1) % 4]];
        foreach ($documents as $index => [$reference, $title, $classification, $state, $content]) {
            $author = $this->crew->coordinator($code, $index);
            $day = -260 + 24 * $index;
            DemoClock::travel($day, '10:10');
            $document = $this->createDocument->execute(new CreateDocumentRequest($author, $structure, $reference, $title, $classification, $content))->readModel;
            $version = $document->versions[0]->id;
            DemoClock::travel($day + 5);
            $this->reviseVersion->execute(new ReviseDocumentVersionRequest($author, $version, $content."\n\nRelecture intégrée."));
            if ('preparatory' === $state) {
                continue;
            }
            DemoClock::travel($day + 12);
            $this->changeDocument->execute(new ChangeDocumentVersionStatusRequest($admin, $version, 'approve'));
            if ('approved' === $state) {
                continue;
            }
            DemoClock::travel($day + 20);
            $this->changeDocument->execute(new ChangeDocumentVersionStatusRequest($admin, $version, 'bring_into_force'));
            if ('archived' === $state) {
                DemoClock::travel($day + 90);
                $this->changeDocument->execute(new ChangeDocumentVersionStatusRequest($admin, $version, 'archive'));
            }
            if ('replaced' === $state) {
                $this->newVersions($author, $admin, $document->id, $reference, $title, $content, $day);
            }
        }
    }

    /**
     * A second version in force since, and a third one being prepared.
     *
     * @throws DomainException
     */
    private function newVersions(string $author, string $admin, string $document, string $reference, string $title, string $content, int $day): void
    {
        DemoClock::travel($day + 60);
        $this->renameDocument->execute(new RenameDocumentRequest($author, $document, $reference.'-R', $title, 'Document de référence'));
        DemoClock::travel($day + 70);
        $versions = $this->prepareVersion->execute(new PrepareDocumentVersionRequest($author, $document, $content."\n\nVersion 2 : un référent est désigné pour répondre aux questions."))->readModel->versions;
        $second = array_find($versions, static fn (DocumentVersionDetails $version): bool => 2 === $version->number) ?? throw new \LogicException('The second version was just prepared.');
        DemoClock::travel($day + 80);
        $this->changeDocument->execute(new ChangeDocumentVersionStatusRequest($admin, $second->id, 'approve'));
        DemoClock::travel($day + 85);
        $this->changeDocument->execute(new ChangeDocumentVersionStatusRequest($admin, $second->id, 'bring_into_force'));
        DemoClock::travel(-4);
        $this->prepareVersion->execute(new PrepareDocumentVersionRequest($author, $document, $content."\n\nVersion 3 en préparation : calendrier annuel de relecture."));
    }

    /**
     * @throws DomainException
     */
    private function sources(string $code, int $number): void
    {
        $structure = $this->crew->structure($code);
        $admin = $this->crew->admin($code);
        [$first, $second] = [$this->crew->coordinator($code), $this->crew->coordinator($code, 1)];

        DemoClock::travel(-240);
        $evolving = $this->source($first, $structure, self::EVOLVING_SOURCE, 'Agence imaginaire de la préparation', 'preparation', $code, 'monthly');
        $proposed = $this->source($second, $structure, 'Bulletin fictif des bonnes pratiques', 'Observatoire imaginaire', 'bonnes-pratiques', $code, 'quarterly');
        DemoClock::travel(-238);
        $this->decideSource->execute(new DecideSourceRequest($admin, $evolving, 'authorise'));
        DemoClock::travel(-236);
        $reference = $this->change($first, $evolving, 'publication', self::EVOLVING_REFERENCE, 'Texte fictif : liste de points à vérifier chaque année par une organisation.', 'Exemple sans portée juridique.', -250, -240);
        DemoClock::travel(-233);
        $this->decideChange->execute(new DecideSourceChangeRequest($second, $reference, 'validate'));
        DemoClock::travel(-230);
        $this->decideChange->execute(new DecideSourceChangeRequest($admin, $reference, 'activate'));
        foreach ([-200, -170, -140, -110, -80, -50] as $day) {
            DemoClock::travel($day, '08:30');
            $this->check->execute(new RecordSourceCheckRequest($first, $evolving, true));
        }
        if (0 !== $number) {
            return;
        }

        DemoClock::travel(-215);
        $weekly = $this->source($first, $structure, 'Lettre fictive des alertes locales', 'Service imaginaire des alertes', 'alertes', $code, 'weekly');
        $abandoned = $this->source($second, $structure, 'Ancien portail fictif', 'Organisme fictif dissous', 'ancien-portail', $code, 'yearly');
        $disputed = $this->source($first, $structure, 'Recueil fictif des recommandations', 'Institut imaginaire de la résilience', 'recommandations', $code, 'quarterly');
        DemoClock::travel(-212);
        foreach ([$weekly, $abandoned, $disputed] as $source) {
            $this->decideSource->execute(new DecideSourceRequest($admin, $source, 'authorise'));
        }
        for ($week = 12; $week > 1; --$week) {
            DemoClock::travel(-7 * $week, '08:15');
            $this->check->execute(new RecordSourceCheckRequest($first, $weekly, 5 !== $week, 5 === $week ? 'Page indisponible, à revoir demain.' : null));
        }
        DemoClock::travel(-3, '08:15');
        $this->check->execute(new RecordSourceCheckRequest($first, $weekly, false, 'Le site ne répond pas depuis ce matin.'));

        DemoClock::travel(-190);
        $rejected = $this->change($first, $disputed, 'modification', 'Recommandation fictive REC-11, version 2', 'Texte fictif : le résumé ne correspond pas au document publié.', null, -195);
        $proposal = $this->change($first, $disputed, 'proposal', 'Projet fictif REC-12', 'Texte fictif soumis à consultation : il ne s\'applique pas.', 'Simple projet.', -193);
        $repeal = $this->change($first, $disputed, 'repeal', 'Abrogation fictive de REC-09', 'Texte fictif : la recommandation REC-09 n\'est plus maintenue.', null, -192, -180);
        DemoClock::travel(-186);
        $this->decideChange->execute(new DecideSourceChangeRequest($second, $rejected, 'reject', 'Le résumé ne correspond pas à la source.'));
        $this->decideChange->execute(new DecideSourceChangeRequest($second, $proposal, 'validate'));
        $this->decideChange->execute(new DecideSourceChangeRequest($second, $repeal, 'validate'));
        $withdrawn = $this->change($first, $disputed, 'publication', 'Recommandation fictive REC-13', 'Texte fictif publié par erreur, puis retiré par son auteur.', null, -190);
        $this->decideChange->execute(new DecideSourceChangeRequest($second, $withdrawn, 'validate'));
        DemoClock::travel(-150);
        $this->decideChange->execute(new DecideSourceChangeRequest($admin, $withdrawn, 'withdraw', 'Publication retirée par l\'éditeur fictif.'));
        DemoClock::travel(-6);
        $this->change($second, $disputed, 'rectification', 'Recommandation fictive REC-10, rectificatif', 'Texte fictif : correction d\'une date dans l\'annexe.', null, -8);

        DemoClock::travel(-100);
        $this->decideSource->execute(new DecideSourceRequest($admin, $abandoned, 'withdraw', 'L\'organisme fictif n\'existe plus.'));
        DemoClock::travel(-60);
        $this->decideSource->execute(new DecideSourceRequest($admin, $proposed, 'withdraw', 'Doublon d\'une source déjà suivie.'));
        DemoClock::travel(-2);
        $this->source($second, $structure, 'Annuaire fictif des points d\'accueil', 'Collectif imaginaire', 'annuaire', $code, 'monthly');
    }

    /**
     * @throws DomainException
     */
    private function source(string $actor, string $structure, string $name, string $publisher, string $path, string $code, string $frequency): string
    {
        return $this->propose->execute(new ProposeSourceRequest($actor, $structure, $name, $publisher, 'https://source-demo.example/'.strtolower($code).'/'.$path, 'Territoire imaginaire', $frequency))->readModel->id;
    }

    /**
     * @throws DomainException
     */
    private function change(string $actor, string $source, string $nature, string $reference, string $summary, ?string $limits, int $published, ?int $inForce = null): string
    {
        $changes = $this->report->execute(new ReportSourceChangeRequest($actor, $source, $nature, $reference, $summary, $limits, DemoDirectory::day($published), null === $inForce ? null : DemoDirectory::day($inForce)))->readModel->changes;

        return (array_find($changes, static fn (SourceChangeDetails $change): bool => $change->reference === $reference) ?? throw new \LogicException('The change was just reported.'))->id;
    }
}
