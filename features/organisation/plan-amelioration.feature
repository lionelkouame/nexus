# language: fr
@organisation
Fonctionnalité: Plan d'amélioration d'une organisation
  Afin de suivre ma préparation sans qu'un tiers décide à ma place
  En tant que représentant d'une organisation adhérente
  Je veux décider des suggestions reçues et suivre les actions acceptées dans une liste unique

  Contexte:
    Étant donné le réseau suivant existe :
      | code      | nom                 | type           | pays | langues |
      | ADESS-INT | ADESS International | internationale |      | en,fr   |
      | ADESS-FR  | ADESS France        | nationale      | FR   | fr      |
    Et les comptes suivants existent :
      | email            | nom                 | statut | administrateur | double authentification |
      | marc@adess.test  | Marc Administrateur | actif  | non            | oui                     |
      | paule@adess.test | Paule Présidente    | actif  | non            | oui                     |
      | olga@adess.test  | Olga Représentante  | actif  | non            | non                     |
      | omar@adess.test  | Omar Utilisateur    | actif  | non            | non                     |
      | lea@adess.test   | Léa Bénévole        | actif  | non            | non                     |
    Et les habilitations suivantes existent :
      | email           | structure | rôle           |
      | marc@adess.test | ADESS-FR  | administrateur |
      | lea@adess.test  | ADESS-FR  | membre         |
    Et les mandats suivants existent :
      | email            | structure | fonction  |
      | paule@adess.test | ADESS-FR  | président |
    Et je suis connecté en tant que "marc@adess.test"
    Et je suis sur la page "/fr/structures/{structure_ADESS_FR}/organisations"
    Quand je remplis "Nom de l'organisation" avec "Alpha fictive"
    Et je remplis "Identifiant légal" avec "FICTIF-001"
    Et je soumets le formulaire avec le bouton "Enregistrer l'organisation"
    Alors je vois "L'organisation est enregistrée ; elle reste à admettre."
    Quand je clique sur le lien "Alpha fictive"
    Et je mémorise l'adresse de la page sous "dossier"
    Et je remplis "note" avec "Convention fictive n° 1"
    Et je soumets le formulaire avec le bouton "Admettre l'organisation"
    Alors je vois "L'organisation est admise."
    Quand je remplis "Adresse électronique du compte" avec "olga@adess.test"
    Et je remplis "Référence de la preuve de désignation" avec "Désignation fictive"
    Et je remplis "Fin de l'accès" avec "{J+90}"
    Et je soumets le formulaire avec le bouton "Enregistrer le représentant"
    Alors je vois "Le représentant est enregistré ; il doit accepter ses engagements."
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "/fr/mon-espace"
    Alors je vois "je ne partage pas mon accès"
    Quand je soumets le formulaire avec le bouton "J'accepte ces engagements"
    Alors je vois "L'accès est ouvert."
    Quand je clique sur le lien "Alpha fictive"
    Alors je vois "Espace privé · Alpha fictive"
    Quand je clique sur le lien "Plan d'amélioration"
    Alors je vois "Aucune action."
    Et je mémorise l'adresse de la page sous "plan"

  Scénario: Une suggestion acceptée ouvre une action, vérifiée sur preuve par une autre personne
    Quand je remplis "Intitulé" avec "Plan de continuité"
    Et je remplis "Contenu de la suggestion" avec "Suggestion fictive de démonstration."
    Et je soumets le formulaire avec le bouton "Ajouter au plan"
    Alors je vois "La suggestion est ajoutée au plan."
    Et je vois "Information insuffisante"
    Et je vois "Non renseigné"
    Et je vois "Aucune action."
    Quand je remplis "Justificatif attendu (1)" avec "Plan daté et signé"
    Et je soumets le formulaire avec le bouton "Accepter la suggestion 1"
    Alors je vois "La suggestion est acceptée ; une action est ouverte."
    Et je vois "Aucune échéance"
    Quand je remplis "Référence du justificatif de l'action 1" avec "Plan fictif v1"
    Et je soumets le formulaire avec le bouton "Ajouter le justificatif à l'action 1"
    Et je soumets le formulaire avec le bouton "Déclarer l'action 1 réalisée"
    Alors je vois "Réalisation déclarée, non vérifiée."
    Quand je soumets le formulaire avec le bouton "Vérifier l'action 1 sur preuve"
    Alors je vois "An action is verified by someone else"
    Et je vois "Réalisation déclarée, non vérifiée."
    Quand je soumets le formulaire avec le bouton "Clore l'action 1"
    Alors je vois "L'action est close."
    Quand je remplis "reason" avec "Référence fictive modifiée"
    Et je soumets le formulaire avec le bouton "Rouvrir l'action 1"
    Alors je vois "L'action est rouverte ; ses justificatifs sont conservés."
    Et je vois "avant réouverture"

  Scénario: L'association envoie une suggestion et n'apprend pas la décision
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{dossier}"
    Et je remplis "Intitulé" avec "Exercice annuel"
    Et je remplis "Contenu de la suggestion" avec "Suggestion fictive de l'association."
    Et je soumets le formulaire avec le bouton "Envoyer à l'organisation"
    Alors je vois "La suggestion est envoyée. L'organisation en décide seule."
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{plan}"
    Alors je vois "Envoyée par l'association"
    Quand je remplis "Motif pour la suggestion 1 (obligatoire sauf consultation)" avec "Hors de notre périmètre"
    Et je soumets le formulaire avec le bouton "Refuser la suggestion 1"
    Alors je vois "La suggestion est refusée."
    Et je vois "Aucune action."
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{dossier}"
    Alors je ne vois pas "Hors de notre périmètre"
    Quand je visite la page "{plan}"
    Alors la page répond avec le code 404

  Scénario: Une révision proche est rappelée, et la relance s'arrête une fois la révision faite
    Quand je remplis "Nom de l'élément" avec "Liste fictive des contacts"
    Et je remplis "Prochaine revue" avec "{J+5}"
    Et je soumets le formulaire avec le bouton "Programmer la révision"
    Alors je vois "La révision est programmée."
    Quand j'exécute la commande "app:plans:remind"
    Alors la commande réussit en affichant "1 reminder(s) sent."
    Quand j'exécute la commande "app:plans:remind"
    Alors la commande réussit en affichant "0 reminder(s) sent."
    Quand je visite la page "/fr/mon-espace/notifications"
    Alors je vois "Des éléments vous attendent dans le plan d'amélioration de « Alpha fictive »."
    Et je ne vois pas "Liste fictive des contacts"
    Quand je visite la page "{plan}"
    Alors je vois "échéance proche"
    Quand je remplis "Résultat de la révision 1" avec "Liste fictive à jour"
    Et je soumets le formulaire avec le bouton "Enregistrer la révision 1"
    Alors je vois "Le résultat de la révision est enregistré."
    Et je vois "Non programmée"
    Quand je visite la page "/fr/mon-espace/notifications"
    Alors je vois "0 notification(s) non lue(s)"
    Et je vois "sans objet"

  Scénario: Une référence modifiée est à réexaminer, et seule l'organisation décide de la suite
    Étant donné les comptes suivants existent :
      | email            | nom               | statut |
      | chloe@adess.test | Chloé Coordination | actif  |
    Et les habilitations suivantes existent :
      | email            | structure | rôle          |
      | chloe@adess.test | ADESS-FR  | coordinateur  |
    Et je suis connecté en tant que "chloe@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/watched-sources" avec le corps :
      """
      {"name": "Source fictive", "publisher": "Organisme fictif", "address": "https://source.example/", "territory": "France", "frequency": "monthly"}
      """
    Et je mémorise "id" sous "source"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/watched-sources/{source}/decision" avec le corps :
      """
      {"decision": "authorise"}
      """
    Étant donné je suis connecté en tant que "chloe@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/watched-sources/{source}/changes" avec le corps :
      """
      {"nature": "publication", "reference": "SIM-REF-01 v1", "summary": "Première version fictive"}
      """
    Et je mémorise "changes.0.id" sous "version_1"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/source-changes/{version_1}/decision" avec le corps :
      """
      {"decision": "validate"}
      """
    Et j'envoie une requête "POST" sur "/api/v1/source-changes/{version_1}/decision" avec le corps :
      """
      {"decision": "activate"}
      """
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{plan}"
    Et je remplis "Intitulé" avec "Plan de continuité"
    Et je remplis "Contenu de la suggestion" avec "Suggestion fictive."
    Et je sélectionne "SIM-REF-01 v1 · Source fictive" dans "Référence active de l'association"
    Et je soumets le formulaire avec le bouton "Ajouter au plan"
    Alors je vois "SIM-REF-01 v1"
    Et je ne vois pas "À réexaminer"
    Étant donné je suis connecté en tant que "chloe@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/watched-sources/{source}/changes" avec le corps :
      """
      {"nature": "modification", "reference": "SIM-REF-01 v2", "summary": "Seconde version fictive"}
      """
    Et je mémorise "changes.0.id" sous "version_2"
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{plan}"
    Alors je vois "À réexaminer"
    Et je vois "Contenu non validé"
    Et je ne vois pas "Seconde version fictive"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/source-changes/{version_2}/decision" avec le corps :
      """
      {"decision": "validate"}
      """
    Et j'envoie une requête "POST" sur "/api/v1/source-changes/{version_2}/decision" avec le corps :
      """
      {"decision": "activate"}
      """
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{plan}"
    Alors je vois "Seconde version fictive"
    Quand je remplis "Motif de la décision sur l'évolution 1.1" avec "La nouvelle version nous concerne"
    Et je soumets le formulaire avec le bouton "Remplacer la suggestion (évolution 1.1)"
    Alors je vois "Une nouvelle suggestion remplace l'ancienne ; elle reste à décider."
    Et je vois "Suggestion 2"

  Scénario: Le représentant consulte un rapport privé dont les taux disent ce qu'ils comptent
    Quand je clique sur le lien "Rapport privé de progression"
    Alors je vois "Non calculable"
    Et je vois "Il ne mesure ni la conformité"
    Quand je visite la page "{plan}"
    Et je remplis "Intitulé" avec "Contacts"
    Et je remplis "Contenu de la suggestion" avec "Suggestion fictive."
    Et je soumets le formulaire avec le bouton "Ajouter au plan"
    Et je remplis "Justificatif attendu (1)" avec "Liste datée"
    Et je soumets le formulaire avec le bouton "Accepter la suggestion 1"
    Et je soumets le formulaire avec le bouton "Déclarer l'action 1 réalisée"
    Et je clique sur le lien "Rapport privé de progression"
    Alors je vois "1 / 1, 100 %"
    Et je vois "0 / 1, 0 %"
    Et je vois "Non évaluée par la plateforme"
    Quand je clique sur le lien "Mois dernier"
    Alors je vois "Non calculable"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{plan}"
    Alors la page répond avec le code 404
