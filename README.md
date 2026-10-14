# Portfolio de Kévin — Symfony Full Stack

Portfolio hybride : accueil, études de cas dynamiques et administration sécurisée. Symfony 8.1 / PHP 8.4+, Doctrine ORM 3, MariaDB 11.4, Twig, Bootstrap 5.3, SCSS, Stimulus et Webpack Encore. Dépendances verrouillées dans `composer.lock` et `package-lock.json`.

## Démarrer

Prérequis : PHP 8.4 avec PDO MySQL/SQLite, intl, mbstring, XML et extensions vérifiées par `composer check-platform-reqs` ; Composer 2 ; Node 24 ; npm ; Docker Compose v2.

```bash
make install
make setup
make admin                    # facultatif : nouveau compte personnel
```

Ouvrir **http://portfolio.localhost** ; administration **http://portfolio.localhost/admin** ; boîte de test partagée **http://mailhog.localhost** (également http://127.0.0.1:8025). Traefik et le MailHog de Vite & Gourmand doivent être démarrés. Aucun domaine public ni service SMTP externe à configurer pour travailler en local.

`make setup` crée `.env.local` uniquement s’il n’existe pas, avec des secrets aléatoires. Un fichier existant est préservé : vérifier alors sa configuration. Le projet utilise la base `portfolio`, le volume `portefollioetcours_portfolio_mariadb` et MariaDB 11.4 sur `127.0.0.1:3307`, avec les identifiants locaux **root / root**. PHP 8.4-FPM est construit via `docker/php/Dockerfile` ; Nginx expose seulement `public/` grâce à `compose.traefik.yaml`. Le SMTP utilise le conteneur MailHog existant de Vite & Gourmand sur le réseau `vite-gourmand_backend`, sans modification de cet autre projet. Les anciens conteneurs et le volume `mariadb/` restent indépendants. Le compte de développement demandé a été créé dans la base locale, avec l’alias de connexion `admin` et un mot de passe haché. Cet alias est réservé à `dev` et ce compte est refusé en production ; les sessions sont séparées par environnement. Le mot de passe n’est pas versionné. Pour un autre compte, `make admin` demande l’e-mail et un mot de passe masqué d’au moins 14 caractères.

La stack Docker unique s’appelle **`portefollioetcours`** et contient Nginx (conteneur **`portefollioetcours`**), PHP et MariaDB. `make boot`, `make upgrade` et `make stop` ciblent cette stack. La stack `kevin-portfolio` a été retirée après transfert des quatre projets et du compte utilisateur. Le dump MySQL original et sa copie compatible MariaDB sont conservés dans `.local/container-backups/20261013-mariadb/` ; l’ancien volume MySQL reste disponible pour récupération. Les configurations historiques sous le profil `legacy` ne sont pas utilisées.

Connexion native : `mysql://root:root@127.0.0.1:3307/portfolio?serverVersion=11.4.0-MariaDB&charset=utf8mb4`. Depuis PHP Docker, l’hôte est `portfolio_database:3306`. Ces identifiants sont réservés au développement local.

Seule la racine **public/** doit être exposée par le serveur web. Le serveur PHP intégré sert au développement. Ne plus lancer le serveur à la racine du dépôt : les cours, configurations et anciens CV doivent rester privés.

## Contenu

- `templates/portfolio/index.html.twig` : assemblage de l’accueil. Chaque section a son fichier sous `templates/portfolio/sections/` : `_hero`, `_about`, `_skills`, `_projects`, `_journey` et `_contact`. Les inclusions reçoivent leurs données explicitement avec `with … only`. L’éditeur animé est isolé dans `templates/components/editor_window.html.twig` ; les cartes de projet et les icônes restent des composants partagés.
- `config/portfolio.yaml` : disponibilité, parcours, groupes de compétences, liens professionnels, photo et CV facultatifs. Publier uniquement des médias et coordonnées validés ; utiliser des chemins publics pour photo/CV.
- `/admin` : accueil avec compteurs, aperçus des couvertures et accès rapide à l’ajout de projet, dans un thème sombre/violet. La **Galerie d’images** présente les couvertures existantes (modifiables dans les fiches projets) et les images supplémentaires (administrées dans la galerie). Les couvertures apparaissent aussi dans la liste des projets.
- `/admin` : projets externes, technologies, catégories, images de galerie, ordre, publication et mise en avant. Renseigner **Lien externe du projet** : le titre et l’image de la carte ouvrent directement cette URL ; le petit bouton **+**, au-dessus de la flèche sur l’image, ouvre la fiche détaillée interne du projet (HTTPS ou HTTP pour vos sites locaux). Une URL est nécessaire pour publier ; une fiche peut rester en brouillon sans URL. Les textes longs de l’étude de cas sont facultatifs. Les champs longs acceptent du texte simple et des sauts de ligne, échappés par Twig.
- Images administrées : JPEG, PNG ou WebP, 5 Mo maximum, dimensions limitées, noms UUID. Les images remplacées sont conservées ; sauvegarder `public/uploads/` et la base. Optimiser les médias avant publication.

Les anciens exemples sont désormais conservés dans **`.local/project-examples/20261013-161026/`**, dossier privé ignoré par Git. Il contient les 40 fichiers d’origine sous `files/`, leurs empreintes vérifiées, l’export des trois fiches de l’ancienne base SQLite (`projects.json`) et l’état des exemples MySQL au moment de l’archivage (`mysql-examples.json`, catalogue déjà vide). Le dossier `Cours/` reste en place. Aucun projet ou compte utilisateur de la base applicative n’a été supprimé pendant l’archivage.

Pour récupérer les sources, copier les fichiers souhaités depuis `files/`. Pour restaurer les fiches comme **brouillons**, sans écraser un projet ou une image existants :

```bash
php bin/console app:restore-project-examples .local/project-examples/20261013-161026
```

La commande restaure les catégories, technologies et médias nécessaires. Les données originales (y compris les dates) restent intégralement dans l’export ; les brouillons importés ont de nouvelles dates de création. Aucun import d’exemples ne s’exécute au lancement, à l’installation ou dans la base applicative pendant les tests. Sauvegarder ce dossier séparément : Git ne le conservera pas dans les nouveaux commits, et un clone neuf ne le contient pas. Les anciens commits conservent aussi les versions précédentes des fichiers.

## Les projets actuels

| Projet | Lien local | Sources consultées |
|---|---|---|
| Vite & Gourmand | http://localhost/ | `/home/caim/Projets/studi/ECF/vite-gourmand` |
| Mémo Game | http://memory-game.localhost/ | `/home/caim/Projets/memory_game` |
| CV perso | http://cv.localhost/ | `/home/caim/Projets/cv-php` |
| Diablo Frame Lab | http://diablof.localhost/ | `/home/caim/Projets/diablo-frame-lab` |

Ces quatre projets ont été ajoutés à partir des applications réellement ouvertes et de leurs sources locales. `config/project-catalog.yaml` contient le catalogue initial vérifié ; **l’administration reste l’endroit où modifier les fiches**. `make catalog-import` ajoute uniquement les fiches absentes et préserve les modifications existantes. Il ne s’exécute pas automatiquement et ne restaure pas les anciens exemples. Les chemins d’images importés sont normalisés sans slash initial : EasyAdmin refuse les chemins absolus, qui provoquaient la disparition des anciennes couvertures lors de la sauvegarde d’une fiche.

Les quatre couvertures actives sont des médias administrés dans `public/uploads/`, avec noms UUID et chemins relatifs enregistrés en base, comme les ajouts depuis EasyAdmin. Les captures source restent dans `public/images/`, avec provenance dans `docs/PROJECT-SCREENSHOTS.json`. Une sauvegarde des quatre JPEG, du manifeste d’association et de la base est disponible dans `.local/cover-backups/20261013-172106/`. Sauvegarder ensemble la base et `public/uploads/` : ce dossier reste ignoré par Git. Une reconstruction des assets ne supprime pas ces médias. Pour les reprendre quand les applications tournent :

```bash
npm run screenshots
```

Le script utilise Chromium et `PLAYWRIGHT_CHROMIUM_EXECUTABLE` si nécessaire. La barre Symfony de développement est masquée uniquement pendant la capture. Le jeu est photographié après une paire réellement retrouvée ; une police Noto Color Emoji est chargée temporairement, depuis le dépôt Google Fonts, si le navigateur Linux n’a pas de glyphes emoji. Le téléchargement est conservé dans `.local/capture-fonts/`, hors Git et hors du site public. Aucune source des quatre applications n’est modifiée.

Le CV capturé montre son état actuel, avec portrait de test et plusieurs rubriques vides. Aucune donnée de parcours, coordonnées ou fonctionnalité absente n’a été ajoutée à l’application externe pour produire la capture.

## Design et icônes

Les projets s’affichent sur quatre colonnes à partir de 992 px, deux entre 768 et 991 px et une sur mobile. Les quatre boîtes à outils affichent un outil à la fois dans un carrousel automatique (intervalle de quatre secondes), avec une hauteur identique. Elles sont alignées sur une même ligne dès 992 px, deux colonnes sur tablette et une sur petit mobile : **Back-end**, **Front-end**, **Bases de données**, **Outils de développement**. Doctrine ORM figure dans le back-end ; la boîte BDD contient MariaDB, PostgreSQL, SQLite et MongoDB (ces deux dernières entrées ajoutées à la demande de l’éditeur). Twig, Bootstrap, SCSS, les contrôleurs Stimulus et Webpack Encore figurent dans le front-end. Les outils de développement regroupent Git et Docker ; Composer est retiré des boîtes à outils. Les anciennes catégories Qualité, Sécurité et Données & persistance sont supprimées. Deux chevrons discrets, placés de part et d’autre de l’outil, permettent la navigation manuelle. Le compteur et le bouton pause/lecture sont retirés. La transition automatique fait glisser l’outil courant vers la gauche pendant que le suivant entre par la droite (650 ms, accélération et décélération progressives). Le défilement se suspend au survol, au focus clavier, hors écran et quand l’onglet est masqué. La réduction des animations désactive le défilement automatique ; sans JavaScript, tous les outils restent visibles sous forme de liste. Le bouton **Connexion** dans la navigation ouvre `/connexion`. Les compétences affichées s’appuient sur les sources locales (CV PHP, Mémo Game, Diablo Frame Lab, Genesis Reborn et Vite & Gourmand), avec une distinction entre technologies serveur, présentation, moteurs de bases de données et outils de développement. L’entrée JavaScript reste retirée des boîtes à outils selon la refonte demandée.

L’illustration `editor-window` écrit progressivement le code PHP avec coloration et curseur, une fois à l’arrivée sur la page. La hauteur reste stable ; le texte est complet sans JavaScript et si la réduction des animations est activée.

Les fiches projets présentent un aperçu encadré comme une fenêtre de navigateur, les technologies, un sommaire, des sections numérotées, une liste de fonctionnalités et la galerie. Leur mise en page s’adapte au mobile.

Les titres alternent gauche/droite sur ordinateur ; ils restent alignés à gauche sur mobile et leur ordre HTML demeure logique. Les quatre boîtes à outils utilisent des pictogrammes SVG au trait dans des cadres violets : serveur, navigateur, base de données et outils. Les logos des technologies sont placés sous leurs noms, servis localement et décoratifs pour les lecteurs d’écran. Les illustrations génériques couvrent les notions sans logo de marque (SQL, API, qualité, responsive, accessibilité).

Les chemins des icônes sont configurés dans `config/portfolio.yaml`. `npm run icons` exporte la sélection depuis Simple Icons, installé seulement comme outil de développement. Aucun paquet d’icônes entier n’est chargé dans le navigateur. Provenance et licences : `public/icons/brands/ATTRIBUTION.json` et `docs/ASSETS.md`.

## Contact

Formulaire Symfony avec validation serveur, CSRF, consentement, champ antispam et limite de 3 soumissions par 15 minutes/IP. Succès seulement si Symfony Mailer a accepté l’envoi. Le nom, l’e-mail et le message ne sont pas stockés en base et ne sont pas journalisés par l’application. Les paramètres SMTP restent dans `.env.local` ou l’environnement.

En développement, les adresses `example.test` arrivent uniquement dans le MailHog local partagé avec Vite & Gourmand. Le SMTP correspond au serveur qui reçoit les e-mails envoyés par le formulaire. Ici, il capture les messages de test pour les afficher dans la boîte locale ; rien ne part vers une personne. Depuis PHP natif : `MAILER_DSN=smtp://127.0.0.1:1025` ; depuis Docker : `smtp://mailhog:1025`. L’adresse `http://mailhog.localhost` est servie par un relais Nginx `mailhog_web` dans la stack portfolio, connecté à Traefik et au MailHog existant sur `vite-gourmand_backend`. Le relais ne crée pas de boîte mail supplémentaire ; `http://127.0.0.1:8025` reste accessible directement. Le réseau MailHog est externe au portfolio : `make portfolio-stop` ne l’arrête pas. L’ancien service Mailpit reste facultatif sous le profil Docker `mailpit`, sans servir au contact courant. Avant mise en ligne, définir `MAILER_DSN`, `CONTACT_FROM` et `CONTACT_TO` avec les paramètres réels. Si l’envoi est non configuré ou échoue, le site affiche un échec explicite. L’acceptation SMTP ne garantit pas la remise finale en boîte de réception.

## Vérifier

```bash
make lint-front               # Prettier, ESLint, Stylelint et syntaxe Twig
make format-front             # appliquer le formatage
make check
make assets
make test
npx playwright install chromium
make portfolio-up             # Docker + Traefik
make test-browser
```

Pour inclure le test de réception SMTP locale :

```bash
PORTFOLIO_BASE_URL=http://portfolio.localhost PORTFOLIO_MAILHOG_URL=http://127.0.0.1:8025 make test-browser
```

Le test SMTP est ignoré quand `PORTFOLIO_MAILHOG_URL` n’est pas fourni. Le contrôle de la connexion avec l’alias local est activé en fournissant explicitement `PORTFOLIO_TEST_LOCAL_ADMIN_PASSWORD` dans votre environnement. `PORTFOLIO_BASE_URL` sélectionne l’adresse du site pour les tests (par défaut http://127.0.0.1:8000, disponible via `make serve`). Les tests PHPUnit utilisent une base SQLite dédiée `var/external-project-tests.db` et des transactions avec des données synthétiques ; ils ne dépendent plus des exemples archivés et ne modifient pas la base MariaDB. Le schéma et les migrations ont été validés sur MariaDB 11.4. Les tests navigateur vérifient la création de cartes externes depuis le panneau, la destination des liens, les filtres au clavier, le mobile, Échap, l’absence d’erreurs JavaScript, le fonctionnement sans JavaScript, la réduction des animations et Axe sur les pages principales. Ils ne remplacent pas un audit RGAA ni des essais manuels avec lecteurs d’écran.

Le formatage est configuré dans `.prettierrc.json` (Twig, SCSS, JavaScript, indentation de quatre espaces). ESLint contrôle les sources sous `assets/`, Stylelint les SCSS avec détection des sélecteurs dupliqués. Les contenus préformatés de l’éditeur sont conservés tels quels. Le contrôle HTML5 des pages publiques est inclus dans les tests navigateur ; les règles stylistiques du HTML généré par Symfony (attributs booléens, balises vides, espaces) sont distinguées de la validité de la structure. Les templates admin sont également formatés, validés par Twig et exercés par les tests PHP.

Contrôle de sécurité du 13 octobre 2026 : aucune alerte Composer ni npm pour les dépendances de production. L’audit complet npm signale dix dépendances de développement affectées par une faille de déni de service dans `braces` (motifs profondément imbriqués, aucun correctif disponible). Ces outils s’exécutent localement sur les sources du dépôt et ne sont pas inclus dans le bundle de production. Détails et limites dans `docs/FRONTEND-REVIEW.md`.

En cas de navigateur déjà installé, utiliser `PLAYWRIGHT_CHROMIUM_EXECUTABLE=/chemin/vers/chromium`. Le serveur doit déjà tourner pour les tests navigateur. Les captures sont écrites dans `/tmp/portfolio-desktop.png` et `/tmp/portfolio-mobile.png` ; les résultats d’échec sont ignorés par Git.

## Migrations et déploiement

Migration initiale : `migrations/Version20261013151823.php`, prise en charge de MySQL et SQLite. Elle crée uniquement le modèle du nouveau portfolio. Utiliser une base dédiée, sauvegarder avant toute migration future, ne jamais pointer les commandes sur une base métier existante.

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
APP_ENV=prod APP_DEBUG=0 php bin/console doctrine:migrations:migrate --no-interaction
APP_ENV=prod APP_DEBUG=0 php bin/console cache:clear
```

Configurer HTTPS, la racine `public/`, les permissions de `var/` et `public/uploads/`, les variables de production et `DEFAULT_URI` avec le domaine réel. Les URL canoniques et le sitemap suivent l’hôte des requêtes ; configurer les hôtes/proxies de confiance pour l’infrastructure choisie. Ne jamais utiliser MailHog/Mailpit ni le compte de développement ou le mot de passe `dev` de l’ancien Docker en production. Les assets compilés ne sont pas versionnés : les reconstruire au déploiement.

Les mentions légales locales sont renseignées : éditeur Kévin Le Stang, hébergement sur l’ordinateur de développement et messages conservés en mémoire dans MailHog. Le CV, la photo de test et les coordonnées privées sont archivés hors du site public ; les anciens liens génériques ne sont pas présentés comme des profils personnels. Avant une publication publique : renseigner l’hébergeur effectivement choisi et les modalités de la messagerie de production, valider les droits sur les médias, renseigner les liens professionnels et contenus personnels manquants, éventuellement ajouter le CV expurgé et la photo. Aucune conformité RGAA n’est revendiquée.

## Git et audit

Branche historique de la refonte : `feature/portfolio-redesign`. Aucun merge ou push automatique. Le bilan initial est dans `docs/AUDIT.md`, la validation dans `docs/VALIDATION.md`. Les ajouts Docker PostgreSQL des recettes Flex ont été sauvegardés localement sous `docs/generated-recipes/` avant restauration du Docker historique ; ils ne sont pas utilisés par le portfolio.

## Workflow de développement commun

Les commandes se lancent depuis la racine du projet dans Debian WSL. `make help` (ou `make` sans argument) affiche les commandes et leurs effets. `make check` ne corrige pas les sources. Les opérations de préparation, migrations, imports ou installation restent explicites et propres au projet.

[Guide des commandes, différences conservées, formatage et conventions Git](docs/DEV-WORKFLOW.md).

Les fins de ligne LF des fichiers de workflow sont stabilisées par `.gitattributes`, sans reformater les sources ni changer la configuration Git globale.
