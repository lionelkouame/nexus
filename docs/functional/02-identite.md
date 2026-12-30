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
  fois l'application. **Après cinq codes faux de suite, la vérification est suspendue 15 minutes**
  pour le compte, quels que soient l'appareil et la session (429) ; même un code juste est alors
  refusé. Passé ce délai, chaque nouveau code faux la suspend à nouveau, et seul un code juste remet
  le compte à zéro. La personne la désactive avec un code valide ; un administrateur de la
  plateforme la réinitialise pour un autre compte (appareil perdu), ce qui ferme aussi ses sessions
  et figure dans l'historique des décisions. La clé n'apparaît plus après l'activation. La double
  validation humaine des actes critiques (PAT-03) est un contrôle distinct, non traité ici : une
  double authentification ne vaut jamais double validation.
- **Double authentification obligatoire** (complément du 14 décembre 2026, Q4). Elle est
  **obligatoire pour les comptes administratifs** — administrateur de la plateforme, administrateur
  d'une structure — et pour **tout accès privilégié** : accès exceptionnel, exercice d'un pouvoir
  tenu par mandat ou par délégation. Sans elle, aucun de ces droits ne s'exerce (403 « This
  sensitive action requires an active two-factor authentication. ») : le compte garde ses usages
  courants, dont l'activation elle-même, et ses droits restent en attente ; un administrateur de
  structure garde ce que fait un coordinateur. Un administrateur de la plateforme qui ouvre le
  back-office sans l'avoir activée est conduit à la page d'activation, et « Mon espace » rappelle
  l'obligation. **Un compte courant n'a aucune obligation.** Un compte administratif, ou une
  personne qui tient un pouvoir, **ne la désactive pas** (403). La **récupération** après perte de
  l'appareil passe par la réinitialisation par un autre administrateur de la plateforme : elle
  ferme les sessions et **suspend les droits administratifs et privilégiés jusqu'à la nouvelle
  activation** ; un accès exceptionnel en cours cesse de s'appliquer. Seule exception : mettre fin
  à un accès exceptionnel reste possible sans elle, car cela ne fait que fermer un droit. Les dispositifs existants
  (TOTP, codes de secours, vérification en deux étapes à la connexion) sont conservés. La
  séparation entre compte privilégié et compte d'usage courant d'une même personne relève de
  l'organisation : la plateforme ne l'impose pas.
- **Changement de mot de passe** (`/fr/mon-espace/mot-de-passe`, `POST /api/v1/me/password`). Une
  personne change son mot de passe en donnant l'actuel. Ses autres sessions se ferment, celle qui a
  fait le changement continue, et le changement figure dans l'historique des décisions, sans aucun
  mot de passe. Les mots de passe actuels faux comptent avec les codes faux : après cinq de suite,
  la vérification est suspendue 15 minutes.
- **Déconnexion à distance.** Depuis « Mon espace », un membre ferme toutes ses sessions ouvertes
  (« Se déconnecter de tous mes appareils ») ; un administrateur de la plateforme ferme celles d'un
  compte (« Fermer ses sessions », ou `POST /api/v1/accounts/{id}/sessions/revoke`). **Activer ou
  désactiver la double authentification ferme les autres sessions du compte** ; celle qui a fait le
  changement continue. Toute session ouverte avant la fermeture est refusée à sa requête suivante,
  pages comme API. La suspension d'un compte ferme aussi ses sessions : une réintégration ne les rouvre pas. Chaque fermeture figure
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
  pour **1 à 24 heures**. Rien ne s'ouvre avant l'**approbation préalable par l'autorité compétente
  de la structure concernée** : son président, ou une personne qu'il a expressément déléguée pour
  ce pouvoir (page « Accès exceptionnels à décider » depuis « Mon espace »). Personne ne décide de
  sa propre demande, et **un autre administrateur de la plateforme ou de la structure n'approuve
  pas par son seul rôle** (403). **Sans autorité compétente enregistrée, la demande reste
  suspendue** et rien ne s'ouvre. Demandeur et approbateur doivent avoir la **double
  authentification** active (403 sinon). Le **titre** auquel la décision est prise (mandat ou
  délégation) est conservé. L'accès commence à l'approbation, **prend fin de lui-même** à l'heure
  prévue (« Expiré »), peut être **révoqué plus tôt** par son bénéficiaire, un administrateur de
  la plateforme ou l'autorité compétente de la structure, et se **renouvelle par une nouvelle
  demande**. Il ne donne aucun droit métier général, patrimonial ou entre structures. Chaque usage (lecture ou action sur le contenu de la structure) est **tracé**
  — les usages à moins d'une minute d'intervalle comptent pour un — et chaque étape (demande,
  approbation, refus, révocation) figure dans l'historique des décisions du bénéficiaire et de la
  structure. Règle issue du complément du 14 décembre 2026 (proposition à confirmer par la
  Présidence) ; elle remplace le choix provisoire d'une approbation par un autre administrateur de
  la plateforme. Les habilitations métier ordinaires ne sont pas concernées.

## Mandats, fonctions et délégations

Complément du LOT 01 du 14 décembre 2026 (§ 2), étape 3. Pages : `/fr/structures/{id}/mandats` ;
API : `/api/v1/structures/{id}/mandates`, `/api/v1/structures/{id}/delegations`. Décision
d'architecture : ADR 0025.

- **Notions séparées.** L'identité (le compte), l'adhésion, la fonction ou le mandat, la délégation
  et l'habilitation sont cinq notions distinctes. Une fonction ne donne aucun droit sur le contenu
  de la structure ni aucun droit d'administration : ceux-ci viennent d'une habilitation.
- **Fonction.** Une personne, une structure, une fonction de la liste de référence, la **référence
  de la preuve de désignation** (obligatoire), une période, le pouvoir de signature. La liste
  distingue les fonctions statutaires (président, secrétaire général, trésorier, leurs adjoints,
  membre du conseil d'administration, membre du comité d'éthique et de conformité, représentant élu
  d'un collège ; pour la structure internationale : conseil de garantie et son coordinateur) et les
  fonctions non statutaires (responsable ou référent de pôle, de projet ou de mission,
  contributeur, intervenant conventionné).
- **Qui enregistre.** Un administrateur de la structure ou de la plateforme enregistre la décision
  de l'instance compétente, et sa fin (démission, révocation, remplacement) avec la référence de la
  décision. La plateforme n'invente aucune décision. **Personne n'enregistre ni ne termine son
  propre mandat** (403).
- **Une personne à la fois** pour président, secrétaire général, trésorier et coordinateur du
  conseil de garantie (409 sinon). Une même personne ne tient pas deux fois la même fonction.
- **Textes de référence.** Un mandat repose sur les **actes en vigueur** ou sur les **textes cibles
  2027**. Dans le second cas il est « préparé, sans effet » : il sert à préparer et à tester les
  listes cibles et ne donne aucun pouvoir.
- **Délégation.** Le titulaire d'un mandat qui tient un pouvoir le délègue expressément à une autre
  personne, pour **un pouvoir**, un objet, une référence écrite et une **durée limitée**. Un
  délégataire ne délègue pas à son tour ; un rôle technique ne délègue rien (403). La délégation ne
  dure pas plus longtemps que le mandat et **cesse avec lui**. Elle est révoquée par qui l'a
  donnée, par le titulaire actuel du pouvoir, ou par le délégataire qui y renonce.
- **Pouvoirs** réservés à l'autorité compétente : approuver un accès exceptionnel, autoriser une
  diffusion hors de la structure, autoriser l'exploitation par IA, approuver un document. Seul le
  président les tient par sa fonction ; toute autre personne a besoin d'une délégation. Cette règle
  est une proposition à confirmer par la Présidence.
- **Suspension.** Suspendre un compte ou un accès **ne met pas fin au mandat**, qui reste affiché
  « en cours » avec la mention du compte suspendu. La personne ne peut plus agir sur la plateforme ;
  la voie hors plateforme par laquelle elle exerce ses droits maintenus reste à définir par
  l'ADESS.
- **Traçabilité.** Chaque enregistrement, fin de mandat, délégation et révocation figure dans
  l'historique des décisions de la personne et de la structure.
- **Limites.** Les règles de composition des instances (taille du conseil, du bureau, du comité) ne
  sont pas contrôlées : la gouvernance est hors du LOT 01. La plateforme conserve la référence de la
  preuve, pas la preuve elle-même.

## Compétences

- Un référentiel commun de compétences (codes stables, libellés fr / en) est géré par les
  administrateurs de la plateforme.
- Un membre déclare ses compétences avec un niveau (débutant, intermédiaire, expert) ; un
  coordinateur d'une de ses structures les **vérifie**. Seules les compétences vérifiées figurent sur
  les attestations.
