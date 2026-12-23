# language: fr
@crise
Fonctionnalité: Démonstration fictive du suivi de préparation
  Afin de montrer le parcours sans toucher à un espace réel
  En tant que coordinateur
  Je veux un jeu fictif, avec sa propre date et des invités nommés

  Contexte:
    Étant donné le réseau suivant existe :
      | code      | nom                 | type           | pays | langues |
      | ADESS-INT | ADESS International | internationale |      | en,fr   |
      | ADESS-FR  | ADESS France        | nationale      | FR   | fr      |
    Et les comptes suivants existent :
      | email            | nom          | statut |
      | coord@adess.test | Chloé Coordo | actif  |
      | gus@adess.test   | Gus Invité   | actif  |
    Et les habilitations suivantes existent :
      | email            | structure | rôle         |
      | coord@adess.test | ADESS-FR  | coordinateur |
    Et je suis connecté en tant que "coord@adess.test"
    Quand je visite la page "/fr/demonstrations"
    Et je remplis "Nom du jeu" avec "Jeu de printemps"
    Et je remplis "Date de référence fictive" avec "2027-03-01"
    Et je soumets le formulaire avec le bouton "Créer le jeu fictif"
    Alors je vois "SIMULATION FICTIVE. Explorez le suivi d'actions de préparation, une évolution simulée de référence et les décisions qui en découlent. Ces résultats illustrent un parcours ; ils ne démontrent ni conformité ni efficacité réelle."
    Et je mémorise l'adresse de la page sous "jeu"

  Scénario: Une référence évolue, le plan est rouvert et les chiffres suivent
    Alors je vois "2 / 4, 50"
    Et je vois "1 / 4, 25"
    Et je ne vois pas "Rouvrir le plan de continuité"
    Quand je soumets le formulaire avec le bouton "Valider la version 2 dans le jeu"
    Alors je vois "À réexaminer"
    Quand je soumets le formulaire avec le bouton "+1 jour(s)"
    Et je soumets le formulaire avec le bouton "Rouvrir le plan de continuité"
    Alors je vois "1 / 4, 25"
    Et je vois "0 / 4, 0"
    Et je vois "conservée, à renouveler"
    Quand je soumets le formulaire avec le bouton "+7 jour(s)"
    Alors je vois "sans décision depuis 7 jours"
    Quand je soumets le formulaire avec le bouton "Reporter la suggestion"
    Alors je vois "reportée, hors du calcul"
    Et je ne vois pas "sans décision depuis 7 jours"
    Quand je soumets le formulaire avec le bouton "Remettre le jeu à zéro"
    Alors je vois "2 / 4, 50"

  Scénario: Une personne invitée joue, puis son accès est révoqué
    Quand je remplis "Adresse du compte invité" avec "gus@adess.test"
    Et je remplis "Du" avec "{J+0}"
    Et je remplis "Au" avec "{J+30}"
    Et je soumets le formulaire avec le bouton "Inviter"
    Alors je vois "Gus Invité"
    Étant donné je suis connecté en tant que "gus@adess.test"
    Quand je visite la page "{jeu}"
    Et je soumets le formulaire avec le bouton "Simuler une demande d'aide"
    Alors je vois "Demande d'aide simulée : personne n'est sollicité ni affecté."
    Et je ne vois pas "Remettre le jeu à zéro"
    Étant donné je suis connecté en tant que "coord@adess.test"
    Quand je visite la page "{jeu}"
    Et je soumets le formulaire avec le bouton "Révoquer Gus Invité"
    Alors je vois "L'accès est révoqué."
    Étant donné je suis connecté en tant que "gus@adess.test"
    Quand je visite la page "/fr/demonstrations"
    Alors je vois "Aucune démonstration ouverte pour vous."
