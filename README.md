# Portfolio de Kévin — Symfony Full Stack

Portfolio hybride : accueil, études de cas dynamiques et administration sécurisée. Symfony 8.1 / PHP 8.4+, Doctrine ORM 3, MySQL 8.4, Twig, Bootstrap 5.3, SCSS, Stimulus et Webpack Encore. Dépendances verrouillées dans `composer.lock` et `package-lock.json`.

## Démarrer

Prérequis : PHP 8.4 avec PDO MySQL/SQLite, intl, mbstring, XML et extensions vérifiées par `composer check-platform-reqs` ; Composer 2 ; Node 24 ; npm ; Docker Compose v2.

```bash
make install
make setup
make admin                    # facultatif : nouveau compte personnel
```

Ouvrir **http://portfolio.localhost** ; administration **http://portfolio.localhost/admin** ; boîte de test partagée **http://mailhog.localhost** (également http://127.0.0.1:8025). Traefik et le MailHog de Vite & Gourmand doivent être démarrés. Aucun domaine public ni service SMTP externe à configurer pour travailler en local.

`make setup` crée `.env.local` uniquement s’il n’existe pas, avec des secrets aléatoires. Un fichier existant est préservé : vérifier alors sa configuration. Le projet utilise une nouvelle base `portfolio`, un nouveau volume `kevin-portfolio_portfolio_mysql` et le port 3310 (MySQL). PHP 8.4-FPM est construit via `docker/php/Dockerfile` ; Nginx expose seulement `public/` grâce à `compose.traefik.yaml`. Le SMTP utilise le conteneur MailHog existant de Vite & Gourmand sur le réseau `vite-gourmand_backend`, sans modification de cet autre projet. Les anciens conteneurs et le volume `mariadb/` restent indépendants. Le compte de développement demandé a été créé dans la base locale, avec l’alias de connexion `admin` et un mot de passe haché. Cet alias est réservé à `dev` et ce compte est refusé en production ; les sessions sont séparées par environnement. Le mot de passe n’est pas versionné. Pour un autre compte, `make admin` demande l’e-mail et un mot de passe masqué d’au moins 14 caractères.

Seule la racine **public/** doit être exposée par le serveur web. Le serveur PHP intégré sert au développement. Ne plus lancer le serveur à la racine du dépôt : les cours, configurations et anciens CV doivent rester privés.

## Contenu

- `config/portfolio.yaml` : disponibilité, parcours, groupes de compétences, liens professionnels, photo et CV facultatifs. Publier uniquement des médias et coordonnées validés ; utiliser des chemins publics pour photo/CV.
- `/admin` : projets externes, technologies, catégories, images de galerie, ordre, publication et mise en avant. Renseigner **Lien externe du projet** : le titre et l’image de la carte ouvrent directement cette URL (HTTPS ou HTTP pour vos sites locaux). Une URL est nécessaire pour publier ; une fiche peut rester en brouillon sans URL. Les textes longs de l’étude de cas sont facultatifs. Les champs longs acceptent du texte simple et des sauts de ligne, échappés par Twig.
- Images administrées : JPEG, PNG ou WebP, 5 Mo maximum, dimensions limitées, noms UUID. Les images remplacées sont conservées ; sauvegarder `public/uploads/` et la base. Optimiser les médias avant publication.

Les anciens exemples sont désormais conservés dans **`.local/project-examples/20261013-161026/`**, dossier privé ignoré par Git. Il contient les 40 fichiers d’origine sous `files/`, leurs empreintes vérifiées, l’export des trois fiches de l’ancienne base SQLite (`projects.json`) et l’état des exemples MySQL au moment de l’archivage (`mysql-examples.json`, catalogue déjà vide). Le dossier `Cours/` reste en place. Aucun projet ou compte utilisateur de la base MySQL n’a été supprimé pendant l’archivage.

Pour récupérer les sources, copier les fichiers souhaités depuis `files/`. Pour restaurer les fiches comme **brouillons**, sans écraser un projet ou une image existants :

```bash
php bin/console app:restore-project-examples .local/project-examples/20261013-161026
```

La commande restaure les catégories, technologies et médias nécessaires. Les données originales (y compris les dates) restent intégralement dans l’export ; les brouillons importés ont de nouvelles dates de création. Aucun import d’exemples ne s’exécute au lancement, à l’installation ou dans la base applicative pendant les tests. Sauvegarder ce dossier séparément : Git ne le conservera pas dans les nouveaux commits, et un clone neuf ne le contient pas. Les anciens commits conservent aussi les versions précédentes des fichiers.

## Contact

Formulaire Symfony avec validation serveur, CSRF, consentement, champ antispam et limite de 3 soumissions par 15 minutes/IP. Succès seulement si Symfony Mailer a accepté l’envoi. Le nom, l’e-mail et le message ne sont pas stockés en base et ne sont pas journalisés par l’application. Les paramètres SMTP restent dans `.env.local` ou l’environnement.

En développement, les adresses `example.test` arrivent uniquement dans le MailHog local partagé avec Vite & Gourmand. Le SMTP correspond au serveur qui reçoit les e-mails envoyés par le formulaire. Ici, il capture les messages de test pour les afficher dans la boîte locale ; rien ne part vers une personne. Depuis PHP natif : `MAILER_DSN=smtp://127.0.0.1:1025` ; depuis Docker : `smtp://mailhog:1025`. Le réseau MailHog est externe au portfolio : `make portfolio-stop` ne l’arrête pas. L’ancien service Mailpit reste facultatif sous le profil Docker `mailpit`, sans servir au contact courant. Avant mise en ligne, définir `MAILER_DSN`, `CONTACT_FROM` et `CONTACT_TO` avec les paramètres réels. Si l’envoi est non configuré ou échoue, le site affiche un échec explicite. L’acceptation SMTP ne garantit pas la remise finale en boîte de réception.

## Vérifier

```bash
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

Le test SMTP est ignoré quand `PORTFOLIO_MAILHOG_URL` n’est pas fourni. Le contrôle de la connexion avec l’alias local est activé en fournissant explicitement `PORTFOLIO_TEST_LOCAL_ADMIN_PASSWORD` dans votre environnement. `PORTFOLIO_BASE_URL` sélectionne l’adresse du site pour les tests (par défaut http://127.0.0.1:8000, disponible via `make serve`). Les tests PHPUnit utilisent une base SQLite dédiée `var/external-project-tests.db` et des transactions avec des données synthétiques ; ils ne dépendent plus des exemples archivés et ne modifient pas la base MySQL. Le schéma a également été migré et validé sur MySQL 8.4. Les tests navigateur vérifient la création de cartes externes depuis le panneau, la destination des liens, les filtres au clavier, le mobile, Échap, l’absence d’erreurs JavaScript, le fonctionnement sans JavaScript, la réduction des animations et Axe sur les pages principales. Ils ne remplacent pas un audit RGAA ni des essais manuels avec lecteurs d’écran.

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

Branche : `feature/portfolio-redesign`. Aucun merge ou push automatique. Le bilan initial est dans `docs/AUDIT.md`, la validation dans `docs/VALIDATION.md`. Les ajouts Docker PostgreSQL des recettes Flex ont été sauvegardés localement sous `docs/generated-recipes/` avant restauration du Docker historique ; ils ne sont pas utilisés par le portfolio.
