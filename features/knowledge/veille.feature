# language: fr
@knowledge
Fonctionnalité: Veille des sources officielles
  Afin de ne m'appuyer que sur des références validées et encore applicables
  En tant que coordinateur ou administrateur d'une association nationale
  Je veux suivre des sources officielles, signaler leurs évolutions et décider de leur usage

  Contexte:
    Étant donné le réseau suivant existe :
      | code      | nom                 | type           | pays | langues |
      | ADESS-INT | ADESS International | internationale |      | en,fr   |
      | ADESS-FR  | ADESS France        | nationale      | FR   | fr      |
    Et les comptes suivants existent :
      | email            | nom                 | statut | administrateur |
      | chloe@adess.test | Chloé Coordinatrice | actif  | non            |
      | remi@adess.test  | Rémi Relecteur      | actif  | non            |
      | marc@adess.test  | Marc Administrateur | actif  | non            |
      | lea@adess.test   | Léa Bénévole        | actif  | non            |
    Et les habilitations suivantes existent :
      | email            | structure | rôle           |
      | chloe@adess.test | ADESS-FR  | coordinateur   |
      | remi@adess.test  | ADESS-FR  | coordinateur   |
      | marc@adess.test  | ADESS-FR  | administrateur |
      | lea@adess.test   | ADESS-FR  | membre         |
    Et je suis connecté en tant que "chloe@adess.test"
    Et je suis sur la page "/fr/structures/{structure_ADESS_FR}/veille"
    Quand je remplis "Source" avec "Journal fictif"
    Et je remplis "Organisme" avec "Organisme fictif"
    Et je remplis "Adresse officielle" avec "https://source.example/textes"
    Et je remplis "Territoire" avec "France"
    Et je soumets le formulaire avec le bouton "Proposer la source"
    Alors je vois "La source est proposée ; un administrateur de la structure doit l'autoriser."
    Et je ne vois pas "Signaler une évolution"
    Et je mémorise l'adresse de la page sous "source"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{source}"
    Et je soumets le formulaire avec le bouton "Autoriser la source"
    Alors je vois "La source est autorisée."

  Scénario: Une évolution devient la référence active après deux décisions humaines
    Étant donné je suis connecté en tant que "chloe@adess.test"
    Quand je visite la page "{source}"
    Et je remplis "Référence et version" avec "REF-FICTIVE v2"
    Et je remplis "Ce qui change" avec "Changement fictif de démonstration."
    Et je remplis "Publication" avec "2026-01-10"
    Et je soumets le formulaire avec le bouton "Signaler l'évolution"
    Alors je vois "L'évolution est signalée ; elle reste à vérifier."
    Et je vois "10/01/2026"
    Et je vois "Non renseigné"
    Et je vois "Aucune référence active"
    Et je ne vois pas "Valider le contenu de l'évolution 1"
    Étant donné je suis connecté en tant que "remi@adess.test"
    Quand je visite la page "{source}"
    Et je soumets le formulaire avec le bouton "Valider le contenu de l'évolution 1"
    Alors je vois "Le contenu est validé ; son usage reste à autoriser."
    Et je vois "Aucune référence active"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{source}"
    Et je soumets le formulaire avec le bouton "Utiliser l'évolution 1 comme référence"
    Alors je vois "L'évolution est la référence active ; la précédente est remplacée."
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand je visite la page "{source}"
    Alors je vois "REF-FICTIVE v2"
    Et je ne vois pas "Historique"

  Scénario: Une source inaccessible est un contrôle infructueux, pas une évolution
    Étant donné je suis connecté en tant que "chloe@adess.test"
    Quand je visite la page "{source}"
    Et je soumets le formulaire avec le bouton "Source inaccessible"
    Alors je vois "Le contrôle infructueux est enregistré ; la source reste à contrôler."
    Et je vois "Cela ne dit rien de son contenu."
    Et je vois "À contrôler"
    Et je vois "Aucune évolution signalée."

  Scénario: Une source se retire avec son motif et ne revient pas
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{source}"
    Et je remplis "note" avec "Source fictive fermée."
    Et je soumets le formulaire avec le bouton "Retirer la source"
    Alors je vois "La source est retirée, avec ses références."
    Et je vois "Source fictive fermée."
    Et je ne vois pas "Autoriser la source"
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand je visite la page "{source}"
    Alors la page répond avec le code 404
