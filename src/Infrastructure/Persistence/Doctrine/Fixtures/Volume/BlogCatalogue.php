<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Fixtures\Volume;

/**
 * Articles of the public sites in the volume data. Imaginary events, advice of common sense; every
 * illustration is one of those drawn for the demo.
 */
final class BlogCatalogue
{
    /** Categories added to each site: slug => names by language. */
    public const array CATEGORIES = [
        'ADESS-FR' => ['sante' => ['fr' => 'Santé'], 'numerique' => ['fr' => 'Numérique solidaire']],
        'ADESS-BE' => ['vie-associative' => ['fr' => 'Vie associative', 'nl' => 'Verenigingsleven'], 'climat' => ['fr' => 'Climat', 'nl' => 'Klimaat']],
        'ADESS-CI' => ['prevention' => ['fr' => 'Prévention'], 'sante' => ['fr' => 'Santé'], 'vie-associative' => ['fr' => 'Vie associative']],
        'ADESS-SN' => ['prevention' => ['fr' => 'Prévention'], 'climat' => ['fr' => 'Climat'], 'vie-associative' => ['fr' => 'Vie associative']],
        'ADESS-CM' => ['prevention' => ['fr' => 'Prévention', 'en' => 'Prevention'], 'sante' => ['fr' => 'Santé', 'en' => 'Health'], 'vie-associative' => ['fr' => 'Vie associative', 'en' => 'Community life']],
        'ADESS-CA' => ['prevention' => ['fr' => 'Prévention', 'en' => 'Prevention'], 'climat' => ['fr' => 'Climat', 'en' => 'Climate'], 'vie-associative' => ['fr' => 'Vie associative', 'en' => 'Community life']],
        'ADESS-CH' => ['prevention' => ['fr' => 'Prévention', 'de' => 'Vorsorge'], 'climat' => ['fr' => 'Climat', 'de' => 'Klima']],
    ];

    /**
     * What becomes of an article: published, in review, sent back, scheduled, unpublished, revised or
     * restored; "published" when nothing is said. A translation is online with its original.
     *
     * @var array<string, non-empty-list<array{title: string, category: string, tags: list<string>, image: string, text: string, state?: string, language?: string, translation?: array{string, string, string}}>>
     */
    public const array ARTICLES = [
        'ADESS-FR' => [
            ['title' => 'Six bons réflexes quand la vigilance passe à l\'orange', 'category' => 'climat', 'tags' => ['alerte', 'intemperies'], 'image' => 'canicule', 'text' => "S'informer, reporter ses déplacements, prévenir ses proches, charger son téléphone, préparer une lampe, prendre des nouvelles des voisins.\n\nSix gestes simples, à relire avant chaque épisode."],
            ['title' => 'Une matinée avec l\'équipe du tri', 'category' => 'vie-associative', 'tags' => ['benevolat', 'collecte'], 'image' => 'collecte', 'text' => "À 9 h, les cartons s'empilent déjà. L'équipe trie par taille, écarte ce qui est abîmé et prépare les rayons du vestiaire.\n\nÀ midi, tout est étiqueté. « On repart fatigués, mais on voit le résultat », sourit une bénévole."],
            ['title' => 'Brûlures : les premiers gestes', 'category' => 'premiers-secours', 'tags' => ['secours', 'maison'], 'image' => 'gestes', 'text' => "Refroidir à l'eau tempérée qui ruisselle, sans attendre, retirer bijoux et vêtements s'ils ne collent pas, protéger, puis demander un avis médical.\n\nNi glace, ni beurre, ni pommade sans avis.", 'state' => 'revised'],
            ['title' => 'Premiers pas en ligne : la permanence du jeudi', 'category' => 'numerique', 'tags' => ['numerique', 'droits'], 'image' => 'guide', 'text' => "Créer une adresse, retrouver un mot de passe, remplir un formulaire : chaque jeudi, l'équipe accompagne sans faire à la place.\n\nVenez avec vos papiers et votre téléphone."],
            ['title' => 'Le défibrillateur près de chez vous', 'category' => 'premiers-secours', 'tags' => ['secours', 'arret-cardiaque'], 'image' => 'mains', 'text' => "Mairie, gymnase, pharmacie, gare : prenez cinq minutes pour repérer l'appareil le plus proche de chez vous et de votre travail.\n\nLe jour où il faudra l'aller chercher, vous gagnerez du temps."],
            ['title' => 'Chauffage d\'appoint : ce qu\'il faut vérifier', 'category' => 'prevention', 'tags' => ['hiver', 'chauffage'], 'image' => 'monoxyde', 'text' => "Un appareil à combustion ne s'utilise pas en continu ni dans une pièce fermée. Aérez dix minutes par jour et laissez les grilles de ventilation libres."],
            ['title' => 'Retour sur le forum des associations', 'category' => 'vie-associative', 'tags' => ['benevolat', 'evenement'], 'image' => 'benevole', 'text' => "Deux jours de rencontres, des démonstrations et beaucoup de questions sur le temps à donner.\n\nMerci à toutes les personnes venues échanger avec l'équipe."],
            ['title' => 'Se laver les mains, vraiment', 'category' => 'sante', 'tags' => ['hygiene', 'ecole'], 'image' => 'enfants', 'text' => "De l'eau, du savon, trente secondes, sans oublier les pouces et le bout des doigts.\n\nNos fiches illustrées sont à la disposition des écoles."],
            ['title' => 'Bien aérer son logement en hiver', 'category' => 'sante', 'tags' => ['hiver', 'maison'], 'image' => 'neige', 'text' => "Dix minutes par jour, fenêtres grandes ouvertes et chauffage baissé : l'air se renouvelle sans refroidir les murs."],
            ['title' => 'Écouter avant d\'orienter', 'category' => 'vie-associative', 'tags' => ['accueil', 'formation'], 'image' => 'benevole', 'text' => "Reformuler, laisser des silences, ne pas promettre : trois repères travaillés pendant l'atelier du mois.\n\nLa prochaine session est ouverte à tous les bénévoles."],
            ['title' => 'Orage : où s\'abriter ?', 'category' => 'climat', 'tags' => ['orage', 'intemperies'], 'image' => 'canicule', 'text' => "Un bâtiment en dur ou une voiture fermée protègent. Un arbre isolé, un abri ouvert ou une crête, non.\n\nÀ l'intérieur, débranchez les appareils sensibles avant l'orage."],
            ['title' => 'Le kit d\'urgence, saison après saison', 'category' => 'prevention', 'tags' => ['kit-urgence', 'famille'], 'image' => 'kit', 'text' => "Piles, eau, médicaments : tout a une date. Fixez un rendez-vous à chaque changement d'heure pour vérifier votre sac."],
            ['title' => 'Des ordinateurs qui repartent pour un tour', 'category' => 'numerique', 'tags' => ['numerique', 'reemploi'], 'image' => 'collecte', 'text' => "Nettoyés, réinstallés, testés : les ordinateurs donnés retrouvent une deuxième vie auprès de familles et d'étudiants."],
            ['title' => 'Malaise : comment donner l\'alerte', 'category' => 'premiers-secours', 'tags' => ['secours', 'alerte'], 'image' => 'gestes', 'text' => "Dire qui appelle, où l'on se trouve, ce que l'on voit, puis écouter les consignes sans raccrocher.\n\nLe 112 fonctionne dans toute l'Union européenne.", 'state' => 'restored'],
            ['title' => 'Chutes à la maison : repérer les pièges', 'category' => 'prevention', 'tags' => ['seniors', 'maison'], 'image' => 'enfants', 'text' => "Un tapis qui glisse, un fil qui traverse, une ampoule grillée : faites le tour du logement avec un proche."],
            ['title' => 'Un repas partagé pour finir l\'année', 'category' => 'vie-associative', 'tags' => ['solidarite', 'evenement'], 'image' => 'mains', 'text' => "Soixante convives, une grande table et trois soupes : le repas de quartier a tenu ses promesses.\n\nLe prochain aura lieu au printemps."],
            ['title' => 'Apprendre à nager : pourquoi commencer tôt', 'category' => 'prevention', 'tags' => ['enfants', 'eau'], 'image' => 'enfants', 'text' => "Savoir nager ne dispense jamais de surveiller. Un adulte désigné garde les yeux sur l'eau, sans téléphone."],
            ['title' => 'Ancienne page : horaires d\'été', 'category' => 'vie-associative', 'tags' => ['horaires'], 'image' => 'guide', 'text' => 'Horaires de la permanence pendant l\'été. Cette page n\'est plus à jour.', 'state' => 'unpublished'],
            ['title' => 'Portrait : trente ans d\'engagement', 'category' => 'vie-associative', 'tags' => ['benevolat', 'portrait'], 'image' => 'benevole', 'text' => "Portrait imaginaire d'un bénévole : ses débuts, ses doutes et ce qui le fait revenir chaque semaine.", 'state' => 'in_review'],
            ['title' => 'Bilan de la campagne d\'automne', 'category' => 'sante', 'tags' => ['prevention', 'bilan'], 'image' => 'guide', 'text' => 'Premiers éléments du bilan, à compléter avec les chiffres des équipes.', 'state' => 'sent_back'],
            ['title' => 'Neige et verglas : marcher sans tomber', 'category' => 'climat', 'tags' => ['hiver', 'intemperies'], 'image' => 'neige', 'text' => "Petits pas, mains libres, semelles crantées et chemin dégagé devant chez soi.\n\nEn cas de doute, reportez votre sortie.", 'state' => 'scheduled_soon'],
            ['title' => 'Programme des formations du printemps', 'category' => 'premiers-secours', 'tags' => ['formation', 'secours'], 'image' => 'gestes', 'text' => 'Dates, lieux et inscriptions : tout le programme des initiations du printemps.', 'state' => 'scheduled_later'],
            ['title' => 'Idées pour la journée des bénévoles', 'category' => 'vie-associative', 'tags' => ['evenement'], 'image' => 'benevole', 'text' => 'Notes de travail : lieu, intervenants, budget.', 'state' => 'draft'],
            ['title' => 'Fraîcheur en ville : carte des lieux ouverts', 'category' => 'climat', 'tags' => ['canicule', 'solidarite'], 'image' => 'canicule', 'text' => "Bibliothèques, églises, parcs et salles rafraîchies : les bénévoles ont repéré les lieux où faire une pause quand il fait très chaud."],
        ],
        'ADESS-BE' => [
            ['title' => 'Tempête : préparer sa maison', 'category' => 'climat', 'tags' => ['tempete', 'maison'], 'image' => 'kit', 'text' => "Rentrez ce qui peut s'envoler, fermez les volets et gardez une lampe à portée de main.", 'translation' => ['nl', 'Storm: bereid je huis voor', "Haal binnen wat kan wegwaaien, sluit de luiken en hou een lamp bij de hand."]],
            ['title' => 'Une journée portes ouvertes réussie', 'category' => 'vie-associative', 'tags' => ['evenement', 'benevolat'], 'image' => 'benevole', 'text' => "Visites, démonstrations et café partagé : merci aux équipes de Bruxelles et de Gand.", 'translation' => ['nl', 'Een geslaagde opendeurdag', 'Rondleidingen, demonstraties en koffie: dank aan de teams van Brussel en Gent.']],
            ['title' => 'Vélo en hiver : être vu', 'category' => 'prevention', 'tags' => ['hiver', 'velo'], 'image' => 'neige', 'text' => "Éclairage avant et arrière, gilet clair et freins vérifiés avant de partir."],
            ['title' => 'Ateliers de premiers gestes à Liège', 'category' => 'vie-associative', 'tags' => ['formation', 'secours'], 'image' => 'gestes', 'text' => 'Trois dates sont prévues au printemps. Inscriptions à venir.', 'state' => 'in_review'],
            ['title' => 'Fortes chaleurs : penser aux voisins', 'category' => 'climat', 'tags' => ['canicule', 'solidarite'], 'image' => 'canicule', 'text' => "Un appel, une bouteille d'eau, une visite en fin de journée : de petites attentions qui comptent."],
        ],
        'ADESS-CI' => [
            ['title' => 'Saison des pluies : dégager les caniveaux', 'category' => 'prevention', 'tags' => ['pluies', 'quartier'], 'image' => 'kit', 'text' => "Avant les grosses pluies, chaque cour nettoie son caniveau et met ses affaires en hauteur.\n\nLes comités de quartier prêtent pelles et brouettes."],
            ['title' => 'Dormir sous moustiquaire', 'category' => 'sante', 'tags' => ['paludisme', 'famille'], 'image' => 'guide', 'text' => "Bien fixée, sans trou et bordée sous le matelas : la moustiquaire protège toute la nuit.\n\nEn cas de fièvre, consultez sans attendre."],
            ['title' => 'Eau propre à la maison', 'category' => 'sante', 'tags' => ['eau', 'hygiene'], 'image' => 'mains', 'text' => "Un récipient fermé, une louche propre et des mains lavées avant de se servir."],
            ['title' => 'Les relais de quartier se forment', 'category' => 'vie-associative', 'tags' => ['formation', 'benevolat'], 'image' => 'benevole', 'text' => "Douze relais ont suivi deux jours d'atelier à Abidjan. Ils animeront des causeries dans leurs quartiers."],
            ['title' => 'Rentrée solidaire à Bouaké', 'category' => 'vie-associative', 'tags' => ['ecole', 'collecte'], 'image' => 'collecte', 'text' => "Cahiers, cartables et uniformes : la collecte a permis d'équiper de nombreux élèves.", 'state' => 'revised'],
            ['title' => 'Harmattan : protéger ses yeux et sa peau', 'category' => 'prevention', 'tags' => ['harmattan', 'sante'], 'image' => 'canicule', 'text' => 'Boire, hydrater sa peau, couvrir le nez des enfants quand la poussière est forte.', 'state' => 'scheduled_soon'],
        ],
        'ADESS-SN' => [
            ['title' => 'Inondations à Dakar : les bons réflexes', 'category' => 'climat', 'tags' => ['inondation', 'quartier'], 'image' => 'kit', 'text' => "Couper le courant si l'eau entre, monter les denrées, ne pas traverser une rue inondée à pied ou en charrette."],
            ['title' => 'Le thé des bénévoles', 'category' => 'vie-associative', 'tags' => ['benevolat', 'accueil'], 'image' => 'benevole', 'text' => "Trois verres de thé pour présenter les missions et répondre aux questions : c'est le nouveau rendez-vous du vendredi."],
            ['title' => 'Feux de cuisine : prévenir les brûlures', 'category' => 'prevention', 'tags' => ['enfants', 'maison'], 'image' => 'gestes', 'text' => "Un foyer surélevé, un espace interdit aux tout-petits et de l'eau à proximité."],
            ['title' => 'Reboiser la cour de l\'école', 'category' => 'climat', 'tags' => ['ecole', 'environnement'], 'image' => 'enfants', 'text' => "Quarante plants et une équipe d'élèves responsables de l'arrosage."],
            ['title' => 'Préparer la prochaine saison', 'category' => 'vie-associative', 'tags' => ['organisation'], 'image' => 'guide', 'text' => 'Notes de travail à compléter.', 'state' => 'draft'],
        ],
        'ADESS-CM' => [
            ['title' => 'Bien conserver les aliments par temps chaud', 'category' => 'sante', 'tags' => ['alimentation', 'hygiene'], 'image' => 'collecte', 'text' => "Cuisiner la juste quantité, couvrir, réchauffer à cœur et ne pas garder un plat laissé à l'air libre.", 'translation' => ['en', 'Keeping food safe in hot weather', 'Cook the right amount, cover it, reheat it thoroughly and do not keep a dish left in the open.']],
            ['title' => 'Moto-taxi : le casque pour deux', 'category' => 'prevention', 'tags' => ['route', 'jeunes'], 'image' => 'enfants', 'text' => "Le conducteur et le passager : chacun son casque, attaché.", 'translation' => ['en', 'Motorbike taxis: a helmet for both', 'The driver and the passenger: one helmet each, fastened.']],
            ['title' => 'Réunion des équipes de Douala et Yaoundé', 'category' => 'vie-associative', 'tags' => ['benevolat'], 'image' => 'benevole', 'text' => "Une journée pour partager les outils et fixer trois priorités communes."],
            ['title' => 'Campagne de lavage des mains', 'category' => 'sante', 'tags' => ['hygiene', 'ecole'], 'image' => 'mains', 'text' => 'Bilan en cours de rédaction.', 'state' => 'sent_back'],
        ],
        'ADESS-CA' => [
            ['title' => 'Panne en plein hiver : 72 heures d\'autonomie', 'category' => 'prevention', 'tags' => ['hiver', 'kit-urgence'], 'image' => 'neige', 'text' => "Eau, nourriture, couvertures, lampe et radio : de quoi tenir trois jours à la maison.\n\nN'utilisez jamais un barbecue ou une génératrice à l'intérieur.", 'translation' => ['en', 'Winter outage: be ready for 72 hours', "Water, food, blankets, a lamp and a radio: enough for three days at home.\n\nNever use a barbecue or a generator indoors."]],
            ['title' => 'Fumée des feux de forêt : se protéger', 'category' => 'climat', 'tags' => ['feux', 'sante'], 'image' => 'canicule', 'text' => "Suivre la qualité de l'air, fermer les fenêtres et limiter les efforts dehors.", 'translation' => ['en', 'Wildfire smoke: protect yourself', 'Check the air quality, close the windows and limit outdoor effort.']],
            ['title' => 'Corvée collective au jardin communautaire', 'category' => 'vie-associative', 'tags' => ['jardin', 'benevolat'], 'image' => 'benevole', 'text' => "Vingt personnes, six bacs réparés et une soupe chaude pour finir.", 'translation' => ['en', 'Work party at the community garden', 'Twenty people, six planters repaired and a hot soup to finish.']],
            ['title' => 'Glace mince : s\'informer avant de s\'aventurer', 'category' => 'prevention', 'tags' => ['hiver', 'eau'], 'image' => 'neige', 'text' => "L'épaisseur varie d'un endroit à l'autre. Sans information locale fiable, on reste sur la rive.", 'state' => 'scheduled_later'],
        ],
        'ADESS-CH' => [
            ['title' => 'Avalanches : lire le bulletin avant de partir', 'category' => 'prevention', 'tags' => ['montagne', 'hiver'], 'image' => 'neige', 'text' => "Consulter le bulletin du jour, partir accompagné et renoncer si les conditions changent.", 'translation' => ['de', 'Lawinen: das Bulletin vor der Tour lesen', 'Das Tagesbulletin lesen, nicht allein gehen und umkehren, wenn sich die Bedingungen ändern.']],
            ['title' => 'Orages d\'été en altitude', 'category' => 'climat', 'tags' => ['montagne', 'orage'], 'image' => 'canicule', 'text' => "Partir tôt, surveiller le ciel et quitter les crêtes avant l'après-midi."],
            ['title' => 'Provisions de secours : la liste', 'category' => 'prevention', 'tags' => ['kit-urgence', 'famille'], 'image' => 'kit', 'text' => "De l'eau et des aliments qui se gardent, pour une semaine environ, à renouveler au fil du temps.", 'translation' => ['de', 'Notvorrat: die Liste', 'Wasser und haltbare Lebensmittel für ungefähr eine Woche, laufend erneuert.']],
            ['title' => 'Soirée d\'information à Lausanne', 'category' => 'prevention', 'tags' => ['evenement'], 'image' => 'benevole', 'text' => 'Programme de la soirée, en attente de confirmation de la salle.', 'state' => 'in_review'],
        ],
    ];
}
