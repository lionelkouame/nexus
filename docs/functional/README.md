# Documentation fonctionnelle de l'écosystème

Cette documentation décrit **ce que fait** la plateforme, composante par composante, et le parcours
type d'un bénévole jusqu'à la capitalisation de la connaissance. Le **comment** (couches, ports,
conventions) est dans le [guide d'architecture](../architecture/overview.md) et les
[ADR](../architecture/adr/README.md). Chaque règle citée ici est couverte par un scénario Behat en
français dans `features/` : ce sont eux qui font foi.

## Composantes

| #   | Composante                                                     | Ce qu'elle apporte                                               | Scénarios                         |
| --- | -------------------------------------------------------------- | ---------------------------------------------------------------- | --------------------------------- |
| 1   | [Organisation internationale et multisite](01-organisation.md) | Réseau de structures, langues, organisations adhérentes          | `features/organisation`           |
| 2   | [Identité, confiance et habilitations](02-identite.md)         | Comptes validés par un humain, rôles par structure, compétences  | `features/identite`               |
| 3   | [Back-office commun](03-back-office.md)                        | Validation des comptes, adhésions, tableau de bord               | `features/back-office`            |
| 4   | [ADESS Connect](04-connect.md)                                 | Projets, missions, candidatures, contributions                   | `features/connect`                |
| 5   | [Parcours bénévole](05-parcours-benevole.md)                   | Journal d'activité, attestations vérifiables                     | `features/benevolat`              |
| 6   | [Notifications et suivi](06-notifications.md)                  | Notifications, récapitulatifs par e-mail, rappels                | `features/notifications`          |
| 7   | [ADESS Knowledge](07-knowledge.md)                             | Fiches de connaissance, qualification, recherche, veille         | `features/knowledge`              |
| 8   | [ADESS Global Crisis](08-crise.md)                             | Exercices de simulation, injects, RETEX                          | `features/crise`                  |
| 9   | [Cerveau ADESS](09-cerveau.md)                                 | Référentiel de thématiques, assistance par règles                | `features/cerveau`                |
| 10  | [ADESS AI](10-ia.md)                                           | Suggestions d'IA validées par un humain, budget par structure    | `features/knowledge/*-ia.feature` |
| 11  | [Sites institutionnels](11-sites.md)                           | Site public par structure et par langue, blog de sensibilisation | `features/sites`                  |
| 12  | [Études](12-etudes.md)                                         | Études collaboratives, relecture, publication en fiche           | `features/etudes`                 |

## Rôles

| Rôle                            | Portée         | Peut notamment                                                                                 |
| ------------------------------- | -------------- | ---------------------------------------------------------------------------------------------- |
| Visiteur                        | —              | Lire le réseau, les sites publics, les fiches publiques, vérifier une attestation              |
| Membre                          | Une structure  | Candidater aux missions, déclarer ses contributions, écrire des fiches, contribuer à une étude |
| Coordinateur                    | Une structure  | Créer projets, missions, exercices, études ; valider contributions et fiches                   |
| Administrateur de structure     | Une structure  | Tout ce que fait un coordinateur, plus habilitations, attestations, publication du site        |
| Administrateur de la plateforme | Tout le réseau | Valider les comptes, gérer les référentiels, fixer les budgets IA                              |

Les droits sont **cloisonnés par structure** : une donnée interne d'une structure n'existe pas
(404) pour qui n'en est pas membre.

## Opérations simultanées

Quand deux personnes agissent **au même moment** sur la même fiche (par exemple, deux
administrateurs qui décident de la même demande d'adhésion), une seule action est retenue. L'autre
est refusée **sans rien enregistrer**, et la décision déjà prise n'est jamais écrasée :

- sur les pages, la personne revient sur la page d'où elle a agi, avec le message « La fiche a été
  modifiée par une autre personne pendant votre action. Rien n'a été enregistré : vérifiez-la et
  recommencez. » ;
- par l'API, la réponse est 409.

Cela vaut pour toute fiche qui change après sa création : comptes, adhésions et demandes,
accès exceptionnels, contributions et participations, fiches de connaissance, études, exercices,
articles, médias, compétences, préférences, thématiques, budgets et suggestions d'IA
([ADR 0024](../architecture/adr/0024-optimistic-locking-of-changed-entities.md),
`features/systeme/operations-simultanees.feature`).

## Données de démonstration

```console
make fixtures       # tout le jeu de données, une à deux minutes
make fixtures-demo  # seulement le parcours guidé, quelques secondes
```

Chaque commande vide la base de **développement** puis la recharge via les use cases (les invariants du
Domain s'appliquent donc aussi aux données de démo). Tous les comptes ont le mot de passe
`demo-adess-2026`.

En développement, la page de connexion contient un volet replié **« Comptes de test »** : tous les
comptes chargés, avec leurs rôles, une recherche, un bouton pour copier chaque valeur et un bouton pour
se connecter directement. Pour un compte à double authentification, le code du moment est proposé à
l'étape suivante. Ce volet est produit par le serveur en environnement `dev` seulement : ses classes ne
sont pas enregistrées en production.

La double authentification étant obligatoire pour les comptes administratifs et les accès
privilégiés, `admin@adess.demo`, `marc@adess.demo`, `sofie@adess.demo` et `paule@adess.demo` en
ont une, avec une **clé de démonstration publique** : `ADESSDEMO2627ADESSDEMO2627ADESSD` (à saisir
dans une application d'authentification, TOTP 6 chiffres, 30 s), ou l'un des codes de secours à
usage unique `DEMO1-ADESS` à `DEMO8-ADESS`. Ces valeurs ne protègent rien : elles n'existent que
dans les données de développement. Dans le jeu complet, les administrations et les présidences des
autres structures, ainsi que la seconde administration de la plateforme, ont la même clé.

| Compte             | Rôle                                             |
| ------------------ | ------------------------------------------------ |
| `admin@adess.demo` | Administratrice de la plateforme                 |
| `marc@adess.demo`  | Administrateur d'ADESS France                    |
| `chloe@adess.demo` | Coordinatrice d'ADESS France                     |
| `remi@adess.demo`  | Coordinateur d'ADESS France (relecteur)          |
| `lea@adess.demo`   | Bénévole d'ADESS France                          |
| `sofie@adess.demo` | Administratrice d'ADESS Belgique                 |
| `nina@adess.demo`  | Compte validé, candidature d'adhésion en attente |
| `paul@adess.demo`  | Compte en attente de validation                  |
| `paule@adess.demo` | Présidente d'ADESS France                        |
| `olga@adess.demo`  | Représentante de l'organisation Alpha            |
| `omar@adess.demo`  | Utilisateur de l'organisation Alpha              |
| `bruno@adess.demo` | Représentant de l'organisation Bêta              |

Ce parcours guidé (`make fixtures-demo`) couvre chaque composante : réseau à quatre structures,
compétences (dont une vérifiée), projet et missions, contribution validée et attestation, fiches
qualifiées et brouillons, exercice terminé avec RETEX capitalisé, exercice planifié, étude publiée et
étude en brouillon, sites français et belge (fr / nl), thématiques et budget IA.

### Données de volume

`make fixtures` y ajoute environ dix mois d'activité, répartis jusqu'au jour du chargement, pour
essayer les listes, les filtres, les paginations, les retards et les rapports :

- **Réseau** : huit structures (France, Belgique, Côte d'Ivoire, Sénégal, Cameroun, Canada, Suisse et
  l'instance internationale), plus de 200 comptes, candidatures et adhésions dans tous les états.
- **ADESS Connect** : plus de 200 missions passées et à venir, contributions déclarées, validées et
  rejetées, attestations.
- **Connaissance et crise** : fiches à chaque étape et à chaque niveau de diffusion, suggestions et
  usages d'une IA **fictive** (aucun modèle n'est appelé), exercices planifiés, en cours et terminés,
  études.
- **Sites publics** : une année d'articles par structure, traduits en néerlandais, anglais ou
  allemand, planifiés, dépubliés ou en relecture.
- **Gouvernance** : fonctions, délégations, accès exceptionnels, documents et sources suivies.
- **Organisations** : une trentaine d'organisations inventées, leurs plans d'amélioration, leurs
  revues, leurs demandes d'expertise et le partage de leurs indicateurs.
- **Démonstration** : des parties à plusieurs étapes, avec leurs invités.

Comptes utiles en plus de ceux du parcours guidé :

| Compte                              | Rôle                                                     |
| ----------------------------------- | -------------------------------------------------------- |
| `irene.santos@adess.demo`           | Administration de l'instance internationale              |
| `ivan.keller@adess.demo`            | Coordination de l'instance internationale                |
| `adam.technique@adess.demo`         | Seconde administration de la plateforme                  |
| `representant.tilleuls@adess.demo`  | Représentation d'une organisation au plan bien rempli    |
| `equipe.tilleuls@adess.demo`        | Équipe de la même organisation                           |
| `representant.beguinage@adess.demo` | Représentation d'une organisation belge                  |
| `representant.<clé>@adess.demo`     | Autres organisations : clés dans `OrganisationCatalogue` |

Les membres des structures ont une adresse `prenom.nom@adess.demo` ; leurs noms et leurs rôles sont
dans `Fixtures/Volume/Cast.php`.

**Tout est inventé** : personnes, organisations, références et textes. Les organisations dont le nom
finit par « (fictive) » portent l'indicateur _fictive_ de l'application, qui les exclut des rapports
collectifs. Celles dont le nom finit par « (exemple) » sont tout aussi inventées mais ne le portent
pas : sans elles, le rapport national serait vide. Le rapport international reste fermé
(`INTERNATIONAL_REPORTS_ACCESS=closed`) : son ouverture est une décision de gouvernance.

`tests/Functional/Fixtures/DemoFixturesTest.php` vérifie le parcours guidé et
`tests/Functional/Fixtures/VolumeFixturesTest.php` que le jeu complet se charge et montre chaque statut.

## Parcours type

1. **Inscription** — Nina crée son compte sur `/fr/inscription`. Il reste en attente : un
   administrateur de la plateforme le valide dans `/fr/admin/comptes` (prévention des faux comptes).
2. **Adhésion** — Depuis `/fr/reseau`, Nina demande à adhérer à ADESS France. Un administrateur de
   la structure accepte la demande (`/fr/structures/{id}/adhesions`) : elle devient membre.
3. **Compétences** — Dans `/fr/mon-espace/competences`, elle déclare ses compétences ; un
   coordinateur les vérifie.
4. **Mission** — Une coordinatrice crée un projet et publie des missions. Nina candidate, elle est
   affectée, puis déclare le temps passé (`/fr/mon-espace/contributions`) ; la coordinatrice valide.
5. **Valorisation** — La contribution validée alimente son journal d'activité ; un administrateur de
   la structure émet une attestation, vérifiable par quiconque grâce à son code
   (`/fr/attestations/verifier`).
6. **Suivi** — À chaque étape, Nina reçoit une notification, et un récapitulatif par e-mail selon
   ses préférences (`/fr/mon-espace/preferences`).
7. **Crise** — Elle s'inscrit à un exercice de simulation ; pendant sa conduite elle reçoit les
   injects déclenchés. Le RETEX est consigné puis capitalisé en fiche de connaissance.
8. **Connaissance** — Elle rédige une fiche ; un coordinateur (autre qu'elle) la valide. L'IA peut
   proposer un résumé, appliqué seulement si un humain l'accepte. La fiche est classée par
   thématique et retrouvée par la recherche et par le Cerveau ADESS.
9. **Étude** — Invitée comme contributrice, elle rédige l'analyse d'une étude ; un coordinateur
   autre que le pilote la valide, puis l'étude est publiée en fiche de connaissance.
10. **Rayonnement** — Les actualités de la structure sont publiées sur son site public, dans chacune
    de ses langues.
