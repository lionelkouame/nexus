# 3. Back-office commun

- **Validation des comptes** (`/fr/admin/comptes`) : file des comptes en attente, recherche, et
  actions valider / refuser / suspendre / rétablir, réservées aux administrateurs de la plateforme.
- **Adhésions** : un compte actif demande à rejoindre une structure nationale avec une motivation ;
  un administrateur de la structure accepte (le demandeur devient membre) ou refuse
  (`/fr/structures/{id}/adhesions`).
- **Adhésion distincte de l'habilitation** (LOT 01, étape 3) : l'acceptation crée une
  **adhésion** active, catégorie « bénévole », datée du jour, et l'accès de membre existant dans la
  structure. Tout autre rôle (coordinateur, administrateur) reste une décision séparée. Un ancien
  membre qui revient ne retrouve pas le rôle qu'il tenait avant la suspension ou la fin de son
  adhésion : il redevient membre, et le changement de rôle figure dans l'historique des décisions.
  - **Catégories** : bénévole, bénévole expert, bienfaiteur personne physique, bienfaiteur
    personne morale, membre d'honneur.
  - **Statuts** : active, suspendue, terminée. Une adhésion terminée ne change plus ; revenir
    demande une nouvelle demande d'adhésion.
  - **Décisions** : l'administrateur de la structure change la catégorie, suspend, réactive ou
    met fin (`/fr/structures/{id}/membres`, `POST /api/v1/memberships/{id}/changes`). Personne
    ne modifie sa propre adhésion, donc « bénévole expert » n'est jamais auto-attribué. Chaque
    changement figure dans l'historique des décisions, avec la valeur remplacée.
  - **Effets** : seule une adhésion **active** donne les droits de membre :
    - le niveau « membres du réseau » ;
    - les rôles tenus dans la structure, qu'une adhésion suspendue ou terminée neutralise sans
      les effacer.

    Un rôle donné directement par un administrateur, sans adhésion, reste valable dans la
    structure. En revanche, il ne fait pas de la personne un membre du réseau.

  - **Consultation** : la personne voit ses adhésions dans « Mon espace » et à
    `GET /api/v1/me/memberships`. Le registre d'une structure est ouvert à ses coordinateurs et
    administrateurs, et aux administrateurs de la plateforme (donnée administrative).
  - **Reprise** : chaque personne qui avait une habilitation dans une structure reçoit une
    adhésion active « bénévole », datée de sa première habilitation, sans remise à zéro
    (migration `Version20261211011246`).
  - **Hors périmètre** : les règles 2027 (âge, collèges), qui attendent l'adoption des textes.
- **Documents de la structure** (LOT 01, étape 6, DOC-01 ; `/fr/structures/{id}/documents`,
  `/api/v1/structures/{id}/documents`) : chartes, conventions, règlements…
  - **Identité stable** : un document garde son identifiant. Sa référence (« CH-01 »), son
    intitulé et sa classification se modifient sans toucher à ses versions ; l'ancienne référence
    reste dans l'historique.
  - **Versions** : chaque version a un numéro, un texte, un auteur et une date. Son statut va de
    **en préparation** à **approuvée**, puis **en vigueur**, puis **remplacée**. Elle peut aussi
    être **archivée**.
    - Seule une version en préparation se modifie, et il n'y en a qu'une à la fois.
    - Une version approuvée est figée : un changement passe par une nouvelle version.
    - Mettre une version en vigueur fixe sa date d'effet et remplace la précédente.
  - **Qui fait quoi** (provisoire, en attendant les fonctions statutaires) :
    - les coordinateurs et administrateurs de la structure enregistrent les documents et
      rédigent les versions ;
    - un administrateur de la structure approuve, met en vigueur ou archive. Personne n'approuve
      une version qu'il a rédigée ;
    - les membres de la structure lisent la version en vigueur, et seulement elle.
    - L'administration de la plateforme n'ouvre aucun document (ADR 0023).
  - **Historique** : création, changements de référence, préparation, approbation, mise en
    vigueur, remplacement et archivage, avec l'auteur et la date. Il se complète sans jamais
    s'effacer.
  - **Données de démonstration** : textes fictifs. Les listes de référence de l'association
    (types de documents, modèles) n'ont pas été transmises ; la classification est libre.
  - **À venir** (épopée #113) : engagements rattachés à une version (prise de connaissance,
    acceptation, signature), prérequis d'activité, relations entre documents.
- **Tableau de bord** (`/fr/admin`) : chiffres clés du réseau (comptes par statut, structures,
  associations nationales, compétences du référentiel) pour les administrateurs de la plateforme.
