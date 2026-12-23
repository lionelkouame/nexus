# Documentation fonctionnelle de l'écosystème

Cette documentation décrit **ce que fait** la plateforme, composante par composante, et le parcours
type d'un bénévole jusqu'à la capitalisation de la connaissance. Le **comment** (couches, ports,
conventions) est dans le [guide d'architecture](../architecture/overview.md) et les
[ADR](../architecture/adr/README.md). Chaque règle citée ici est couverte par un scénario Behat en
français dans `features/` : ce sont eux qui font foi.

## Composantes

| #   | Composante                                                     | Ce qu'elle apporte                                               | Scénarios                         |
| --- | -------------------------------------------------------------- | ---------------------------------------------------------------- | --------------------------------- |
| 1   | [Organisation internationale et multisite](01-organisation.md) | Réseau de structures (internationale, nationales), langues       | `features/organisation`           |
| 2   | [Identité, confiance et habilitations](02-identite.md)         | Comptes validés par un humain, rôles par structure, compétences  | `features/identite`               |
| 3   | [Back-office commun](03-back-office.md)                        | Validation des comptes, adhésions, tableau de bord               | `features/back-office`            |
| 4   | [ADESS Connect](04-connect.md)                                 | Projets, missions, candidatures, contributions                   | `features/connect`                |
| 5   | [Parcours bénévole](05-parcours-benevole.md)                   | Journal d'activité, attestations vérifiables                     | `features/benevolat`              |
| 6   | [Notifications et suivi](06-notifications.md)                  | Notifications, récapitulatifs par e-mail, rappels                | `features/notifications`          |
| 7   | [ADESS Knowledge](07-knowledge.md)                             | Fiches de connaissance, qualification, recherche                 | `features/knowledge`              |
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
make fixtures
```

La commande vide la base de **développement** puis la recharge via les use cases (les invariants du
Domain s'appliquent donc aussi aux données de démo). Tous les comptes ont le mot de passe
`demo-adess-2026`.

La double authentification étant obligatoire pour les comptes administratifs et les accès
privilégiés, `admin@adess.demo`, `marc@adess.demo`, `sofie@adess.demo` et `paule@adess.demo` en
ont une, avec une **clé de démonstration publique** : `ADESSDEMO2627ADESSDEMO2627ADESSD` (à saisir
dans une application d'authentification, TOTP 6 chiffres, 30 s), ou l'un des codes de secours à
usage unique `DEMO1-ADESS` à `DEMO8-ADESS`. Ces valeurs ne protègent rien : elles n'existent que
dans les données de développement.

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

Le jeu couvre chaque composante : réseau à quatre structures, compétences (dont une vérifiée),
projet et missions, contribution validée et attestation, fiches qualifiées et brouillons, exercice
terminé avec RETEX capitalisé, exercice planifié, étude publiée et étude en brouillon, sites français
et belge (fr / nl), thématiques et budget IA. `tests/Functional/Fixtures/DemoFixturesTest.php`
vérifie qu'il se charge et reste cohérent.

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
