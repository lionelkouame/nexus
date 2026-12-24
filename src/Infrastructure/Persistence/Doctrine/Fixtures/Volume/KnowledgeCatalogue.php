<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

/**
 * Texts of the knowledge articles, the exercises and the studies of the volume data: advice of
 * common sense, imaginary scenarios and imaginary results.
 */
final class KnowledgeCatalogue
{
    /** @var non-empty-list<array{string, string, non-empty-list<string>}> */
    public const array ARTICLES = [
        ['Préparer une maraude', "Composer une équipe d'au moins trois personnes, désigner un référent et prévenir de l'itinéraire.\n\nVérifier le véhicule, les boissons chaudes, les kits d'hygiène et les téléphones chargés.\n\nPrévoir un temps d'échange au retour.", ['volunteering', 'housing']],
        ['Tenir une permanence d\'accueil', "Ouvrir dix minutes en avance, disposer les sièges pour préserver la confidentialité et afficher les horaires.\n\nReformuler la demande avant de répondre, orienter plutôt que promettre.\n\nNe noter que ce qui est utile au suivi.", ['volunteering', 'digital-inclusion']],
        ['Composer un kit d\'urgence familial', "Eau, nourriture qui se conserve, lampe, radio à piles, trousse de secours, vêtements chauds, copies des papiers.\n\nRanger le tout dans un sac accessible à tous et le vérifier deux fois par an.", ['emergency', 'health']],
        ['Organiser une chaîne d\'appel', "Limiter chaque maillon à cinq appels, prévoir un remplaçant par personne et un message unique.\n\nTester la chaîne deux fois par an et noter le temps total.", ['emergency', 'governance']],
        ['Accueillir des personnes dans un gymnase', "Séparer les espaces : accueil, repos, repas, enfants.\n\nPrévoir un registre d'entrée, l'éclairage de nuit, des multiprises et un coin calme.\n\nNommer un responsable par espace.", ['housing', 'emergency']],
        ['Animer un atelier de premiers gestes', "Groupes de dix personnes au plus, une démonstration, puis chacun pratique.\n\nInsister sur l'alerte : dire où l'on est, ce qui se passe et ne pas raccrocher le premier.\n\nNettoyer le matériel entre deux participants.", ['first-aid', 'youth']],
        ['Conserver la chaîne du froid', "Relever la température à la réception et noter l'heure.\n\nTransporter en contenants isothermes et refuser ce qui a été décongelé.\n\nEn cas de doute, jeter.", ['food-aid', 'health']],
        ['Prévenir l\'épuisement des bénévoles', "Limiter le nombre de missions par semaine, organiser les remplacements et prévoir un temps de parole mensuel.\n\nRappeler qu'il est normal de dire non.", ['volunteering', 'health']],
        ['Écrire une fiche de retour d\'expérience', "Décrire les faits, puis ce qui a bien fonctionné, puis ce qui est à améliorer.\n\nUne action, un responsable, une date.\n\nNe citer aucune personne aidée.", ['governance', 'emergency']],
        ['Aider à une démarche en ligne sans prendre la main', "Laisser la personne au clavier, expliquer chaque étape et ne jamais noter son mot de passe.\n\nImprimer ou envoyer le récapitulatif avant de fermer la session.", ['digital-inclusion']],
        ['Préparer un point d\'eau par forte chaleur', "Choisir un lieu à l'ombre et accessible, prévoir des gobelets réutilisables et un affichage clair.\n\nRelever les bénévoles toutes les deux heures.", ['climate', 'health']],
        ['Organiser une collecte de vêtements', "Annoncer ce qui est accepté, prévoir le tri dès la réception et des cartons étiquetés par taille.\n\nTrouver à l'avance une solution pour ce qui n'est pas réutilisable.", ['volunteering']],
        ['Choisir un local d\'activité', "Accessibilité, sanitaires, issues de secours, horaires, assurance, voisinage.\n\nVisiter à l'heure où le local sera utilisé.", ['governance', 'housing']],
        ['Préparer une assemblée générale', "Fixer la date, envoyer la convocation dans le délai prévu par les statuts, préparer les comptes et la feuille de présence.\n\nPrévoir un temps pour les questions.", ['governance']],
        ['Parler des risques avec les enfants', "Partir de situations du quotidien, utiliser le jeu et éviter les images qui font peur.\n\nTerminer par un geste simple que chacun sait faire.", ['youth', 'first-aid']],
        ['Rédiger un message d\'alerte', "Une information par phrase : ce qui se passe, où, ce qu'il faut faire, où se renseigner.\n\nFaire relire par une seconde personne, dater le message.", ['emergency']],
        ['Installer un point de lavage des mains', "Un récipient fermé avec robinet, du savon, un seau pour l'eau usée et un affichage illustré.\n\nDésigner la personne qui remplit et nettoie.", ['health', 'youth']],
        ['Travailler avec un interprète bénévole', "S'adresser à la personne et non à l'interprète, faire des phrases courtes et vérifier la compréhension.\n\nRappeler la confidentialité avant de commencer.", ['digital-inclusion', 'volunteering']],
        ['Tenir une caisse solidaire', "Compter la caisse à l'ouverture et à la fermeture, à deux.\n\nNoter chaque opération et déposer l'excédent le jour même.", ['governance', 'food-aid']],
        ['Sécuriser un poste de secours associatif', "Repérer l'accès des secours, vérifier les trousses et la liaison radio.\n\nTenir une main courante avec les heures.", ['first-aid', 'emergency']],
        ['Préparer un quartier aux inondations', "Repérer les points bas, les personnes à prévenir en premier et les lieux de repli.\n\nAfficher les consignes dans les halls et faire un essai par an.", ['climate', 'emergency']],
        ['Constituer un vestiaire', "Recevoir sur rendez-vous, laisser choisir et prévoir une cabine.\n\nTenir un stock court : ce qui ne part pas en trois mois est redistribué.", ['volunteering']],
        ['Cuisiner pour soixante personnes', "Choisir une recette simple, calculer les quantités, étiqueter les allergènes et servir chaud.\n\nGarder un plat témoin et noter les températures.", ['food-aid']],
        ['Suivre un don de matériel', "Noter la provenance, l'état et la destination.\n\nRemettre un reçu et mettre à jour l'inventaire partagé.", ['governance']],
        ['Accompagner une personne à un rendez-vous', "Convenir avant de ce qu'elle souhaite dire ou taire, arriver en avance et ne pas parler à sa place.\n\nReprendre ensemble la suite à donner.", ['digital-inclusion']],
        ['Se protéger pendant une tempête', "Rentrer les objets qui peuvent s'envoler, rester à l'intérieur et charger les téléphones.\n\nAprès l'épisode, ne pas toucher aux câbles tombés à terre.", ['climate']],
        ['Lancer un jardin partagé', "Faire analyser le sol, partager les règles d'arrosage et tenir un calendrier.\n\nPrévoir un lieu fermé pour les outils.", ['climate', 'youth']],
        ['Évaluer un projet avec les participants', "Trois questions suffisent : qu'est-ce qui a servi, qu'est-ce qui a manqué, que changer.\n\nRendre les réponses au groupe avant de décider.", ['governance', 'volunteering']],
    ];

    /** @var non-empty-list<array{title: string, scenario: string, injects: non-empty-list<array{string, string, int}>, lessons: non-empty-list<array{string, string}>}> */
    public const array EXERCISES = [
        ['title' => 'Coupure d\'électricité prolongée', 'scenario' => 'Scénario fictif : une panne prive un quartier d\'électricité pendant deux jours en hiver.', 'injects' => [
            ['Premiers appels', 'Trois personnes âgées signalent qu\'elles n\'ont plus de chauffage.', 15],
            ['Local indisponible', 'Le local habituel est lui aussi privé de courant.', 45],
            ['Annonce de prolongation', 'Le retour du courant est annoncé pour le lendemain soir.', 90],
        ], 'lessons' => [['strength', 'Les binômes de visite étaient formés en dix minutes.'], ['improvement', 'Tenir une liste papier des personnes à appeler, à jour chaque trimestre.']]],
        ['title' => 'Évacuation d\'une école', 'scenario' => 'Scénario fictif : une odeur suspecte oblige à évacuer une école et à accueillir 120 élèves dans une salle voisine.', 'injects' => [
            ['Appel de la direction', 'La directrice demande un lieu d\'accueil pour deux heures.', 10],
            ['Parents inquiets', 'Une trentaine de parents se présentent à l\'entrée.', 35],
            ['Retour autorisé', 'Le retour en classe est autorisé.', 80],
        ], 'lessons' => [['improvement', 'Prévoir un point d\'accueil séparé pour les parents.'], ['strength', 'Le registre d\'entrée a permis de retrouver chaque classe.'], ['improvement', 'Préparer un message type à envoyer aux familles.']]],
        ['title' => 'Vague de froid', 'scenario' => 'Scénario fictif : températures très basses pendant une semaine, ouverture d\'une halte de nuit.', 'injects' => [
            ['Demande de renfort', 'La halte de nuit manque de deux personnes pour ce soir.', 20],
            ['Stock de couvertures', 'Il reste douze couvertures pour vingt personnes.', 60],
        ], 'lessons' => [['improvement', 'Fixer un seuil d\'alerte sur le stock de couvertures.'], ['strength', 'Les relèves ont été tenues toute la nuit.']]],
        ['title' => 'Inondation d\'un sous-sol associatif', 'scenario' => 'Scénario fictif : le stock est menacé par une montée d\'eau rapide.', 'injects' => [
            ['Alerte du gardien', 'L\'eau atteint cinq centimètres dans la réserve.', 5],
            ['Accès bloqué', 'La rampe n\'est plus praticable avec un chariot.', 25],
            ['Offre d\'aide', 'Un commerçant propose un garage pour stocker.', 50],
        ], 'lessons' => [['improvement', 'Stocker les denrées à cinquante centimètres du sol au moins.'], ['strength', 'La liste des partenaires de stockage était à jour.']]],
        ['title' => 'Afflux à une distribution', 'scenario' => 'Scénario fictif : deux fois plus de familles que prévu se présentent à une distribution.', 'injects' => [
            ['File dans la rue', 'La file atteint le trottoir d\'en face.', 10],
            ['Rupture de stock', 'Il manque des produits pour bébés.', 40],
        ], 'lessons' => [['improvement', 'Prévoir un second circuit de distribution et un signaleur.'], ['strength', 'L\'accueil a gardé un ton calme et clair.']]],
        ['title' => 'Panne des moyens de communication', 'scenario' => 'Scénario fictif : téléphonie et internet indisponibles pendant six heures.', 'injects' => [
            ['Perte du réseau', 'Plus aucun téléphone ne passe.', 0],
            ['Message par radio', 'Un message partiel arrive par radio : lieu inaudible.', 30],
            ['Retour partiel', 'Les messages écrits passent de nouveau.', 120],
        ], 'lessons' => [['improvement', 'Fixer à l\'avance deux lieux de rendez-vous sans téléphone.'], ['improvement', 'Entraîner quatre personnes de plus à la radio.']]],
    ];

    /** @var non-empty-list<array{string, string, string}> */
    public const array STUDIES = [
        ['Accès à l\'eau pendant les fortes chaleurs', 'Où manque-t-il des points d\'eau en été dans les quartiers suivis ?', 'Étude fictive. Les relevés imaginaires montrent trois secteurs à plus de dix minutes à pied d\'un point d\'eau. Deux points temporaires sont proposés, avec relève des bénévoles toutes les deux heures.'],
        ['Isolement des personnes âgées', 'Comment repérer sans intrusion les personnes qui souhaitent être appelées ?', 'Étude fictive. Le bouche-à-oreille des commerçants fonctionne mieux que l\'affichage. Une fiche d\'inscription courte, remise en main propre, est recommandée.'],
        ['Usage du kit d\'urgence dans les foyers', 'Les familles gardent-elles leur kit d\'urgence à jour ?', 'Étude fictive. Un rappel par saison et une liste aimantée suffisent à doubler le nombre de kits vérifiés dans l\'échantillon imaginaire.'],
        ['Transport vers les distributions', 'Le transport est-il un frein pour les familles éloignées ?', 'Étude fictive. Un point relais mobile deux fois par mois répondrait à la plupart des situations décrites.'],
        ['Langues parlées aux permanences', 'De quelles langues les permanences ont-elles le plus besoin ?', 'Étude fictive. Cinq langues couvrent la grande majorité des demandes imaginaires. Un planning d\'interprètes par demi-journée est proposé.'],
        ['Réemploi des vêtements collectés', 'Que devient ce qui n\'est pas redistribué ?', 'Étude fictive. Un tri en deux temps réduit nettement les refus. Un partenariat de recyclage reste à trouver.'],
        ['Place des jeunes dans les équipes', 'Qu\'est-ce qui donne envie aux moins de 25 ans de rester ?', 'Étude fictive. Des missions courtes, un binôme stable et un retour rapide sur l\'utilité du temps donné.'],
        ['Qualité de l\'accueil téléphonique', 'Combien d\'appels restent sans réponse, et à quels moments ?', 'Étude fictive. Le créneau de midi concentre les appels perdus. Une permanence tournante est recommandée.'],
    ];

    public const array SUMMARIES = [
        'Résumé proposé : préparer à l\'avance, répartir les rôles et prévoir un temps de bilan.',
        'Résumé proposé : l\'essentiel tient en trois points, à vérifier avant de commencer.',
        'Résumé proposé : une organisation simple, un responsable désigné et un suivi écrit.',
        'Résumé proposé : la prévention repose sur des gestes courts, répétés deux fois par an.',
    ];
}
