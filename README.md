# Portfolio de Kévin — Symfony Full Stack

Portfolio hybride : accueil, études de cas dynamiques et administration sécurisée. Symfony 8.1 / PHP 8.4+, Doctrine ORM 3, MySQL 8.4, Twig, Bootstrap 5.3, SCSS, Stimulus et Webpack Encore. Dépendances verrouillées dans `composer.lock` et `package-lock.json`.

## Démarrer

Prérequis : PHP 8.4 avec PDO MySQL/SQLite, intl, mbstring, XML et extensions vérifiées par `composer check-platform-reqs` ; Composer 2 ; Node 24 ; npm ; Docker Compose v2.

```bash
make install
make setup
make admin
make serve
```

Ouvrir http://127.0.0.1:8000 ; administration `/admin` ; boîte de développement Mailpit http://127.0.0.1:8026.

`make setup` crée `.env.local` uniquement s’il n’existe pas, avec des secrets aléatoires. Un fichier existant est préservé : vérifier alors sa configuration. Le projet utilise une nouvelle base `portfolio`, un nouveau volume `kevin-portfolio_portfolio_mysql` et les ports 3310 (MySQL), 1026 (SMTP), 8026 (Mailpit). Les anciens conteneurs et le volume `mariadb/` restent indépendants. Aucun compte administrateur par défaut : `make admin` demande l’e-mail et un mot de passe masqué d’au moins 14 caractères.

Seule la racine **public/** doit être exposée par le serveur web. Le serveur PHP intégré sert au développement. Ne plus lancer le serveur à la racine du dépôt : les cours, configurations et anciens CV doivent rester privés.

## Contenu

- `config/portfolio.yaml` : disponibilité, parcours, groupes de compétences, liens professionnels, photo et CV facultatifs. Publier uniquement des médias et coordonnées validés ; utiliser des chemins publics pour photo/CV.
- `/admin` : projets, technologies, catégories, images de galerie, ordre, publication et mise en avant. Les champs longs acceptent du texte simple et des sauts de ligne, échappés par Twig.
- Images administrées : JPEG, PNG ou WebP, 5 Mo maximum, dimensions limitées, noms UUID. Les images remplacées sont conservées ; sauvegarder `public/uploads/` et la base. Optimiser les médias avant publication.
- `make import` : import idempotent des trois réalisations documentées (Todo list, musée virtuel, CV HTML/CSS), sans écraser les enregistrements existants. Les autres projets cités ne sont pas inventés. Aucun dépôt ou démonstration externe n’est renseigné sans preuve.
- `scripts/optimize-images.mjs` : génère les WebP des médias historiques sans modifier les originaux ; `npm run images`.

`Cours/`, `src/pages/`, `src/asset/`, `src/components/` et `index.html` sont préservés hors de la racine publique. Le CV original et sa capture ne sont pas publiés : ils peuvent contenir des coordonnées personnelles. L’ancien formulaire simulé n’est plus utilisé. Les démonstrations historiques restent disponibles dans les sources et nécessitent une revue avant publication. Le panorama du musée est un média du prototype, pas une capture d’une nouvelle application.

## Contact

Formulaire Symfony avec validation serveur, CSRF, consentement, champ antispam et limite de 3 soumissions par 15 minutes/IP. Succès seulement si Symfony Mailer a accepté l’envoi. Le nom, l’e-mail et le message ne sont pas stockés en base et ne sont pas journalisés par l’application. Les paramètres SMTP restent dans `.env.local` ou l’environnement.

En développement, les adresses `example.test` arrivent uniquement dans Mailpit. Avant mise en ligne, définir `MAILER_DSN`, `CONTACT_FROM` et `CONTACT_TO` avec les paramètres réels. Si l’envoi est non configuré ou échoue, le site affiche un échec explicite. L’acceptation SMTP ne garantit pas la remise finale en boîte de réception.

## Vérifier

```bash
make check
make assets
make test
npx playwright install chromium
make serve                    # autre terminal
make test-browser
```

Pour inclure le test de réception SMTP locale :

```bash
PORTFOLIO_MAILPIT_URL=http://127.0.0.1:8026 make test-browser
```

Le test SMTP est ignoré quand cette variable n’est pas fournie. Les tests PHPUnit utilisent une base SQLite dédiée `var/test.db` et des transactions ; ils ne modifient pas la base MySQL. Le schéma a également été migré et validé sur MySQL 8.4. Les tests navigateur vérifient les filtres au clavier, les pages détaillées, le mobile, Échap, l’absence d’erreurs JavaScript, le fonctionnement sans JavaScript, la réduction des animations et Axe sur les pages principales. Ils ne remplacent pas un audit RGAA ni des essais manuels avec lecteurs d’écran.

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

Configurer HTTPS, la racine `public/`, les permissions de `var/` et `public/uploads/`, les variables de production et `DEFAULT_URI` avec le domaine réel. Les URL canoniques et le sitemap suivent l’hôte des requêtes ; configurer les hôtes/proxies de confiance pour l’infrastructure choisie. Ne jamais utiliser Mailpit ou le mot de passe `dev` de l’ancien Docker en production. Les assets compilés ne sont pas versionnés : les reconstruire au déploiement.

Avant publication : compléter les mentions légales (identité légale, hébergeur, conservation des e-mails), valider les droits sur les médias, renseigner les liens professionnels et contenus personnels manquants, éventuellement ajouter le CV expurgé et la photo. Aucune conformité RGAA n’est revendiquée.

## Git et audit

Branche : `feature/portfolio-redesign`. Aucun merge ou push automatique. Le bilan initial est dans `docs/AUDIT.md`, la validation dans `docs/VALIDATION.md`. Les ajouts Docker PostgreSQL des recettes Flex ont été sauvegardés localement sous `docs/generated-recipes/` avant restauration du Docker historique ; ils ne sont pas utilisés par le portfolio.
