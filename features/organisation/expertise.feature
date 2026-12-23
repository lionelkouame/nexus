# language: fr
@organisation
Fonctionnalité: Demande d'expertise d'une organisation
  Afin d'être aidé sans ouvrir mon espace privé
  En tant que représentant d'une organisation adhérente
  Je veux demander un livrable et décider seul de son usage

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
    Quand je clique sur le lien "Expertise"
    Alors je vois "Aucune demande."

  Scénario: Une demande est traitée par une personne volontaire et le livrable est relu avant d'être remis
    Quand je remplis "Sujet" avec "Guide de continuité"
    Et je remplis "Portée de la demande" avec "Activité fictive de démonstration"
    Et je remplis "Souhaitée pour le" avec "{J+30}"
    Et je soumets le formulaire avec le bouton "Envoyer la demande"
    Alors je vois "La demande est envoyée."
    Et je vois "Un responsable de l'association doit l'examiner."
    Et je mémorise l'adresse de la page sous "demande"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/projects" avec le corps :
      """
      {"name": "Expertises", "description": "Projet fictif."}
      """
    Et je mémorise "id" sous "projet"
    Quand je visite la page "/fr/structures/{structure_ADESS_FR}/expertises"
    Alors je vois "Nom non partagé"
    Et je ne vois pas "Alpha fictive"
    Quand je clique sur le lien "Guide de continuité"
    Et je remplis "Travaux existants cherchés, et ce qu'ils apportent" avec "Aucun guide trouvé"
    Et je soumets le formulaire avec le bouton "Ouvrir la mission"
    Alors je vois "La mission est ouverte aux volontaires."
    Et je vois "Aucun volontaire pour l'instant."
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand je visite la page "/fr/projets/{projet}"
    Et je remplis "no_conflict" avec "1"
    Et je soumets le formulaire avec le bouton "Me porter volontaire"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{demande}"
    Alors je vois "Aucun conflit d'intérêts déclaré"
    Quand je soumets le formulaire avec le bouton "Affecter Léa Bénévole"
    Alors je vois "La personne est affectée."
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand je visite la page "{demande}"
    Et je remplis "Contenu du livrable" avec "Guide fictif en trois étapes"
    Et je remplis "Sources et versions utilisées" avec "SIM-REF-01 v1"
    Et je remplis "Limites du livrable" avec "Exemple sans portée réelle"
    Et je soumets le formulaire avec le bouton "Soumettre une version"
    Alors je vois "La version est soumise à relecture."
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{demande}"
    Alors je vois "Aucune version disponible."
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{demande}"
    Et je soumets le formulaire avec le bouton "Valider et remettre"
    Alors je vois "La version est validée et remise à l'organisation."
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{demande}"
    Alors je vois "Guide fictif en trois étapes"
    Et je vois "Vous décidez seul de l'usage de ce livrable."
    Et je ne vois pas "Léa Bénévole"

  Scénario: Une personne affectée se retire de la mission
    Étant donné je suis connecté en tant que "marc@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/projects" avec le corps :
      """
      {"name": "Entraide", "description": "Projet fictif."}
      """
    Et je mémorise "id" sous "projet"
    Et j'envoie une requête "POST" sur "/api/v1/projects/{projet}/missions" avec le corps :
      """
      {"title": "Relire une trame", "description": "Trame fictive.", "dueOn": "2099-06-01"}
      """
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand je visite la page "/fr/projets/{projet}"
    Et je soumets le formulaire avec le bouton "Me proposer"
    Et je soumets le formulaire avec le bouton "Me retirer"
    Alors je vois "Vous êtes retiré de la mission. La coordination est prévenue."
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "/fr/mon-espace/notifications"
    Alors je vois "Une personne s'est retirée de la mission « Relire une trame »."

  Scénario: Sans expert disponible, l'organisation reçoit une information
    Quand je remplis "Sujet" avec "Exercice fictif"
    Et je remplis "Portée de la demande" avec "Activité fictive"
    Et je remplis "Souhaitée pour le" avec "{J+30}"
    Et je soumets le formulaire avec le bouton "Envoyer la demande"
    Et je mémorise l'adresse de la page sous "demande"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand je visite la page "{demande}"
    Et je remplis "Motif, information ou ressource à indiquer à l'organisation" avec "Voir la fiche publique fictive"
    Et je soumets le formulaire avec le bouton "Aucun expert disponible"
    Alors je vois "La réponse est transmise à l'organisation."
    Étant donné je suis connecté en tant que "olga@adess.test"
    Quand je visite la page "{demande}"
    Alors je vois "Voir la fiche publique fictive"
    Quand je visite la page "/fr/mon-espace/notifications"
    Alors je vois "Une demande d'expertise de « Alpha fictive » a une réponse ou un nouveau statut."
