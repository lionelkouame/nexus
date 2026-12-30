# language: fr
@identite
Fonctionnalité: Double authentification
  Afin qu'un mot de passe dérobé ne suffise pas à entrer dans mon compte
  En tant que membre
  Je veux confirmer chaque connexion avec un code de mon application d'authentification

  Contexte:
    Étant donné les comptes suivants existent :
      | email            | nom              | statut | administrateur |
      | lea@adess.test   | Léa Bénévole     | actif  | non            |
      | admin@adess.test | Admin Plateforme | actif  | oui            |

  Scénario: Une membre active la double authentification puis se connecte en deux étapes
    Étant donné je suis connecté en tant que "lea@adess.test"
    Et je suis sur la page "/fr/mon-espace/double-authentification"
    Et je vois "Double authentification inactive"
    Quand je soumets le formulaire avec le bouton "Activer la double authentification"
    Alors je vois "Clé :"
    Quand je remplis "Code de vérification" avec le code de mon application d'authentification
    Et je soumets le formulaire avec le bouton "Confirmer et activer"
    Alors je vois "La double authentification est active."
    Et je vois "Codes de secours"
    Étant donné je ne suis pas connecté
    Et je suis sur la page "/fr/connexion"
    Quand je remplis "Adresse e-mail" avec "lea@adess.test"
    Et je remplis "Mot de passe" avec "mot-de-passe-solide"
    Et je soumets le formulaire avec le bouton "Se connecter"
    Alors je vois "Vérification en deux étapes"
    Quand je visite la page "/fr/mon-espace"
    Alors je vois "Vérification en deux étapes"
    Et je ne vois pas "Mes structures"
    Quand je remplis "Code de vérification" avec "000000"
    Et je soumets le formulaire avec le bouton "Vérifier"
    Alors je vois "The code is not valid, has expired or was already used."
    Quand je remplis "Code de vérification" avec le code de mon application d'authentification
    Et je soumets le formulaire avec le bouton "Vérifier"
    Et je visite la page "/fr/mon-espace"
    Alors je vois "Mes structures"

  Scénario: À l'API, le second facteur est exigé avant toute autre requête
    Étant donné je suis connecté en tant que "lea@adess.test"
    Et j'envoie une requête "POST" sur "/api/v1/me/second-factor/proposal"
    Et je mémorise "secret" sous "secret"
    Étant donné je ne suis pas connecté
    Quand j'envoie une requête "POST" sur "/api/v1/me/second-factor/activation" avec le corps :
      """
      {"code": "123456"}
      """
    Alors le code de réponse est 401
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand j'envoie une requête "POST" sur "/api/v1/me/second-factor/activation" avec le corps :
      """
      {"code": "000000"}
      """
    Alors le code de réponse est 422

  Scénario: Seul un administrateur de la plateforme réinitialise la double authentification d'une autre personne
    Étant donné je suis connecté en tant que "lea@adess.test"
    Quand j'envoie une requête "POST" sur "/api/v1/accounts/{compte_admin}/second-factor/reset"
    Alors le code de réponse est 403
    Étant donné je suis connecté en tant que "admin@adess.test"
    Quand j'envoie une requête "POST" sur "/api/v1/accounts/{compte_lea}/second-factor/reset"
    Alors le code de réponse est 422
    Et la réponse contient "detail" égal à "The second factor is not active on this account."

  Scénario: Après cinq codes faux de suite, la vérification est suspendue
    Étant donné je suis connecté en tant que "admin@adess.test"
    Quand j'envoie une requête "POST" sur "/api/v1/auth/second-factor" avec le corps :
      """
      {"code": "000000"}
      """
    Et j'envoie une requête "POST" sur "/api/v1/auth/second-factor" avec le corps :
      """
      {"code": "000000"}
      """
    Et j'envoie une requête "POST" sur "/api/v1/auth/second-factor" avec le corps :
      """
      {"code": "000000"}
      """
    Et j'envoie une requête "POST" sur "/api/v1/auth/second-factor" avec le corps :
      """
      {"code": "000000"}
      """
    Et j'envoie une requête "POST" sur "/api/v1/auth/second-factor" avec le corps :
      """
      {"code": "000000"}
      """
    Alors le code de réponse est 422
    Quand j'envoie une requête "POST" sur "/api/v1/auth/second-factor" avec le corps :
      """
      {"code": "AAAAA-BBBBB"}
      """
    Alors le code de réponse est 429
