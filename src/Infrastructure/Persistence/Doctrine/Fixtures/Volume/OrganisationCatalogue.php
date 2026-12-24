<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

/**
 * Invented organisations and what they ask or receive. "Fictive" ones carry the flag of the
 * application, which leaves them out of the collective reports. The "exemple" ones are just as
 * invented but do not carry it: without them no report would have anything to show.
 *
 * @phpstan-type DemoOrganisation array{key: string, name: string, state: string, day: int, sharing: string|null, representative: string, user: string|null}
 */
final class OrganisationCatalogue
{
    /**
     * State: active, reinstated, ineligible (admitted, with a plan), new (admitted, no plan yet),
     * designated (the representative did not accept yet), candidate, suspended, ended.
     *
     * @var array<string, non-empty-list<DemoOrganisation>>
     */
    public const array ORGANISATIONS = [
        'ADESS-FR' => [
            ['key' => 'tilleuls', 'name' => 'Résidence des Tilleuls (exemple)', 'state' => 'active', 'day' => -330, 'sharing' => 'international', 'representative' => 'Solène Marchetti', 'user' => 'Basile Ondet'],
            ['key' => 'quai-neuf', 'name' => 'Coopérative du Quai Neuf (exemple)', 'state' => 'active', 'day' => -310, 'sharing' => 'international', 'representative' => 'Aurèle Castaing', 'user' => 'Maïwenn Goasdoué'],
            ['key' => 'grand-pre', 'name' => 'École du Grand Pré (exemple)', 'state' => 'active', 'day' => -290, 'sharing' => 'international', 'representative' => 'Ludivine Praz', 'user' => 'Côme Vasseur'],
            ['key' => 'ateliers-lune', 'name' => 'Ateliers de la Lune (exemple)', 'state' => 'active', 'day' => -270, 'sharing' => 'international', 'representative' => 'Ismaël Torrent', 'user' => 'Clarisse Hume'],
            ['key' => 'halle-verte', 'name' => 'Halle Verte (exemple)', 'state' => 'active', 'day' => -245, 'sharing' => 'international', 'representative' => 'Blandine Roux-Mercier', 'user' => 'Titouan Le Bihan'],
            ['key' => 'clinique-aube', 'name' => 'Clinique de l\'Aube (exemple)', 'state' => 'active', 'day' => -220, 'sharing' => 'international', 'representative' => 'Edgar Valmont', 'user' => 'Rosalie Ngom'],
            ['key' => 'transports-merle', 'name' => 'Transports Merle (exemple)', 'state' => 'active', 'day' => -190, 'sharing' => 'national', 'representative' => 'Perrine Aubert', 'user' => null],
            ['key' => 'theatre-brume', 'name' => 'Théâtre de la Brume (exemple)', 'state' => 'active', 'day' => -150, 'sharing' => 'mixed', 'representative' => 'Gaspard Lenoir', 'user' => 'Yaëlle Sorel'],
            ['key' => 'phare', 'name' => 'Maison du Phare (fictive)', 'state' => 'active', 'day' => -300, 'sharing' => 'international', 'representative' => 'Noémie Carbone', 'user' => 'Félix Andrieu'],
            ['key' => 'serres', 'name' => 'Serres du Vallon (fictive)', 'state' => 'reinstated', 'day' => -230, 'sharing' => 'national', 'representative' => 'Armand Delcourt', 'user' => 'Inaya Belkacem'],
            ['key' => 'imprimerie', 'name' => 'Imprimerie des Deux Ponts (fictive)', 'state' => 'ineligible', 'day' => -170, 'sharing' => null, 'representative' => 'Capucine Weil', 'user' => null],
            ['key' => 'fromagerie', 'name' => 'Fromagerie du Causse (fictive)', 'state' => 'suspended', 'day' => -200, 'sharing' => 'none', 'representative' => 'Joris Pelletan', 'user' => 'Manon Esteve'],
            ['key' => 'camping', 'name' => 'Camping des Dunes (fictive)', 'state' => 'ended', 'day' => -320, 'sharing' => 'national', 'representative' => 'Violette Hamon', 'user' => 'Tristan Bellec'],
            ['key' => 'mediatheque', 'name' => 'Médiathèque du Canal (fictive)', 'state' => 'new', 'day' => -9, 'sharing' => null, 'representative' => 'Octave Sirven', 'user' => null],
            ['key' => 'verrerie', 'name' => 'Verrerie Saint-Rémi (fictive)', 'state' => 'designated', 'day' => -4, 'sharing' => null, 'representative' => 'Apolline Garnier', 'user' => null],
            ['key' => 'scierie', 'name' => 'Scierie du Haut Bois (fictive)', 'state' => 'candidate', 'day' => -2, 'sharing' => null, 'representative' => 'Lazare Quentin', 'user' => null],
        ],
        'ADESS-BE' => [
            ['key' => 'beguinage', 'name' => 'Maison du Béguinage (exemple)', 'state' => 'active', 'day' => -325, 'sharing' => 'international', 'representative' => 'Joke Vanderlinden', 'user' => 'Wannes Claes'],
            ['key' => 'ecluse', 'name' => 'Ateliers de l\'Écluse (exemple)', 'state' => 'active', 'day' => -280, 'sharing' => 'international', 'representative' => 'Maxence Dardenne', 'user' => 'Lotte Smets'],
            ['key' => 'brasserie', 'name' => 'Brasserie du Beffroi (exemple)', 'state' => 'active', 'day' => -240, 'sharing' => 'international', 'representative' => 'Fien Goossens', 'user' => 'Arnaud Lecomte'],
            ['key' => 'creche', 'name' => 'Crèche des Coquelicots (exemple)', 'state' => 'active', 'day' => -210, 'sharing' => 'international', 'representative' => 'Geneviève Hanssens', 'user' => 'Seppe Maes'],
            ['key' => 'velodrome', 'name' => 'Vélodrome du Parc (exemple)', 'state' => 'active', 'day' => -185, 'sharing' => 'international', 'representative' => 'Kobe Wouters', 'user' => 'Élodie Marchal'],
            ['key' => 'carillon', 'name' => 'Hôtel du Carillon (fictive)', 'state' => 'suspended', 'day' => -160, 'sharing' => 'national', 'representative' => 'Nele Jacobs', 'user' => null],
            ['key' => 'papeterie', 'name' => 'Papeterie de la Senne (fictive)', 'state' => 'candidate', 'day' => -6, 'sharing' => null, 'representative' => 'Bastien Collard', 'user' => null],
        ],
        'ADESS-CI' => [
            ['key' => 'lagune', 'name' => 'Marché de la Lagune (exemple)', 'state' => 'active', 'day' => -300, 'sharing' => 'international', 'representative' => 'Affoué Konan', 'user' => 'Souleymane Diabaté'],
            ['key' => 'cacaoyers', 'name' => 'Coopérative des Cacaoyers (exemple)', 'state' => 'active', 'day' => -235, 'sharing' => 'international', 'representative' => 'Brice Kouadio', 'user' => 'Mariam Touré'],
            ['key' => 'lycee-palmiers', 'name' => 'Lycée des Palmiers (exemple)', 'state' => 'active', 'day' => -180, 'sharing' => 'international', 'representative' => 'Akissi Brou', 'user' => 'Hervé Zadi'],
            ['key' => 'pirogue', 'name' => 'Auberge de la Pirogue (fictive)', 'state' => 'new', 'day' => -12, 'sharing' => null, 'representative' => 'Lassina Ouattara', 'user' => null],
        ],
        'ADESS-SN' => [
            ['key' => 'baobab', 'name' => 'Centre du Baobab (exemple)', 'state' => 'active', 'day' => -260, 'sharing' => 'international', 'representative' => 'Ndeye Faye', 'user' => 'Cheikh Sarr'],
            ['key' => 'teranga', 'name' => 'Pêcheries de la Teranga (exemple)', 'state' => 'active', 'day' => -195, 'sharing' => 'international', 'representative' => 'Mamadou Lamine Ba', 'user' => 'Coumba Thiam'],
            ['key' => 'corniche', 'name' => 'Radio de la Corniche (fictive)', 'state' => 'designated', 'day' => -8, 'sharing' => null, 'representative' => 'Astou Mbaye', 'user' => null],
        ],
        'ADESS-CM' => [
            ['key' => 'wouri', 'name' => 'Ateliers du Wouri (exemple)', 'state' => 'active', 'day' => -205, 'sharing' => 'national', 'representative' => 'Christelle Ebogo', 'user' => 'Junior Mbappou'],
        ],
        'ADESS-CA' => [
            ['key' => 'erabliere', 'name' => 'Érablière du Lac Rond (exemple)', 'state' => 'active', 'day' => -250, 'sharing' => 'international', 'representative' => 'Mégane Thibodeau', 'user' => 'Logan Fraser'],
            ['key' => 'patinoire', 'name' => 'Patinoire des Quatre-Vents (fictive)', 'state' => 'ineligible', 'day' => -140, 'sharing' => 'none', 'representative' => 'Étienne Boisvert', 'user' => null],
        ],
        'ADESS-CH' => [
            ['key' => 'refuge', 'name' => 'Refuge du Col Blanc (exemple)', 'state' => 'active', 'day' => -215, 'sharing' => 'mixed', 'representative' => 'Corinne Zbinden', 'user' => 'Reto Ammann'],
        ],
    ];

    /** The criteria set by each president; the last one was retired since. */
    public const array CRITERIA = ['Convention signée et à jour (critère fictif)', 'Personne référente désignée (critère fictif)', 'Attestation d\'activité récente (critère fictif)'];

    /**
     * Title, content, nature, finding, expected proof, related item.
     *
     * @var non-empty-list<array{string, string, string, string, string, string|null}>
     */
    public const array SUGGESTIONS = [
        ['Afficher les consignes d\'évacuation', 'Placer un plan et les consignes à chaque étage, à hauteur des yeux, et les relire une fois par an.', 'potential_obligation', 'missing', 'Photos datées des affichages', 'Consignes d\'évacuation'],
        ['Nommer un référent et un suppléant', 'Écrire qui décide et qui remplace cette personne en cas d\'absence.', 'voluntary_orientation', 'missing', 'Note signée', 'Organisation interne'],
        ['Tester la chaîne d\'appel', 'Faire un essai en dehors des heures de travail et mesurer le temps nécessaire pour joindre tout le monde.', 'voluntary_orientation', 'to_verify', 'Compte rendu de l\'essai', 'Chaîne d\'appel'],
        ['Mettre à jour l\'inventaire du matériel de secours', 'Vérifier les trousses, les lampes et les piles, puis noter les dates de péremption.', 'voluntary_orientation', 'documented', 'Inventaire daté', 'Matériel de secours'],
        ['Écrire un plan de continuité court', 'Deux pages : les trois activités à maintenir, les moyens nécessaires et les personnes à prévenir.', 'voluntary_orientation', 'missing', 'Plan validé par la direction', 'Plan de continuité'],
        ['Former quatre personnes aux premiers gestes', 'Prévoir une session de groupe et un rappel chaque année.', 'insufficient_information', 'not_assessed', 'Attestations de présence', null],
        ['Sauvegarder les documents essentiels', 'Garder une copie hors du site, vérifier qu\'elle s\'ouvre et noter la date de l\'essai.', 'voluntary_orientation', 'to_verify', 'Rapport d\'essai de restauration', 'Documents essentiels'],
        ['Repérer les personnes à accompagner en priorité', 'Avec leur accord, savoir qui aura besoin d\'aide pour évacuer et qui l\'accompagne.', 'potential_obligation', 'not_assessed', 'Procédure relue par les personnes concernées', 'Consignes d\'évacuation'],
        ['Vérifier l\'éclairage de secours', 'Contrôler chaque bloc et remplacer ceux qui ne tiennent plus une heure.', 'potential_obligation', 'to_verify', 'Relevé de contrôle', 'Matériel de secours'],
        ['Choisir un lieu de repli', 'Se mettre d\'accord avec un voisin sur un lieu d\'accueil et tester le trajet.', 'voluntary_orientation', 'missing', 'Accord écrit du lieu de repli', 'Plan de continuité'],
        ['Préparer un message type pour les familles', 'Un texte court prêt à envoyer : ce qui se passe, ce qui est fait, quand la prochaine information arrivera.', 'voluntary_orientation', 'missing', 'Message type validé', null],
        ['Prévoir l\'accueil en cas de forte chaleur', 'Repérer la pièce la plus fraîche, prévoir de l\'eau et adapter les horaires.', 'insufficient_information', 'not_assessed', 'Procédure affichée', null],
    ];

    /** Why something is postponed, refused, given up, reopened or moved. */
    public const array REASONS = [
        'Budget à confirmer au prochain trimestre.', 'La personne chargée du sujet est absente ce mois-ci.', 'Une solution équivalente existe déjà dans l\'organisation.', 'Les travaux du bâtiment rendent cette étape inutile pour le moment.',
        'Le document fourni n\'est plus à jour.', 'Le fournisseur a repoussé la livraison.', 'Priorité donnée à une autre action du plan.',
    ];

    /**
     * Kind, title, outcome, follow-up.
     *
     * @var non-empty-list<array{string, string, string, string}>
     */
    public const array REVIEWS = [
        ['document', 'Plan de continuité', 'Document relu : deux numéros de téléphone corrigés.', 'Diffuser la nouvelle version à l\'équipe.'],
        ['exercise', 'Exercice d\'évacuation', 'Évacuation réalisée en six minutes, point de rassemblement connu de tous.', 'Prévoir un exercice de nuit.'],
        ['exercise_review', 'Retour de l\'exercice « coupure d\'électricité »', 'Trois améliorations retenues, dont une liste papier des contacts.', 'Suivre les trois améliorations dans le plan.'],
        ['document', 'Annuaire de crise', 'Annuaire complet, un suppléant ajouté.', 'Vérifier à nouveau dans six mois.'],
        ['exercise', 'Essai de la chaîne d\'appel', 'Neuf personnes sur dix jointes en vingt minutes.', 'Mettre à jour la fiche de la personne non jointe.'],
    ];

    /**
     * Subject, scope, deliverable, skill.
     *
     * @var non-empty-list<array{string, string, string, string|null}>
     */
    public const array REQUESTS = [
        ['Guide d\'accueil en cas d\'évacuation', 'Un guide court pour l\'équipe d\'accueil : rôles, matériel, messages. Établissement recevant du public, une centaine de personnes au plus.', 'guide', 'crisis-management'],
        ['Modèle de plan de continuité', 'Un modèle à remplir en une réunion, adapté à une petite structure de moins de vingt personnes.', 'template', 'crisis-management'],
        ['Avis sur notre signalétique', 'Regarder nos panneaux et proposer des améliorations pour les personnes qui lisent peu le français.', 'recommendation', 'translation'],
        ['Exercice fictif sur une panne de réseau', 'Un scénario d\'une heure, avec trois événements et une grille d\'observation.', 'fictitious_exercise', 'radio'],
        ['Fiche d\'hygiène pour la cuisine partagée', 'Une fiche illustrée d\'une page à afficher près de l\'évier et du réfrigérateur.', 'guide', 'cooking'],
        ['Modèle de registre des bénévoles', 'Un tableau simple qui ne garde que les informations utiles.', 'template', 'digital'],
        ['Recommandations pour le stockage de l\'eau', 'Quantités, contenants et rotation pour trois jours d\'autonomie.', 'recommendation', 'water-sanitation'],
        ['Exercice fictif d\'évacuation avec des enfants', 'Un scénario rassurant, à jouer en trente minutes avec deux classes.', 'fictitious_exercise', 'teaching'],
        ['Guide de communication en situation tendue', 'Comment parler au public et aux proches pendant les premières heures.', 'guide', 'communication'],
        ['Modèle d\'inventaire du matériel', 'Un inventaire avec dates de contrôle et seuils de renouvellement.', 'template', 'logistics'],
    ];
}
