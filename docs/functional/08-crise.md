# 8. ADESS Global Crisis

> **Accès réel fermé.** Le composant est développé et testé, mais il reste **fermé** (403 pour
> tous) tant que les organisations membres, leurs représentants habilités et leurs espaces
> organisationnels ne sont pas opérationnels et validés. Il n'ouvre que dans un environnement de
> **démonstration isolé avec des données fictives** (`GLOBAL_CRISIS_ACCESS=demonstration`, réglage
> de l'environnement de développement) ; la valeur par défaut est `closed`. Simulation,
> préparation et RETEX sont conservés tels quels pour cette démonstration. Fermé, le composant
> n'est plus proposé dans les menus (« Mon espace ») et sa tuile d'accueil indique « Fermé, hors
> démonstration isolée » sans lien ; un accès direct reste refusé (403).

- **Exercices** : un coordinateur planifie un exercice de simulation (titre, scénario, date) ; les
  membres de la structure s'y inscrivent.
- **Injects** : événements programmés à T+HH:MM (par exemple « T+00:30 Appel de la préfecture »).
- **Conduite** : planifié → en cours → terminé. Pendant la conduite, le coordinateur déclenche les
  injects ; les joueurs ne voient que les injects déclenchés. La **chronologie** retrace le
  démarrage, les injects et la fin.
- **RETEX** : une fois l'exercice terminé, on consigne les points forts et les axes d'amélioration ;
  chaque enseignement peut être **capitalisé** une fois en fiche de connaissance (brouillon, soumis
  ensuite à la qualification habituelle).

## Démonstration du suivi de préparation

Un **jeu fictif** montre le suivi des actions d'une organisation imaginaire B (`/fr/demonstrations`,
LOT 04, § 8). Il suit la même ouverture que le reste du composant : fermé pour tous hors d'une
démonstration isolée.

- **Le jeu** : un coordinateur choisit la date de référence fictive. Quatre actions sont déjà
  acceptées : B1 plan de continuité (vérifié), B2 contacts (déclarés), B3 exercice (en cours, J+7),
  B4 coordination (en retard depuis J−1). Une suggestion distincte ne compte qu'une fois acceptée.
- **Le temps** n'avance que sur demande : +1, +7 ou +15 jours. À J0 : 2/4 réalisées (50 %) et 1/4
  vérifiée (25 %). À J+1, après la réouverture de B1 : 1/4 (25 %) et 0/4 (0 %).
- **SIM-REF-01 v2** est d'abord un signal non vérifié, sans effet. Validée dans le jeu, elle demande de
  réexaminer B1 ; une personne décide de le garder ou de le rouvrir, et la preuve est conservée.
- **Rien ne sort du jeu** : il rejoue en mémoire les règles réelles du plan et n'enregistre que ses
  décisions, dans ses propres tables. Aucun courrier, rappel, tâche, demande ni indicateur n'est créé.
  Un test compare toutes les autres tables avant et après une partie.
- **Le rapport fictif** porte la mention SIMULATION FICTIVE, à l'écran comme dans le fichier exporté.
- **Invités** : un accès nominatif à un seul jeu, entre deux dates, 90 jours au plus. L'invité joue,
  sans rien gérer. La révocation est immédiate. **Remettre à zéro** efface le jeu, pas les accès.

Le jeu n'enregistre aucun RETEX. Son ouverture à des invités attend la recette et l'autorisation de
l'ADESS.
