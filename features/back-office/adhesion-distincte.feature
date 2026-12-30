# language: fr
@back-office
Fonctionnalité: L'adhésion est distincte de l'habilitation
  Afin que seuls les membres à jour de leur adhésion accèdent aux ressources des membres
  En tant qu'administrateur d'une association nationale
  Je veux gérer la catégorie et le statut de chaque adhésion, à part des rôles

  Contexte:
    Étant donné le réseau suivant existe :
      | code      | nom                 | type           | pays | langues |
      | ADESS-INT | ADESS International | internationale |      | en,fr   |
      | ADESS-FR  | ADESS France        | nationale      | FR   | fr      |
    Et les comptes suivants existent :
      | email            | nom          | statut |
      | lea@adess.test   | Léa Bénévole | actif  |
      | chef@adess.test  | Paul Chef    | actif  |
    Et les habilitations suivantes existent :
      | email           | structure | rôle           |
      | chef@adess.test | ADESS-FR  | administrateur |
    Et je suis connecté en tant que "lea@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/applications" avec le corps :
      """
      {"motivation": "Je souhaite rejoindre l'équipe crise."}
      """
    Et je mémorise "id" sous "demande"
    Et je suis connecté en tant que "chef@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/applications/{demande}/decision" avec le corps :
      """
      {"decision": "accept"}
      """

  Scénario: L'adhésion acceptée est active, catégorie bénévole, et visible dans mon espace
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand je visite la page "/fr/mon-espace"
    Alors je vois "Mes adhésions"
    Et je vois "ADESS France : Bénévole"
    Et je vois "Active"

  Scénario: L'administrateur fait d'une membre une bénévole experte, puis suspend son adhésion
    Étant donné je suis connecté en tant que "chef@adess.test"
    Quand je visite la page "/fr/structures/{structure_ADESS_FR}/membres"
    Alors je vois "Adhésions"
    Quand je sélectionne "Bénévole expert" dans "Catégorie"
    Et je soumets le formulaire avec le bouton "Changer la catégorie"
    Alors je vois "L'adhésion a été modifiée."
    Et je vois "Bénévole expert"
    Quand je soumets le formulaire avec le bouton "Suspendre"
    Alors je vois "Suspendue"
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand j'envoie une requête "GET" sur "/api/v1/structures/{structure_ADESS_FR}/studies"
    Alors le code de réponse est 403
    Étant donné je suis connecté en tant que "chef@adess.test"
    Quand je visite la page "/fr/structures/{structure_ADESS_FR}/historique"
    Alors je vois "Catégorie d'adhésion modifiée"
    Et je vois "Adhésion suspendue"

  Scénario: Une membre ne se donne pas elle-même la catégorie bénévole expert
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand j'envoie une requête "GET" sur "/api/v1/me/memberships"
    Et je mémorise "0.id" sous "adhesion"
    Et j'envoie une requête "POST" sur "/api/v1/memberships/{adhesion}/changes" avec le corps :
      """
      {"category": "expert_volunteer"}
      """
    Alors le code de réponse est 403

  Scénario: Une autrice dont l'adhésion prend fin ne lit plus sa fiche en préparation
    Étant donné je suis connecté en tant que "lea@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/knowledge-articles" avec le corps :
      """
      {"structureId": "{structure_ADESS_FR}", "title": "Astreinte", "content": "Numéros d'astreinte.", "level": "structure"}
      """
    Et je mémorise "id" sous "fiche"
    Et j'envoie une requête "GET" sur "/api/v1/me/memberships"
    Et je mémorise "0.id" sous "adhesion"
    Et je suis connecté en tant que "chef@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/memberships/{adhesion}/changes" avec le corps :
      """
      {"status": "ended"}
      """
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand j'envoie une requête "GET" sur "/api/v1/knowledge-articles/{fiche}"
    Alors le code de réponse est 404

  Scénario: Un ancien administrateur qui revient redevient membre, sans son ancien rôle
    Étant donné les comptes suivants existent :
      | email           | nom        | statut |
      | marc@adess.test | Marc Ancien | actif |
    Et les habilitations suivantes existent :
      | email           | structure | rôle           |
      | marc@adess.test | ADESS-FR  | administrateur |
    Et je suis connecté en tant que "marc@adess.test"
    Et j'envoie une requête "GET" sur "/api/v1/me/memberships"
    Et je mémorise "0.id" sous "adhesion"
    Et je suis connecté en tant que "chef@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/memberships/{adhesion}/changes" avec le corps :
      """
      {"status": "ended"}
      """
    Et je suis connecté en tant que "marc@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/applications" avec le corps :
      """
      {"motivation": "Je reviens aider."}
      """
    Et je mémorise "id" sous "retour"
    Et je suis connecté en tant que "chef@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/applications/{retour}/decision" avec le corps :
      """
      {"decision": "accept"}
      """
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand j'envoie une requête "GET" sur "/api/v1/structures/{structure_ADESS_FR}/studies"
    Alors le code de réponse est 200
    Quand j'envoie une requête "GET" sur "/api/v1/structures/{structure_ADESS_FR}/memberships"
    Alors le code de réponse est 403
    Étant donné je suis connecté en tant que "chef@adess.test"
    Quand je visite la page "/fr/structures/{structure_ADESS_FR}/historique"
    Alors je vois "Marc Ancien"
