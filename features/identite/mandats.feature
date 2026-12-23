# language: fr
@identite
Fonctionnalité: Mandats, fonctions et délégations
  Afin que les décisions réservées soient prises par l'autorité compétente et non par un rôle technique
  En tant qu'administrateur d'une association nationale
  Je veux enregistrer sur preuve qui tient une fonction, et que son titulaire délègue expressément un pouvoir

  Contexte:
    Étant donné le réseau suivant existe :
      | code      | nom                 | type           | pays | langues |
      | ADESS-INT | ADESS International | internationale |      | en,fr   |
      | ADESS-FR  | ADESS France        | nationale      | FR   | fr      |
    Et les comptes suivants existent :
      | email            | nom                 | statut | administrateur | double authentification |
      | marc@adess.test  | Marc Administrateur | actif  | non            | oui                     |
      | paule@adess.test | Paule Présidente    | actif  | non            | oui                     |
      | chloe@adess.test | Chloé Coordinatrice | actif  | non            | non                     |
    Et les habilitations suivantes existent :
      | email            | structure | rôle           |
      | marc@adess.test  | ADESS-FR  | administrateur |
      | chloe@adess.test | ADESS-FR  | coordinateur   |

  Scénario: Un mandat est enregistré sur preuve, sa titulaire délègue un pouvoir, puis le mandat prend fin
    Étant donné je suis connecté en tant que "marc@adess.test"
    Et je suis sur la page "/fr/structures/{structure_ADESS_FR}/mandats"
    Alors je vois "Aucune fonction enregistrée."
    Et je ne vois pas "Déléguer un pouvoir"
    Quand je remplis "Adresse électronique du titulaire" avec "paule@adess.test"
    Et je sélectionne "Président" dans "Fonction"
    Et je remplis "Référence de la preuve de désignation" avec "PV de l'assemblée du 12/12/2026 (fictif)"
    Et je remplis "Début du mandat" avec "{J-30}"
    Et je remplis "Fin du mandat (si elle est fixée)" avec "{J+365}"
    Et je soumets le formulaire avec le bouton "Enregistrer la fonction"
    Alors je vois "La fonction est enregistrée."
    Et je vois "Paule Présidente"
    Et je vois "PV de l'assemblée du 12/12/2026 (fictif)"
    Et je vois "En cours"
    Étant donné je suis connecté en tant que "paule@adess.test"
    Et je suis sur la page "/fr/structures/{structure_ADESS_FR}/mandats"
    Alors je ne vois pas "Enregistrer la fonction"
    Quand je remplis "Adresse électronique du délégataire" avec "chloe@adess.test"
    Et je sélectionne "Approuver un accès exceptionnel" dans "Pouvoir délégué"
    Et je remplis "Objet de la délégation" avec "Accès exceptionnels pendant les congés"
    Et je remplis "Référence de la délégation écrite" avec "Délégation du 13/12/2026 (fictive)"
    Et je remplis "Début de la délégation" avec "{J+0}"
    Et je remplis "Fin de la délégation" avec "{J+30}"
    Et je soumets le formulaire avec le bouton "Déléguer"
    Alors je vois "La délégation est enregistrée."
    Et je vois "Chloé Coordinatrice"
    Étant donné je suis connecté en tant que "marc@adess.test"
    Et je suis sur la page "/fr/structures/{structure_ADESS_FR}/mandats"
    Quand je remplis "Référence de la décision de fin" avec "Démission reçue le 14/12/2026 (fictif)"
    Et je soumets le formulaire avec le bouton "Mettre fin au mandat"
    Alors je vois "La fin du mandat est enregistrée."
    Et je vois "Terminé"
    Et je vois "Sans effet (mandat terminé)"

  Scénario: Personne n'enregistre son propre mandat, et un rôle technique ne délègue rien
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/mandates" avec le corps :
      """
      {"account": "marc@adess.test", "function": "president", "designationReference": "PV fictif", "startsOn": "{J-1}"}
      """
    Alors le code de réponse est 403
    Quand j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/delegations" avec le corps :
      """
      {"delegate": "chloe@adess.test", "power": "approve_exceptional_access", "object": "Accès exceptionnels", "reference": "Délégation fictive", "startsOn": "{J+0}", "endsOn": "{J+30}"}
      """
    Alors le code de réponse est 403

  Scénario: Un mandat préparé sur les textes cibles 2027 ne donne aucun pouvoir
    Étant donné je suis connecté en tant que "marc@adess.test"
    Quand j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/mandates" avec le corps :
      """
      {"account": "paule@adess.test", "function": "president", "basis": "target_2027", "designationReference": "Projet de statuts 2027 (fictif)", "startsOn": "{J-1}"}
      """
    Alors le code de réponse est 201
    Et la réponse contient "status" égal à "prepared"
    Étant donné je suis connecté en tant que "paule@adess.test"
    Quand j'envoie une requête "POST" sur "/api/v1/structures/{structure_ADESS_FR}/delegations" avec le corps :
      """
      {"delegate": "chloe@adess.test", "power": "approve_exceptional_access", "object": "Accès exceptionnels", "reference": "Délégation fictive", "startsOn": "{J+0}", "endsOn": "{J+30}"}
      """
    Alors le code de réponse est 403
