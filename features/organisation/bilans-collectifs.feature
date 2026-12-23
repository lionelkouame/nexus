# language: fr
@organisation
Fonctionnalité: Bilans collectifs autorisés
  Afin que l'association connaisse les besoins sans lire mon espace privé
  En tant que représentant d'une organisation adhérente
  Je veux choisir chaque indicateur que je partage, et pouvoir le retirer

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
    Quand je clique sur le lien "Indicateurs partagés"
    Alors je vois "Aucune décision."
    Et je mémorise l'adresse de la page sous "partage"

  Scénario: Un indicateur autorisé est compté, puis retiré
    Quand je sélectionne "national" dans "Demandes d'expertise"
    Et je soumets le formulaire avec le bouton "Enregistrer mes choix"
    Alors je vois "Vos choix sont enregistrés."
    Et je vois "Demandes d'expertise : Avec l'association nationale (totaux)"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "/fr/structures/{structure_ADESS_FR}/bilan-collectif"
    Alors je vois "1 organisation(s) admise(s)."
    Et je vois "Partagé : 0 · Aucune activité : 1 · Données absentes : 0 · Non partagé ou retiré : 0 · Sans réponse : 0"
    Et je vois "Non disponible"
    Et je ne vois pas "Alpha fictive"
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{partage}"
    Et je sélectionne "none" dans "Demandes d'expertise"
    Et je soumets le formulaire avec le bouton "Enregistrer mes choix"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "/fr/structures/{structure_ADESS_FR}/bilan-collectif"
    Alors je vois "Partagé : 0 · Aucune activité : 0 · Données absentes : 0 · Non partagé ou retiré : 1 · Sans réponse : 0"
