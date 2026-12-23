# 1. Organisation internationale et multisite

Le réseau est un arbre de **structures** : une structure **internationale** (ADESS International)
et des structures **nationales** rattachées, une par pays.

- Chaque structure a un **code** stable (`ADESS-FR`), un nom, un pays (structures nationales) et
  une liste de **langues** ; la première est sa langue par défaut.
- Le réseau est public : `/fr/reseau`, `GET /api/v1/structures`.
- L'interface est disponible en français et en anglais (`/fr`, `/en`) ; les contenus (publications
  des sites) sont rédigés dans les langues de chaque structure.
- Les administrateurs de la plateforme agissent sur tout le réseau ; les autres rôles sont portés
  par une structure (voir [Identité](02-identite.md)).

## Organisations adhérentes

Une **organisation adhérente** est une personne morale rattachée à une association nationale
(LOT 01, étape 4 ; GC-01, GC-02). Ce n'est pas une structure du réseau. Deux lectures sont
séparées :

| Lecture                                      | Qui                                                                           | Contenu                                                                    |
| -------------------------------------------- | ----------------------------------------------------------------------------- | -------------------------------------------------------------------------- |
| **Dossier** (`/fr/organisations/{id}`)       | Administrateurs de l'association, et autorité compétente pour l'éligibilité   | Statut, convention, critères vérifiés, accès, historique                   |
| **Espace** (`/fr/organisations/{id}/espace`) | Personnes ayant un accès en vigueur à cette organisation, et **elles seules** | Contenu privé de l'organisation ; accès et historique pour le représentant |

Pour toute autre personne, l'espace **n'existe pas** (404) : autre organisation, bénévole,
coordinateur, administrateur de l'association ou de la plateforme, ADESS International. Le dossier
ne montre jamais le contenu de l'espace.

- **Statut** : candidate → admise (référence de la convention obligatoire) ⇄ suspendue → terminée.
  Suspendre ferme l'espace aussitôt ; terminer retire aussi tous les accès, définitivement.
- **Représentant** : l'administrateur de l'association l'enregistre sur preuve de désignation, jamais
  lui-même. Le représentant demande les autres accès et peut les retirer.
- **Accès personnel** : demandé par le représentant, **accordé** par l'association, puis **accepté**
  par la personne avec ses engagements de confidentialité. Il a toujours une date de fin (366 jours
  au plus). Le retrait, motivé, prend effet à la requête suivante. Un accès refusé, retiré ou expiré
  ne revient pas : il faut une nouvelle demande.
- **Éligibilité à Global Crisis** : l'autorité compétente (présidence ou délégation expresse,
  [ADR 0025](../architecture/adr/0025-competent-authority-through-mandates-and-delegations.md)) fixe
  les critères et décide. **Aucun critère n'existe par défaut, et sans critère aucune organisation
  n'est éligible.** Il faut aussi une organisation admise et un représentant en place. Remplir les
  conditions, paiement compris, ne décide rien. Si une condition cesse d'être remplie, la décision
  reste enregistrée mais n'a plus d'effet ; après une suspension, elle est à reprendre.
- **Global Crisis reste fermé** en accès réel, même pour une organisation éligible.
- Chaque étape figure dans l'historique, qui ne s'efface pas.

## Plan d'amélioration

Dans l'espace privé (`/fr/organisations/{id}/espace/plan`, LOT 04, § 1), une **liste unique** réunit
les suggestions, les décisions et les actions. L'organisation décide seule. Un silence, un retard ou
un refus n'a aucun autre effet, et le plan n'établit **aucune conformité** ni aucun score.

- **Suggestion** : notée par un représentant, tirée d'un axe d'amélioration du RETEX d'un exercice
  qu'il peut lire (par l'API), ou **envoyée par un administrateur de l'association**. Celui-ci dépose
  sans rien relire : ni le plan, ni la décision, ni son motif.
- **Ce qu'elle affirme** : une portée (obligation potentielle, obligation confirmée pour le périmètre
  examiné, orientation volontaire, information insuffisante) et un constat (documenté, manquant, à
  vérifier, non évalué, non applicable). Une obligation confirmée exige une source et une
  justification ; « non applicable » exige un motif. La source peut être une référence active de
  l'association ([veille](07-knowledge.md)) : elle est **copiée** telle qu'elle est ce jour-là. Ce
  qui manque s'affiche « Non renseigné ».
- **Décision** d'un représentant : consultée, acceptée, reportée (motif et date de réexamen),
  refusée ou retirée (motif). Seule une acceptation ouvre une **action**.
- **Action** : une personne responsable ayant un accès en vigueur, un justificatif attendu, une
  échéance facultative, et la procédure ou l'exercice lié. Elle est à faire, en cours, **réalisée
  (déclarée)**, **vérifiée sur preuve**, close ou rouverte. « En retard » se déduit de l'échéance.
- **Déclarer, vérifier et clore sont distincts.** La vérification exige un justificatif et une autre
  personne que celle qui a déclaré. Clore garde ce qui était établi ; clore sans réalisation exige un
  motif et n'établit rien. L'efficacité n'est jamais affirmée.
- **Réouverture** motivée : les justificatifs et l'historique restent, mais il faut une nouvelle
  preuve. Un report d'échéance, motivé, garde la date initiale visible.
- **Lecture** : les représentants voient tout le plan ; une autre personne de l'espace ne voit que
  les actions dont elle est responsable. Pour tous les autres, rien n'existe (404).
- Un justificatif est pour l'instant une **référence**, pas un fichier déposé.

### Relances et révisions

Chaque matin, `app:plans:remind` signale ce qui attend (LOT 04, § 2). Une relance **ne décide de
rien** et n'a aucun autre effet.

| Ce qui attend                                       | Relances par défaut                          | Destinataire                                                 |
| --------------------------------------------------- | -------------------------------------------- | ------------------------------------------------------------ |
| Suggestion sans décision, consultée ou non          | J+7, puis J+15                               | Représentants                                                |
| Suggestion reportée                                 | Le jour de réexamen choisi                   | Représentants                                                |
| Action à réaliser                                   | J−30, J−7, puis une fois l'échéance dépassée | Responsable ; à défaut d'accès en vigueur, les représentants |
| Révision d'un document, d'un exercice ou d'un RETEX | J−30, J−7, puis une fois dépassée            | Représentants                                                |

- Une seule notification par personne et par organisation à chaque passage. La même relance n'est
  jamais envoyée deux fois ; une nouvelle échéance ou une réouverture a les siennes. Après un
  passage manqué, seule la relance du jour part.
- La notification et l'e-mail récapitulatif nomment **l'organisation, jamais le contenu** du plan.
- Une décision, un report, une réalisation déclarée, une réaffectation ou la perte de l'accès arrête
  les relances : la notification devient « sans objet » et ne part plus par e-mail. Elle n'est pas
  marquée comme lue. Le plan garde la trace des envois, distincts de la consultation et de la décision.
- **Révisions** : dernière revue, prochaine revue, résultat et suite. L'élément est désigné par son
  nom, rien n'en est copié.
- Délais réglables pour toute la plateforme : `PLAN_REMINDER_WAITING_FIRST`,
  `PLAN_REMINDER_WAITING_SECOND`, `PLAN_REMINDER_DUE_EARLY`, `PLAN_REMINDER_DUE_NEAR` (en jours).

### Évolution d'une référence

Quand la référence active copiée dans une suggestion évolue, la suggestion et son action passent
« à réexaminer » (LOT 04, § 4). Le rapprochement se calcule **dans l'espace privé, à la lecture** : la
veille de l'association n'apprend ni quelles organisations ni quelles actions sont concernées.

| Évolution                                   | Ce que l'organisation voit                      | Décisions possibles                                    |
| ------------------------------------------- | ----------------------------------------------- | ------------------------------------------------------ |
| Signalée, à vérifier ou pas encore en usage | Référence et nature, « contenu non validé »     | Ne rien changer, reporter                              |
| Nouvelle version en usage                   | Comparaison : résumé, limites, dates distinctes | Ne rien changer, reporter, rouvrir l'action, remplacer |
| Abrogation au contenu validé                | Idem                                            | Ne rien changer, reporter, rouvrir l'action            |
| Validité non établie (référence retirée)    | La référence concernée                          | Ne rien changer, reporter, rouvrir l'action            |

- **Rien ne se rouvre tout seul.** Un représentant décide, avec un motif. Les justificatifs et
  l'historique restent.
- **Rouvrir** vaut pour une action réalisée ou close. **Remplacer** clôt l'action en cours, retire la
  suggestion si elle attendait encore, et crée une nouvelle suggestion sur la version en usage :
  elle reste à décider, avec une portée « information insuffisante ».
- Une décision vaut pour cette évolution. Un signal écarté puis confirmé est de nouveau à examiner.
- Les représentants reçoivent une relance au signalement, puis une à la confirmation.
- Une suggestion refusée ou retirée, ou une action abandonnée, n'est plus concernée. Une source
  écrite à la main ne peut pas être suivie.

### Rapport privé

`/fr/organisations/{id}/espace/rapport`, pour les **représentants seulement**, à l'écran ou en CSV
(LOT 04, § 6). La période est libre ; le dernier mois, trimestre ou année complets sont proposés.

- **Taux réalisé** : actions réalisées, déclarées ou vérifiées, sur les actions acceptées retenues.
  **Taux vérifié** : actions vérifiées, sur le même dénominateur. Sans action retenue : « non
  calculable ».
- Chaque action compte **une fois**, dans un seul état. Close après réalisation, elle reste
  réalisée ; rouverte, elle ne l'est plus. Close **sans** réalisation, elle est comptée à part, hors
  du dénominateur. Une suggestion non acceptée n'y entre jamais.
- Échéance absente, échéance reportée et retard sont distingués.
- L'état à une date se **recalcule depuis l'historique** : la comparaison avec la veille de la
  période suit donc la même méthode, et un rapport passé donne toujours le même résultat.
- Les suggestions à décider ou à réexaminer et les révisions sont données **à ce jour**.
- Aucun score, aucun classement, aucune mesure de conformité. L'efficacité est « non évaluée ».
- Le rapport ne part jamais tout seul : ni envoi périodique, ni partage avec l'association.

### Bilans collectifs

Une organisation choisit, **indicateur par indicateur**, ce qui peut être compté hors de son espace
(`/fr/organisations/{id}/espace/partage`, LOT 04, § 7). Quatre indicateurs existent : activité
observée, demandes d'expertise, actions et exercices documentés, besoins collectifs. Chacun est
partagé avec l'association nationale, avec elle et ADESS International, ou pas du tout. Un plan
n'est pas même lu pour un indicateur non partagé. Rien n'étant stocké, un **retrait prend effet tout
de suite**, y compris pour les périodes passées.

- **Bilan national** (`/fr/structures/{id}/bilan-collectif`, administrateurs de l'association) : des
  totaux, sans nommer d'organisation. Il distingue *partagé*, *aucune activité*, *données absentes*,
  *non partagé ou retiré* et *sans réponse*. Un total que personne ne partage est « non disponible »,
  jamais zéro.
- **Bilan international** (`/fr/bilan-international`, administrateurs d'International) : fermé tant que
  `INTERNATIONAL_REPORTS_ACCESS` ne vaut pas `open`. Il porte sur un **trimestre terminé**. Un chiffre
  n'est publié que si au moins `COLLECTIVE_REPORT_THRESHOLD` organisations y contribuent (5 par
  défaut, 3 au minimum, **valeur à fixer par l'ADESS**). Les autres associations sont regroupées selon
  la même règle, et le total n'additionne que ce qui est publié.
- Une organisation enregistrée comme **fictive** n'est comptée dans aucun bilan ; seul leur nombre est
  indiqué au bilan national.

Aucun score, taux, classement ni avis de conformité n'est produit. Limite connue : comparer deux
éditions d'un même trimestre, avant et après un retrait, peut révéler la part de l'organisation qui
s'est retirée.
