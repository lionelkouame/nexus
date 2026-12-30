# Sauvegardes, migrations et surveillance

> [!IMPORTANT]
>
> **Rien n'est encore en service.** Les scripts sont prêts et essayés hors production. Il reste à
> trancher les points ci-dessous (issue #175), puis à essayer une restauration sur le vrai serveur
> **avant** d'y mettre des données réelles.

## À décider

| Décision                | Proposition                                                                                      |
| ----------------------- | ------------------------------------------------------------------------------------------------ |
| Où vont les copies      | Un stockage objet chez un **autre hébergeur** que le serveur, dans l'Union européenne            |
| Qui garde la clé privée | Deux personnes de l'association, hors du serveur. **Sans elle, aucune sauvegarde n'est lisible** |
| Fréquence               | Chaque nuit : au pire, une journée de saisie est perdue                                          |
| Durée de conservation   | 7 jours sur le serveur, 30 jours sur le stockage (à accorder avec la politique de données)       |
| Qui reçoit les alertes  | Une adresse suivie par au moins deux personnes                                                   |

## Sauvegarder

`ops/backup.sh` copie la base et les images des médiathèques, chiffrées avec
[age](https://age-encryption.org). Le serveur n'a que la clé publique : il ne peut pas relire les
sauvegardes.

1. Sur un poste de l'association, **pas sur le serveur** : `age-keygen -o adess-sauvegardes.key`. La
   commande affiche la clé publique (`age1...`).
2. Sur le serveur : installer `age` et `rclone`, puis déclarer le stockage avec `rclone config`.
   Y régler la durée de conservation, et si possible interdire au serveur d'effacer les copies.
3. Lancer une fois à la main, depuis le dossier du projet :

   ```console
   BACKUP_RECIPIENT=age1... BACKUP_REMOTE=coffre:adess ops/backup.sh
   ```

4. Planifier chaque nuit avec cron ou un minuteur systemd. Le script sort en erreur dès qu'une étape
   échoue : brancher cette erreur sur l'alerte.

Le fichier `.env.prod.local` n'est **pas** sauvegardé : garder une copie de ses secrets dans le
gestionnaire de mots de passe de l'association.

## Restaurer

```console
ops/restore.sh /var/backups/adess/adess-20270101T020000Z adess-sauvegardes.key
```

Le script vérifie les fichiers et la clé, demande une confirmation, arrête l'application, puis remplace
la base et les images. **Tout ce qui a été saisi depuis la sauvegarde est perdu.** Effacer ensuite la
clé privée du serveur.

Essayer une restauration sur une machine à part au moins une fois par trimestre, et noter la date et
la durée.

## Mettre à jour l'application

Le conteneur `php` applique les migrations à son démarrage. Avant chaque déploiement :

1. noter la version en service (`git rev-parse HEAD`) ;
2. lancer `ops/backup.sh` et vérifier qu'il se termine sans erreur ;
3. construire et démarrer la nouvelle version ([mise en production](production.md)).

**Retour arrière.** Si la nouvelle version ne contient pas de migration, remettre l'ancienne version
suffit. Sinon, revenir à l'ancienne version **et** restaurer la sauvegarde de l'étape 2 : l'ancienne
version ne lit pas forcément une base déjà migrée.

## Surveiller

- `GET /api/v1/health` : 200 quand l'application et la base répondent, 503 quand la base ne répond
  pas. À interroger chaque minute **depuis l'extérieur** du serveur.
- L'échec de la sauvegarde de la nuit, et l'absence de nouvelle sauvegarde depuis plus de 26 heures.
- L'espace disque du serveur (alerte à 80 %).
