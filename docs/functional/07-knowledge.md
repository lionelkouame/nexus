# 7. ADESS Knowledge

- **Fiches de connaissance** : un membre rédige une fiche (titre, contenu) avec un **niveau de
  diffusion** : publique, membres du réseau, structure, restreinte.
- **Qualification** : brouillon → en relecture → validée → archivée. La validation (ou la demande
  de modification) est faite par un coordinateur de la structure **autre que l'auteur**. Seul un
  brouillon se modifie.
- **Lecture** : un visiteur ne voit que les fiches publiques validées ; un membre voit en plus
  celles que son niveau de diffusion lui ouvre :
  - **membres du réseau** : toute personne ayant une **adhésion active** dans au moins une
    structure (LOT 01, étape 3). Un compte validé sans adhésion ne les lit pas, une habilitation
    seule ne suffit pas, et une adhésion suspendue ou terminée retire cet accès ;
  - **structure** : les membres de la structure de la fiche ;
  - **restreinte** : les coordinateurs et administrateurs de la structure, et l'auteur.
- **Droits de l'auteur** : l'auteur lit, modifie, classe et soumet sa fiche tant qu'il garde les
  droits de membre dans la structure de la fiche. Une adhésion suspendue ou terminée, ou un rôle
  retiré, lui enlève ces droits comme aux autres ; la fiche reste à la structure. Il ne la lit plus
  que si son niveau de diffusion l'ouvre à tous.
- **Qualification, validation, autorisation de diffusion, publication effective** sont distinctes.
  La validation porte sur le contenu ; elle **ne diffuse pas** la fiche hors de sa structure. Une
  fiche de niveau « membres du réseau » ou « public » n'est lue au-delà de sa structure qu'après
  une **autorisation de diffusion expresse** d'un **administrateur de la structure** (la même
  personne peut cumuler plusieurs responsabilités). Tant qu'elle n'est pas autorisée, sa
  **diffusion effective** reste la structure. L'autorisation peut être retirée ; elle tombe si le
  niveau de la fiche change. Chaque décision (autorisation, retrait, avec son périmètre, son
  auteur et sa date) est conservée et visible sur la fiche par ceux qui la gèrent
  (`POST /api/v1/knowledge-articles/{id}/use-decisions`, section « Diffusion et exploitation » de
  la page). Le choix de l'administrateur de structure comme personne habilitée est provisoire :
  les autorisations plus fines (diffusion internationale notamment) relèvent de l'étape 5.
- **Administration et confidentialité** : administrer la plateforme ne donne accès à **aucune**
  fiche non publique. Seule une habilitation dans la structure ouvre ses fiches. Il en va de même
  pour les études, projets, missions, exercices, contributions, attestations, publications en
  préparation, médias et demandes d'adhésion de chaque structure (voir [Identité](02-identite.md)).
- **Recherche** (`/fr/connaissances`) : recherche par mots et par thématique, en direct
  (Live Component), avec l'URL qui reflète la recherche.
- Les fiches naissent aussi d'un [RETEX](08-crise.md) ou d'une [étude](12-etudes.md).

## Veille des sources officielles

Chaque structure suit ses propres sources (`/fr/structures/{id}/veille`, LOT 04, § 3). **La
plateforme ne consulte aucun site** : une personne lit la source, puis consigne ce qu'elle a
constaté. La veille n'est donc ni automatique ni exhaustive.

- **Source** : un coordinateur la propose (organisme, adresse https, territoire, fréquence de
  contrôle) ; un **administrateur de la structure l'autorise**. Avant cela, elle n'est ni contrôlée
  ni utilisée. Une fois l'échéance atteinte, elle est signalée « À contrôler ».
- **Contrôle** : « sans changement » fixe la date du suivant. « Source inaccessible » est un
  **contrôle infructueux** : il ne dit rien du contenu, et la source reste à contrôler.
- **Évolution** : publication, proposition, modification, rectification ou abrogation, avec sa
  portée et ses limites. Les dates de publication, d'entrée en vigueur, d'application et de
  transposition sont **distinctes** ; une date inconnue s'affiche « Non renseigné », aucune n'est
  déduite.
- **Deux décisions humaines** avant tout usage : un coordinateur **autre que l'auteur** valide le
  contenu, puis un administrateur de la structure autorise son usage comme **référence active**,
  qui remplace la précédente. Une proposition, une abrogation ou un texte pas encore en vigueur ne
  peut pas devenir une référence.
- **Retrait**, avec son motif : une évolution remplacée, rejetée ou retirée **ne revient jamais**.
  Retirer la source retire aussi ses références. Une abrogation signalée ne retire rien d'elle-même :
  un administrateur retire la référence concernée.
- **Lecture** : un membre voit les sources autorisées et leur référence active. Les coordinateurs et
  administrateurs voient aussi les évolutions et l'historique, qui ne s'efface pas.
- Une référence active est une information validée. Elle **n'établit pas** qu'une obligation
  s'applique à une organisation.
