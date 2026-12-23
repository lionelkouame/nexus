# 6. Notifications et suivi des activités

- Les événements qui concernent un membre (compte validé ou refusé, adhésion décidée, affectation à
  une mission, contribution validée) produisent une **notification** dans
  `/fr/mon-espace/notifications` ; les rappels d'échéance des missions aussi.
- **Préférences** (`/fr/mon-espace/preferences`) : fréquence du récapitulatif par e-mail (aucun,
  quotidien, hebdomadaire), plage de silence, disponibilité.
- Le **récapitulatif** est envoyé par une tâche planifiée horaire
  (`app:notifications:send-digests`, Symfony Scheduler) qui respecte la fréquence et la plage de
  silence de chacun.
- Les **relances du plan d'amélioration** d'une organisation ([espace privé](01-organisation.md))
  arrivent au même endroit. Une notification devenue **sans objet** n'est plus comptée ni envoyée.
