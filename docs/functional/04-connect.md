# 4. ADESS Connect

- **Projets** : un coordinateur crée un projet de sa structure, avec les compétences attendues.
- **Missions** : rattachées à un projet, avec une échéance (jamais dans le passé) et éventuellement
  une compétence requise.
- **Candidature et affectation** : un membre candidate ; un coordinateur affecte un bénévole
  (`/fr/missions/{id}`), en voyant ses compétences vérifiées.
- **Contributions** : le bénévole affecté déclare le temps passé et ce qu'il a fait ; un
  coordinateur valide ou refuse (`/fr/structures/{id}/contributions`). Une contribution validée est
  reportée automatiquement dans le [journal d'activité](05-parcours-benevole.md).
- **Rappels** : chaque matin, les bénévoles affectés à une mission qui arrive à échéance sont
  prévenus (`app:missions:remind-due`).

## Demandes d'expertise des organisations

Une organisation adhérente peut demander un guide, une trame, une recommandation ou un exercice
fictif (`/fr/organisations/{id}/espace/expertise`, LOT 04, § 5). La demande est **volontaire et
minimale** : elle n'ouvre rien de l'espace privé.

1. **Demande** d'un représentant : sujet, portée, livrable, date souhaitée, et si besoin compétence
   et source avec sa version. Le **nom de l'organisation n'est montré que si elle l'a choisi**.
2. **Examen** par un coordinateur de l'association (`/fr/structures/{id}/expertises`), qui note les
   travaux existants consultés. Son accord ouvre une mission dans un projet ; aucune mission n'existe
   avant. Il peut aussi ne pas retenir la demande, ou indiquer qu'aucun expert n'est disponible, avec
   une information ou une ressource. Personne ne décide de la demande de sa propre organisation.
3. **Volontaires** : un membre se propose et déclare soit n'avoir aucun conflit d'intérêts, soit
   lequel. Seul un volontaire sans conflit déclaré peut être affecté ; une personne choisit.
   La coordination voit si la compétence demandée est vérifiée. Toute personne peut se retirer d'une
   mission, et un coordinateur peut la libérer pour affecter quelqu'un d'autre : l'autre partie est
   prévenue et les rappels s'arrêtent. Revenir demande une nouvelle candidature, avec une nouvelle
   déclaration pour une expertise ; la dernière compte.
4. **Livrable** en versions numérotées, avec sources et limites. Un coordinateur **autre que
   l'auteur** valide ou demande une reprise. L'organisation ne lit que les versions validées, sans
   le nom de l'auteur, et décide seule de leur usage.
5. **Fin** : retrait par l'organisation, remise ou absence d'expert arrêtent les rappels de la
   mission. Après la remise, une nouvelle version peut encore être soumise et relue.

Si la référence active citée est modifiée ou retirée, la demande le signale. Le livrable n'entre ni
dans Knowledge, ni dans une publication, ni dans l'IA : ces usages demandent chacun leur décision.
