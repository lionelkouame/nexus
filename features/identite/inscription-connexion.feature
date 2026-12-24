# language: fr
@identite
Fonctionnalité: Inscription et connexion des membres
  Afin d'accéder à l'écosystème ADESS
  En tant que visiteur
  Je veux créer mon compte puis me connecter une fois celui-ci validé

  Scénario: Un visiteur s'inscrit depuis le site, son compte attend une validation
    Étant donné je suis sur la page "/fr/inscription"
    Quand je remplis "Adresse e-mail" avec "lea@exemple.org"
    Et je remplis "Nom affiché" avec "Léa Bénévole"
    Et je remplis "Mot de passe" avec "mot-de-passe-solide"
    Et je soumets le formulaire avec le bouton "Créer mon compte"
    Alors je vois "Votre compte est créé. Il sera actif après validation par un administrateur."
    Quand je remplis "Adresse e-mail" avec "lea@exemple.org"
    Et je remplis "Mot de passe" avec "mot-de-passe-solide"
    Et je soumets le formulaire avec le bouton "Se connecter"
    Alors je vois "Votre compte n'est pas encore validé ou a été suspendu."

  Scénario: Un membre validé se connecte sur le site
    Étant donné les comptes suivants existent :
      | email          | nom          | statut |
      | lea@adess.test | Léa Bénévole | actif  |
    Et je suis sur la page "/fr/connexion"
    Quand je remplis "Adresse e-mail" avec "lea@adess.test"
    Et je remplis "Mot de passe" avec "mot-de-passe-solide"
    Et je soumets le formulaire avec le bouton "Se connecter"
    Alors je vois "Léa Bénévole"
    Et je vois "Déconnexion"

  Scénario: Hors développement, la page de connexion ne donne aucun compte de test
    Étant donné les comptes suivants existent :
      | email            | nom                | statut |
      | chloe@adess.demo | Chloé Coordination | actif  |
    Quand je visite la page "/fr/connexion"
    Alors je vois "Connexion"
    Et je ne vois pas "Comptes de test"
    Et je ne vois pas "chloe@adess.demo"

  Scénario: Un membre se connecte à l'API et consulte son profil
    Étant donné les comptes suivants existent :
      | email          | nom          | statut |
      | lea@adess.test | Léa Bénévole | actif  |
    Quand j'envoie une requête "POST" sur "/api/v1/auth/login" avec le corps :
      """
      {"username": "lea@adess.test", "password": "mot-de-passe-solide"}
      """
    Alors le code de réponse est 200
    Quand j'envoie une requête "GET" sur "/api/v1/me"
    Alors le code de réponse est 200
    Et la réponse contient les valeurs :
      | email       | lea@adess.test |
      | displayName | Léa Bénévole   |
      | status      | active         |

  Scénario: Une adresse e-mail ne sert qu'une fois
    Étant donné les comptes suivants existent :
      | email          | nom          | statut     |
      | lea@adess.test | Léa Bénévole | en attente |
    Quand j'envoie une requête "POST" sur "/api/v1/accounts" avec le corps :
      """
      {"email": "LEA@adess.test", "displayName": "Autre Léa", "password": "mot-de-passe-solide"}
      """
    Alors le code de réponse est 409

  Scénario: L'API refuse les requêtes anonymes sur le profil
    Quand j'envoie une requête "GET" sur "/api/v1/me"
    Alors le code de réponse est 401
