# language: fr
@identite
Fonctionnalité: Double authentification obligatoire pour les comptes administratifs et les accès privilégiés
  Afin qu'un mot de passe dérobé ne suffise jamais à administrer la plateforme ou une structure
  En tant que responsable de la sécurité
  Je veux qu'aucun droit administratif ou privilégié ne s'exerce sans double authentification, sans l'imposer aux comptes courants

  Contexte:
    Étant donné le réseau suivant existe :
      | code      | nom                 | type           | pays | langues |
      | ADESS-INT | ADESS International | internationale |      | en,fr   |
      | ADESS-FR  | ADESS France        | nationale      | FR   | fr      |
    Et les comptes suivants existent :
      | email           | nom         | statut | administrateur | double authentification |
      | ada@adess.test  | Ada Admin   | actif  | oui            | oui                     |
      | sans@adess.test | Sam SansMFA | actif  | oui            | non                     |
      | lea@adess.test  | Léa Membre  | actif  | non            | non                     |

  Scénario: Un administrateur de la plateforme sans double authentification est conduit à l'activer
    Étant donné je suis connecté en tant que "sans@adess.test"
    Quand je visite la page "/fr/admin"
    Alors je vois "La double authentification est obligatoire pour administrer la plateforme"
    Et je vois "Double authentification inactive"
    Quand j'envoie une requête "GET" sur "/api/v1/accounts"
    Alors le code de réponse est 403
    Et la réponse contient "detail" égal à "This sensitive action requires an active two-factor authentication."
    Quand je visite la page "/fr/mon-espace"
    Alors je vois "ces droits restent en attente"

  Scénario: Un compte administratif ne désactive pas sa double authentification
    Étant donné je suis connecté en tant que "ada@adess.test"
    Quand je visite la page "/fr/admin"
    Alors je vois "Back-office"
    Quand je visite la page "/fr/mon-espace/double-authentification"
    Alors je vois "ne peut pas la désactiver"
    Quand j'envoie une requête "POST" sur "/api/v1/me/second-factor/deactivation" avec le corps :
      """
      {"code": "AAAAA-BBBBB"}
      """
    Alors le code de réponse est 403

  Scénario: Un compte courant n'a aucune obligation
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand je visite la page "/fr/mon-espace"
    Alors je ne vois pas "ces droits restent en attente"
    Quand j'envoie une requête "GET" sur "/api/v1/me"
    Alors le code de réponse est 200
