# language: fr
@organisation
Fonctionnalité: Organisations adhérentes et espace privé
  Afin que chaque organisation adhérente dispose d'un espace que personne d'autre ne voit
  En tant qu'association nationale puis représentant d'une organisation
  Je veux admettre une organisation, enregistrer son représentant et ouvrir des accès personnels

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
    Et je mémorise l'adresse de la page sous "espace"

  Scénario: Un accès est demandé, accordé, accepté, puis retiré avec effet immédiat
    Quand je remplis "Adresse électronique du compte" avec "omar@adess.test"
    Et je remplis "Fin de l'accès" avec "{J+30}"
    Et je soumets le formulaire avec le bouton "Demander l'accès"
    Alors je vois "L'accès est demandé ; l'association doit l'accorder."
    Et je ne vois pas "Accorder l'accès 2"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{dossier}"
    Et je soumets le formulaire avec le bouton "Accorder l'accès 2"
    Alors je vois "L'accès est accordé ; la personne doit accepter ses engagements."
    Étant donné je suis connecté en tant que "omar@adess.test"
    Quand je visite la page "{espace}"
    Alors la page répond avec le code 404
    Quand je visite la page "/fr/mon-espace"
    Et je soumets le formulaire avec le bouton "J'accepte ces engagements"
    Et je clique sur le lien "Alpha fictive"
    Alors je vois "Espace privé · Alpha fictive"
    Et je vois "Olga Représentante"
    Et je ne vois pas "Demander un accès"
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{espace}"
    Et je remplis "reason" avec "Départ fictif"
    Et je soumets le formulaire avec le bouton "Retirer l'accès 2"
    Alors je vois "L'accès est retiré."
    Et je vois "Départ fictif"
    Étant donné je suis connecté en tant que "omar@adess.test"
    Quand je visite la page "{espace}"
    Alors la page répond avec le code 404

  Plan du Scénario: Ni l'association ni ses bénévoles n'entrent dans l'espace privé
    Étant donné je suis connecté en tant que "<personne>"
    Quand je visite la page "{espace}"
    Alors la page répond avec le code 404

    Exemples:
      | personne         |
      | marc@adess.test  |
      | paule@adess.test |
      | lea@adess.test   |

  Scénario: L'éligibilité est décidée par la présidence, et n'ouvre pas Global Crisis
    Étant donné je suis connecté en tant que "paule@adess.test"
    Quand je visite la page "{dossier}"
    Alors je vois "Aucun critère d'éligibilité n'est fixé."
    Et je ne vois pas "Déclarer l'organisation éligible"
    Quand je visite la page "/fr/structures/{structure_ADESS_FR}/organisations"
    Et je remplis "Nouveau critère" avec "Cotisation fictive à jour"
    Et je soumets le formulaire avec le bouton "Ajouter le critère"
    Alors je vois "Le critère est ajouté."
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{dossier}"
    Et je remplis "Référence de la preuve du critère 1" avec "Reçu fictif"
    Et je soumets le formulaire avec le bouton "Critère 1 rempli"
    Alors je vois "La vérification est enregistrée."
    Et je vois "L'organisation n'est pas éligible."
    Et je ne vois pas "Déclarer l'organisation éligible"
    Étant donné je suis connecté en tant que "paule@adess.test"
    Quand je visite la page "{dossier}"
    Et je soumets le formulaire avec le bouton "Déclarer l'organisation éligible"
    Alors je vois "L'organisation est déclarée éligible. Global Crisis reste fermé."
    Et je vois "L'organisation est éligible."
