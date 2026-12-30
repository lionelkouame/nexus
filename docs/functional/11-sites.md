# 11. Sites institutionnels

- Chaque structure a un **site public par langue** : `/fr/site/{code}/{langue}` (par exemple
  `/fr/site/ADESS-BE/nl`), aussi exposé en JSON (`GET /api/v1/sites/{code}/{langue}`).
- Une langue que la structure ne propose pas renvoie **404**.
- **Publications** (`/fr/structures/{id}/publications`) : un coordinateur rédige une actualité dans
  une des langues de la structure (brouillon) ; un administrateur de la structure la **publie**.
  Seules les actualités publiées apparaissent sur le site, dans leur langue.

## Blog de sensibilisation

- **Adresse (slug) et SEO** : chaque article a une adresse unique sur son site (structure + langue),
  déduite du titre si elle n'est pas donnée (`collecte-d-hiver`, puis `collecte-d-hiver-2`...) ; une
  adresse déjà prise renvoie **409**. L'article publié se lit à
  `/fr/site/{code}/{langue}/articles/{slug}` (JSON : `GET /api/v1/sites/{code}/{langue}/articles/{slug}`),
  avec un titre et une description pour les moteurs de recherche (balises meta et Open Graph, URL
  canonique). Le plan du site, toutes langues confondues, est à `/site/{code}/sitemap.xml`.
- **Catégories, tags et auteurs** : un administrateur de la structure crée les catégories du blog,
  nommées dans les langues de la structure (`POST /api/v1/structures/{id}/blog-categories`, 409 si
  l'adresse existe, 422 pour une langue non proposée). Chaque article a au plus une catégorie de sa
  structure et jusqu'à 10 tags. Le site se filtre par catégorie (`/fr/site/{code}/{langue}/categories/{slug}`),
  par tag (`.../tags/{tag}`) ou par auteur (`.../auteurs/{id}`) ; en JSON :
  `?category=`, `?tag=`, `?author=`. Une page d'article propose jusqu'à 3 **articles liés** (même
  catégorie ou tag commun).
- **Workflow éditorial** (workflow `publication`) : brouillon → en relecture (`submit`, par un
  coordinateur) → publié (`publish`) ou programmé (`schedule` avec `publishAt`, une date future) ;
  un administrateur peut aussi renvoyer en brouillon (`request_changes`), annuler la programmation
  (`unschedule`) ou dépublier (`unpublish`) puis republier (la date de première publication est
  conservée). API : `POST /api/v1/publications/{id}/transitions`. Un article programmé est visible
  dès sa date ; la tâche `app:publications:publish-due` (toutes les 15 min) le passe à « publié ».
- **Historique des versions** : chaque rédaction, modification (`PUT /api/v1/publications/{id}`,
  page `/fr/structures/{id}/publications/{publication}`) ou restauration
  (`POST .../revisions/{n}/restore`) crée une version numérotée ; l'adresse ne change que si on en
  donne une nouvelle.
- **Contenu en blocs** : un article est une suite de blocs — paragraphe, intertitre (niveau 2 ou
  3), image de la médiathèque avec légende, citation avec auteur, vidéo YouTube ou Vimeo (intégrée
  sans cookie de suivi). À la création, le texte saisi devient des paragraphes (séparés par une
  ligne vide) ; la page de modification permet d'ajouter, supprimer et réordonner les blocs. API :
  champ `blocks` de `POST /api/v1/structures/{id}/publications` et `PUT /api/v1/publications/{id}`
  (le champ `body` des réponses reste le texte brut). Chaque version conserve tous les blocs.
- **Chapô et image à la une** : `excerpt` (300 caractères, à défaut le début du texte) et `coverId`
  sont affichés dans les listes ; l'image à la une alimente aussi `og:image`.
- **Médiathèque** (`/fr/structures/{id}/media`, `POST`/`GET /api/v1/structures/{id}/media`, image en
  base64) : images JPEG, PNG, WebP ou GIF de 5 Mo au plus (le type est vérifié sur le contenu, le
  SVG est refusé), avec un texte alternatif obligatoire. Une structure n'utilise que ses propres
  images (404 sinon). Les fichiers sont rangés **hors du répertoire public**, dans `MEDIA_DIRECTORY`
  (`var/media` par défaut ; en production, le volume `media_data` les garde d'un déploiement à
  l'autre), derrière le port
  `MediaStorageInterface`, remplaçable par un stockage objet.
  À l'envoi, l'image est débarrassée de ce que son fichier dit de la personne qui l'a prise : lieu,
  date, appareil, auteur, commentaires, aperçus. L'image elle-même ne change pas, et l'orientation
  des photos JPEG et PNG est gardée. Un fichier abîmé ou incomplet est refusé (422).
- **Diffusion des images** (`/media/{année}/{mois}/{fichier}`) : l'application sert chaque fichier
  après contrôle. Une image montrée par un article **en ligne** de sa structure (image à la une ou
  bloc) est publique ; toute autre image n'est visible que des **coordinateurs de sa structure**.
  Pour tous les autres, y compris un administrateur de la plateforme sans habilitation, elle
  n'existe pas (404).
- **Anciennes adresses** (`/uploads/media/...`) : elles ne servent plus aucun fichier (404,
  bloqué par le serveur web). Dans un environnement existant, `bin/console app:media:move-legacy`
  déplace une fois pour toutes les fichiers restés dans `public/uploads/media` vers
  `MEDIA_DIRECTORY` (mêmes clés, sans effet si on la relance).
- **Traductions liées** : depuis la page d'un article, « Commencer la traduction » crée un brouillon
  dans une autre langue de la structure, relié à l'article et repartant de son contenu, de sa
  catégorie, de ses tags, de son chapô et de son image (`POST /api/v1/publications/{id}/translations`,
  409 si la langue est déjà traduite, 422 pour la même langue ou une langue non proposée). Une fois
  en ligne, chaque version propose « Lire en : … » et déclare ses traductions aux moteurs de
  recherche (`hreflang`, `og:locale:alternate`) ; l'API publique les liste dans `translations`.
- **Blog du réseau** (`/fr/blog`, `GET /api/v1/blog`) : les articles en ligne de toutes les
  structures, du plus récent au plus ancien, filtrables par pays (`?country=BE`) et par langue
  (`?language=nl`) ; chaque article indique la structure et le pays qui le publient.
- **Recherche et pagination** : le site public propose « Rechercher un article » (`?q=`, 1 à 8 mots
  d'au moins 2 lettres, accents et majuscules ignorés, chaque mot devant figurer dans le titre, le
  chapô ou le contenu) et affiche 10 articles par page (`?page=2`), filtres de catégorie, tag ou
  auteur conservés. L'API publique renvoie `query`, `page`, `pages` et `total` ; une recherche ou
  une page invalide donne 422. Les pages de recherche et suivantes ne sont pas indexées (`noindex`).
- **Flux RSS** : `/site/{code}/{langue}/rss.xml` (RSS 2.0) publie les 20 derniers articles d'un site
  dans une langue, avec auteur, catégorie, tags, chapô et image à la une ; chaque page du site le
  signale (`<link rel="alternate">`) et propose « S'abonner (RSS) ».
- **Démo** : les articles du blog français sont illustrés (images générées aux couleurs de leur
  catégorie, en attendant les visuels des maquettes) et « Massage cardiaque : le guide pas à pas »
  montre les intertitres, une image et une citation. ADESS Belgique publie « Vague de froid : les
  bons réflexes » en français et sa traduction néerlandaise.
