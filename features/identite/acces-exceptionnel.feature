# language: fr
@identite
Fonctionnalité: Accès exceptionnel justifié, approuvé, limité et tracé
  Afin qu'aucun administrateur ne s'attribue seul un droit sur des informations confidentielles
  En tant qu'administratrice de la plateforme
  Je veux qu'un accès au contenu d'une structure soit demandé avec une justification, approuvé par un autre administrateur, limité à 24 heures et tracé

  Contexte:
    Étant donné le réseau suivant existe :
      | code      | nom                 | type           | pays | langues |
      | ADESS-INT | ADESS International | internationale |      | en,fr   |
      | ADESS-FR  | ADESS France        | nationale      | FR   | fr      |
    Et les comptes suivants existent :
      | email             | nom          | statut | administrateur | double authentification |
      | ada@adess.test    | Ada Admin    | actif  | oui            | oui                     |
      | bea@adess.test    | Béa Seconde  | actif  | oui            | oui                     |
      | sans@adess.test   | Sam SansMFA  | actif  | oui            | non                     |

  Scénario: Une administratrice demande un accès, une autre l'approuve, puis il prend fin
    Étant donné je suis connecté en tant que "ada@adess.test"
    Quand j'envoie une requête "GET" sur "/api/v1/structures/{structure_ADESS_FR}/studies"
    Alors le code de réponse est 403
    Quand je suis sur la page "/fr/admin/acces-exceptionnels"
    Et je sélectionne "ADESS France (ADESS-FR)" dans "Structure"
    Et je remplis "Justification" avec "Vérification d'un signalement de contenu illicite (ticket 118)."
    Et je remplis "Durée (heures, 24 au plus)" avec "2"
    Et je soumets le formulaire avec le bouton "Demander l'accès"
    Alors je vois "un autre administrateur doit l'approuver"
    Et je vois "En attente d'approbation"
    Et je ne vois pas "Approuver"
    Étant donné je suis connecté en tant que "bea@adess.test"
    Et je suis sur la page "/fr/admin/acces-exceptionnels"
    Quand je soumets le formulaire avec le bouton "Approuver"
    Alors je vois "L'accès exceptionnel est approuvé."
    Et je vois "En vigueur"
    Et je vois "Décidé par Béa Seconde"
    Étant donné je suis connecté en tant que "ada@adess.test"
    Quand j'envoie une requête "GET" sur "/api/v1/structures/{structure_ADESS_FR}/studies"
    Alors le code de réponse est 200
    Quand je suis sur la page "/fr/admin/acces-exceptionnels"
    Et je soumets le formulaire avec le bouton "Mettre fin"
    Alors je vois "L'accès exceptionnel a pris fin."
    Et je vois "Révoqué"
    Quand j'envoie une requête "GET" sur "/api/v1/structures/{structure_ADESS_FR}/studies"
    Alors le code de réponse est 403

  Scénario: Sans double authentification, aucun accès exceptionnel n'est demandé
    Étant donné je suis connecté en tant que "sans@adess.test"
    Quand j'envoie une requête "POST" sur "/api/v1/exceptional-accesses" avec le corps :
      """
      {"structureId": "{structure_ADESS_FR}", "role": "member", "justification": "Vérification d'un signalement de contenu illicite.", "hours": 2}
      """
    Alors le code de réponse est 403
    Et la réponse contient "detail" égal à "This sensitive action requires an active two-factor authentication."
