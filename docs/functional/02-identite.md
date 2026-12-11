# 2. Identité, confiance et habilitations

## Comptes

- Inscription libre (`/fr/inscription`), connexion par formulaire ou en JSON (session).
- Un compte est **en attente** tant qu'un administrateur de la plateforme ne l'a pas **validé**
  (ou refusé). Un compte peut être **suspendu** puis **rétabli**. Seul un compte actif agit.
- Le premier administrateur se crée en ligne de commande : `bin/console app:account:create-admin`.
- **Double authentification** (`/fr/mon-espace/double-authentification`). Un membre l'active avec
  une application d'authentification (codes à usage unique TOTP, RFC 6238, 6 chiffres, 30 s) : une
  clé est proposée, elle n'est active qu'après la saisie d'un code valide ; huit codes de secours à
  usage unique sont alors affichés **une seule fois** (seules leurs empreintes SHA-256 sont
  conservées). Ensuite, après le mot de passe, la session reste bloquée tant qu'un code n'a pas été
  donné : toute page mène à « Vérification en deux étapes », toute requête de l'API répond 401 sauf
  `POST /api/v1/auth/second-factor` (la réponse de `POST /api/v1/auth/login` indique
  `secondFactorRequired`). Un code n'est jamais accepté deux fois ; un code de secours remplace une
  fois l'application. La personne la désactive avec un code valide ; un administrateur de la
  plateforme la réinitialise pour un autre compte (appareil perdu), ce qui ferme aussi ses sessions
  et figure dans l'historique des décisions. La clé n'apparaît plus après l'activation. La double
  validation humaine des actes critiques (PAT-03) est un contrôle distinct, non traité ici.
- **Déconnexion à distance.** Depuis « Mon espace », un membre ferme toutes ses sessions ouvertes
  (« Se déconnecter de tous mes appareils ») ; un administrateur de la plateforme ferme celles d'un
  compte (« Fermer ses sessions », ou `POST /api/v1/accounts/{id}/sessions/revoke`). Toute session
  ouverte avant la fermeture est refusée à sa requête suivante, pages comme API. La suspension d'un
  compte ferme aussi ses sessions : une réintégration ne les rouvre pas. Chaque fermeture figure
  dans l'historique des décisions du compte. Le retrait d'une habilitation, lui, est effectif dès la
  requête suivante sans fermer la session : les droits sont vérifiés à chaque requête.

## Habilitations

- Un compte a au plus un **rôle par structure** : membre < coordinateur < administrateur ; chaque
  rôle inclut les droits du précédent.
- Un administrateur de structure attribue et retire les rôles **dans sa structure uniquement**
  (`/fr/structures/{id}/membres`).
- Les données internes d'une structure sont invisibles (404) pour les autres.
- **Administration et droits métier sont distincts.** Un administrateur de la plateforme valide les
  comptes, crée les structures, gère les référentiels communs, attribue et retire les habilitations,
  consulte l'historique des décisions et l'usage de l'IA de chaque structure. Il n'a **aucun droit
  automatique** sur le contenu d'une structure (fiches non publiques, études, projets, missions,
  exercices, contributions, attestations, publications en préparation, médias, demandes
  d'adhésion, compétences des membres, assistance du Cerveau) : il lui faut une habilitation dans
  cette structure, dont l'attribution est tracée dans l'historique des décisions.
- **Personne ne s'attribue un accès.** Ni un administrateur de structure ni un administrateur de la
  plateforme ne peut attribuer ou modifier sa propre habilitation (403) : un autre administrateur
  doit le faire.
- **Accès exceptionnel** (`/fr/admin/acces-exceptionnels`, `/api/v1/exceptional-accesses`,
  LOT 01 étape 5). Un administrateur de la plateforme qui doit consulter le contenu d'une structure
  sans y être habilité le demande avec une **justification** (20 caractères au moins), pour **une
  structure** et **un rôle** (membre ou coordinateur, jamais administrateur de la structure),
  pour **1 à 24 heures**. Rien ne s'ouvre avant l'**approbation préalable par un autre
  administrateur de la plateforme** (personne ne décide de sa propre demande, 403). Demandeur et
  approbateur doivent avoir la **double authentification** active (403 sinon). L'accès commence à
  l'approbation, **prend fin de lui-même** à l'heure prévue (« Expiré »), peut être **révoqué
  plus tôt** par son bénéficiaire ou un administrateur de la plateforme, et se **renouvelle par une
  nouvelle demande**. Chaque usage (lecture ou action sur le contenu de la structure) est **tracé**
  — les usages à moins d'une minute d'intervalle comptent pour un — et chaque étape (demande,
  approbation, refus, révocation) figure dans l'historique des décisions du bénéficiaire et de la
  structure. Choix provisoire, en attente de l'ADESS : la « personne compétente distincte » est un
  autre administrateur de la plateforme. Les habilitations métier ordinaires ne sont pas
  concernées.

## Compétences

- Un référentiel commun de compétences (codes stables, libellés fr / en) est géré par les
  administrateurs de la plateforme.
- Un membre déclare ses compétences avec un niveau (débutant, intermédiaire, expert) ; un
  coordinateur d'une de ses structures les **vérifie**. Seules les compétences vérifiées figurent sur
  les attestations.
