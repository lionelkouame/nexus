# language: fr
@identite
Fonctionnalité: Changer mon mot de passe
  Afin de garder la maîtrise de mon compte
  En tant que membre
  Je veux changer mon mot de passe en donnant l'actuel

  Contexte:
    Étant donné les comptes suivants existent :
      | email          | nom          | statut |
      | lea@adess.test | Léa Bénévole | actif  |
    Et je suis connecté en tant que "lea@adess.test"

  Scénario: Une membre change son mot de passe depuis son espace et reste connectée
    Étant donné je suis sur la page "/fr/mon-espace/mot-de-passe"
    Quand je remplis "Mot de passe actuel" avec "mot-de-passe-solide"
    Et je remplis "Nouveau mot de passe" avec "un-autre-mot-de-passe"
    Et je remplis "Répéter le nouveau mot de passe" avec "un-autre-mot-de-passe"
    Et je soumets le formulaire avec le bouton "Changer le mot de passe"
    Alors je vois "Le mot de passe a été changé ; vos autres sessions sont fermées."
    Et je vois "Mes structures"
    Quand j'envoie une requête "GET" sur "/api/v1/accounts/{compte_lea}/decisions"
    Alors la réponse contient "0.kind" égal à "password_changed"

  Scénario: Le mot de passe actuel est exigé
    Étant donné je suis sur la page "/fr/mon-espace/mot-de-passe"
    Quand je remplis "Mot de passe actuel" avec "pas-le-bon-mot-de-passe"
    Et je remplis "Nouveau mot de passe" avec "un-autre-mot-de-passe"
    Et je remplis "Répéter le nouveau mot de passe" avec "un-autre-mot-de-passe"
    Et je soumets le formulaire avec le bouton "Changer le mot de passe"
    Alors je vois "The current password is not correct."

  Scénario: Les deux saisies du nouveau mot de passe doivent être identiques
    Étant donné je suis sur la page "/fr/mon-espace/mot-de-passe"
    Quand je remplis "Mot de passe actuel" avec "mot-de-passe-solide"
    Et je remplis "Nouveau mot de passe" avec "un-autre-mot-de-passe"
    Et je remplis "Répéter le nouveau mot de passe" avec "encore-un-autre-mot"
    Et je soumets le formulaire avec le bouton "Changer le mot de passe"
    Alors je vois "Les deux mots de passe ne sont pas identiques."
