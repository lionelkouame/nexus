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
