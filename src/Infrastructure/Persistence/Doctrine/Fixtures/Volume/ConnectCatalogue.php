<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

/**
 * Texts of the projects and missions of the volume data. Entirely imaginary.
 */
final class ConnectCatalogue
{
    /**
     * How many projects each structure leads, taken in turn from the list below.
     */
    public const array PROJECTS_BY_STRUCTURE = ['ADESS-FR' => 14, 'ADESS-BE' => 5, 'ADESS-CI' => 5, 'ADESS-SN' => 4, 'ADESS-CM' => 4, 'ADESS-CA' => 4, 'ADESS-CH' => 3];

    /**
     * What a volunteer says of the time they gave.
     */
    public const array REPORTS = [
        'Mission réalisée en binôme, sans difficulté particulière.',
        'Bonne affluence : une personne de plus aurait été utile à l\'accueil.',
        'Préparation la veille, puis présence toute la matinée.',
        'Matériel rangé et inventaire mis à jour avant de partir.',
        'Échanges très riches avec les participants ; deux demandes d\'information transmises au coordinateur.',
        'Trajet compris. Le stock de consommables est à renouveler.',
        'Remplacement d\'un bénévole absent, mission menée jusqu\'au bout.',
        'Première participation : bon accompagnement par l\'équipe.',
    ];

    /** @var non-empty-list<array{name: string, description: string, skills: list<string>, missions: non-empty-list<array{string, string, string|null}>}> */
    public const array PROJECTS = [
        ['name' => 'Maraudes du soir', 'description' => 'Aller à la rencontre des personnes sans abri deux soirs par semaine : écoute, boisson chaude, orientation vers les dispositifs existants.', 'skills' => ['mental-health', 'driving'], 'missions' => [
            ['Maraude du mardi, secteur gare', 'Équipe de trois personnes, départ à 19 h 30 du local. Tenue chaude conseillée.', null],
            ['Conduite du véhicule de maraude', 'Conduire l\'utilitaire et veiller au stationnement en sécurité pendant les arrêts.', 'driving'],
            ['Préparation des thermos et des kits d\'hygiène', 'Préparer les boissons et composer 40 kits avant le départ de l\'équipe.', null],
            ['Débriefing mensuel des équipes', 'Animer un temps d\'échange sur les situations rencontrées et le soutien aux bénévoles.', 'mental-health'],
        ]],
        ['name' => 'Gestes qui sauvent dans les écoles', 'description' => 'Initier les élèves de cycle 3 à l\'alerte et aux premiers gestes, avec les équipes enseignantes.', 'skills' => ['first-aid', 'teaching'], 'missions' => [
            ['Atelier « j\'alerte les secours », classe de CM1', 'Deux séances de 45 minutes avec jeux de rôle au téléphone.', 'first-aid'],
            ['Atelier « brûlures et plaies », classe de CM2', 'Démonstration, puis mise en pratique par petits groupes.', 'first-aid'],
            ['Création d\'un support illustré pour les élèves', 'Mettre en page une fiche mémo d\'une page, lisible dès 8 ans.', 'communication'],
            ['Réunion de préparation avec les enseignants', 'Caler le déroulé, les groupes et le matériel nécessaire.', 'teaching'],
        ]],
        ['name' => 'Épicerie solidaire', 'description' => 'Ouvrir deux demi-journées par semaine une épicerie où les familles choisissent leurs produits à prix très réduit.', 'skills' => ['logistics', 'accounting'], 'missions' => [
            ['Mise en rayon du mercredi', 'Réception des produits, contrôle des dates et mise en rayon avant l\'ouverture.', 'logistics'],
            ['Tenue de la caisse solidaire', 'Accueillir, encaisser et tenir le journal de caisse.', 'accounting'],
            ['Ramasse au marché de gros', 'Récupérer les invendus et vérifier la chaîne du froid.', 'driving'],
            ['Atelier cuisine anti-gaspillage', 'Cuisiner avec six familles à partir des produits du jour.', 'cooking'],
            ['Inventaire trimestriel', 'Compter les stocks et mettre à jour le tableau partagé.', 'logistics'],
        ]],
        ['name' => 'Plan canicule de quartier', 'description' => 'Repérer les personnes isolées volontaires et organiser des appels et des visites pendant les fortes chaleurs.', 'skills' => ['mental-health'], 'missions' => [
            ['Appels de convivialité', 'Appeler huit personnes inscrites et noter les besoins signalés.', null],
            ['Visites à domicile en binôme', 'Rendre visite aux personnes qui ne répondent pas au téléphone, avec leur accord préalable.', null],
            ['Distribution d\'eau et de brumisateurs', 'Tenir un point d\'eau devant la mairie de quartier entre 13 h et 17 h.', 'logistics'],
            ['Mise à jour de la liste des volontaires', 'Vérifier les coordonnées et les créneaux de disponibilité.', 'digital'],
        ]],
        ['name' => 'Aide aux démarches numériques', 'description' => 'Accompagner les personnes éloignées du numérique dans leurs démarches administratives en ligne.', 'skills' => ['digital', 'legal'], 'missions' => [
            ['Permanence numérique du jeudi', 'Aider à créer une adresse électronique et à remplir un formulaire en ligne.', 'digital'],
            ['Permanence accès aux droits', 'Écouter, expliquer un courrier et orienter vers le bon interlocuteur.', 'legal'],
            ['Remise en état d\'ordinateurs donnés', 'Nettoyer, réinstaller et tester cinq ordinateurs portables.', 'digital'],
            ['Interprétariat pendant la permanence', 'Faciliter l\'échange avec des personnes qui parlent peu français.', 'translation'],
        ]],
        ['name' => 'Prêts à faire face', 'description' => 'Aider les habitants à préparer un kit d\'urgence et un plan familial avant les intempéries.', 'skills' => ['crisis-management', 'communication'], 'missions' => [
            ['Stand au marché du samedi', 'Présenter le contenu du kit d\'urgence et distribuer la fiche mémo.', 'communication'],
            ['Atelier plan familial', 'Animer un atelier d\'une heure trente pour dix familles.', 'crisis-management'],
            ['Test de la chaîne d\'appel', 'Déclencher la chaîne d\'appel et mesurer le temps de réponse.', 'crisis-management'],
            ['Vérification des radios portatives', 'Contrôler les batteries et faire un essai de liaison entre deux points.', 'radio'],
        ]],
        ['name' => 'Vestiaire et recyclerie', 'description' => 'Trier, réparer et redistribuer vêtements, couvertures et petit mobilier.', 'skills' => ['logistics'], 'missions' => [
            ['Tri des vêtements de saison', 'Trier par taille et écarter ce qui n\'est pas réutilisable.', null],
            ['Atelier de réparation textile', 'Recoudre boutons et fermetures avec le matériel sur place.', 'teaching'],
            ['Livraison de mobilier à une famille', 'Charger, transporter et monter un lit et une table.', 'driving'],
            ['Tenue du vestiaire', 'Accueillir les familles sur rendez-vous et les aider à choisir.', null],
        ]],
        ['name' => 'Soutien scolaire et lecture', 'description' => 'Accompagner les enfants du quartier après l\'école, deux fois par semaine.', 'skills' => ['teaching'], 'missions' => [
            ['Aide aux devoirs du lundi', 'Accompagner un groupe de quatre élèves de primaire.', 'teaching'],
            ['Lecture à voix haute à la médiathèque', 'Choisir trois albums et animer une lecture de 40 minutes.', null],
            ['Goûter et accueil des familles', 'Préparer le goûter et échanger avec les parents.', null],
        ]],
        ['name' => 'Hygiène et eau potable', 'description' => 'Sensibiliser au lavage des mains et à la conservation de l\'eau dans les écoles et les centres de santé.', 'skills' => ['water-sanitation', 'teaching'], 'missions' => [
            ['Séance lavage des mains en école primaire', 'Démonstration, chanson et installation d\'un point d\'eau.', 'water-sanitation'],
            ['Contrôle des points d\'eau', 'Relever l\'état de dix points d\'eau et signaler les réparations à prévoir.', 'water-sanitation'],
            ['Affiches en langues locales', 'Traduire et relire quatre affiches de prévention.', 'translation'],
            ['Formation des relais de quartier', 'Former douze relais à la conservation de l\'eau à domicile.', 'teaching'],
        ]],
        ['name' => 'Tables ouvertes', 'description' => 'Un repas partagé par mois, préparé avec les habitants, pour rompre l\'isolement.', 'skills' => ['cooking'], 'missions' => [
            ['Cuisine du repas partagé', 'Préparer un plat et un dessert pour 60 personnes, règles d\'hygiène rappelées sur place.', 'cooking'],
            ['Service en salle', 'Mettre le couvert, servir et ranger avec l\'équipe.', null],
            ['Invitation des voisins', 'Déposer les invitations et appeler les personnes isolées.', 'communication'],
        ]],
        ['name' => 'Recherche de partenaires', 'description' => 'Trouver des soutiens locaux et tenir à jour le suivi des dons.', 'skills' => ['fundraising', 'communication'], 'missions' => [
            ['Rédaction d\'un dossier de subvention', 'Rassembler les pièces et rédiger la présentation du projet.', 'fundraising'],
            ['Rencontre avec les commerçants', 'Présenter l\'association à dix commerces du quartier.', 'communication'],
            ['Suivi des reçus de dons', 'Vérifier les reçus émis et relancer les pièces manquantes.', 'accounting'],
        ]],
        ['name' => 'Accueil des nouveaux arrivants', 'description' => 'Faciliter les premiers pas : repérage du quartier, conversation, démarches.', 'skills' => ['translation', 'legal'], 'missions' => [
            ['Atelier de conversation', 'Animer une heure de conversation sur la vie quotidienne.', 'translation'],
            ['Visite guidée du quartier', 'Montrer la mairie, la bibliothèque, le centre de santé et les transports.', null],
            ['Accompagnement à un rendez-vous', 'Accompagner une personne à la mairie, sans parler à sa place.', 'legal'],
            ['Constitution des livrets d\'accueil', 'Assembler 50 livrets et vérifier les adresses.', null],
        ]],
        ['name' => 'Poste de secours associatif', 'description' => 'Tenir un point d\'accueil et d\'alerte lors des événements de quartier, en lien avec les secours.', 'skills' => ['first-aid', 'radio'], 'missions' => [
            ['Point d\'accueil de la fête de quartier', 'Accueil, petits soins et alerte des secours si besoin.', 'first-aid'],
            ['Liaisons radio de la course solidaire', 'Tenir le poste central et noter les messages.', 'radio'],
            ['Révision des trousses de secours', 'Contrôler les dates et compléter les trousses.', 'first-aid'],
        ]],
        ['name' => 'Jardin partagé', 'description' => 'Cultiver ensemble une parcelle et partager les récoltes avec l\'épicerie solidaire.', 'skills' => ['logistics', 'teaching'], 'missions' => [
            ['Chantier de printemps', 'Désherber, pailler et réparer les bacs.', null],
            ['Atelier semis avec les enfants', 'Préparer 30 godets et expliquer l\'arrosage.', 'teaching'],
            ['Récolte et livraison à l\'épicerie', 'Récolter, peser et livrer avant midi.', 'logistics'],
        ]],
    ];
}
