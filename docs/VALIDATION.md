# Validation de la refonte — 13 octobre 2026

## Réalisé

Application migrée du portfolio statique à Symfony 8.1, Doctrine et MySQL 8.4. Accueil responsive bleu nuit/violet, sections profil/compétences/projets/parcours/contact, études de cas dynamiques et navigation entre projets. Administration EasyAdmin 5.6 avec authentification, CSRF, limitation des connexions, gestion éditoriale et images validées. Contrôleurs Stimulus autonomes, focus visible, menu mobile, filtre au clavier, réduction des animations et contenu lisible sans JavaScript. SEO : métadonnées, canonical, Open Graph PNG, données structurées véridiques, sitemap et robots.

Les sources, cours, médias et volumes historiques sont conservés. Trois projets documentés importés ; pas de création fictive pour Vite & Gourmand, Orvion ou Diablo IV Calculator. Le CV historique n’est pas publié.

## Contrôles exécutés

- `make check` : Composer strict, exigences PHP, 21 fichiers YAML, 12 templates Twig, conteneur de services, mapping et schéma Doctrine MySQL, statut de migration et PHP CS Fixer : succès.
- `make assets` : compilation Encore production JavaScript/SCSS : succès.
- `make test` : **11 tests PHPUnit, 59 assertions**, succès. Pages publiques, dépublication, sitemap, accès administrateur, création/publication, import d’image et galerie, connexion/déconnexion CSRF, erreurs de contact, antispam et limitation, succès du contact avec événements Mailer dans un transport de test.
- `PORTFOLIO_MAILPIT_URL=http://127.0.0.1:8026 npm run test:e2e` avec Chromium local : **6 tests, succès**. Navigation des projets, filtres au clavier, mobile 390 px, Échap et focus, absence d’erreurs JavaScript sur le parcours vérifié, réduction des animations, utilisation sans JavaScript, administration protégée et réception réelle du message SMTP dans Mailpit.
- Axe : aucun échec sur les règles WCAG A/AA exécutées pour accueil, étude Todo list et connexion. Ne constitue pas un audit RGAA complet.
- Migration initiale appliquée sur SQLite puis **MySQL 8.4** dédié ; schémas synchronisés. Réimport exécuté sans doublons ni écrasement.
- Mode production local : compilation du cache ; contrôles HTTP avec contexte production explicite, accueil et projet 200, administration anonyme 302, route inconnue 404 avec page personnalisée.
- Captures desktop 1440 px et mobile 390 px générées ; interface desktop inspectée visuellement.
- `git diff --check` : succès après normalisation des fins de ligne du Makefile, dont les cibles historiques sont préservées.

## Difficultés résolues

Téléchargements initialement bloqués par DNS du sandbox : installation autorisée dans le contexte avec accès réseau. Recettes Flex ayant ajouté du PostgreSQL au Docker historique : ajouts sauvegardés localement dans `docs/generated-recipes/` puis fichier historique restauré sans perte. Le contrôle automatique avait refusé la première tentative de restauration sans sauvegarde ; la correction a conservé tous les fichiers. Les ports 3307/1025/8025 étaient occupés : nouvelle stack sur 3310/1026/8026. API EasyAdmin 5 vérifiée dans les sources installées et adaptée après un échec de test. Import ESM corrigé avec extensions `.js`. Bootstrap dark mode ajusté pour respecter le fond demandé. Contrôle de production CLI complété par un serveur HTTP à contexte explicite.

## Configuration restante

Créer le compte avec `make admin`. Renseigner le SMTP et le domaine de production, les mentions légales et les durées de conservation réelles ; valider les médias, liens et éventuels CV/photo avant publication. Mailpit utilise des adresses de test locales ; aucun message réel envoyé à une personne. Les dates de parcours manquantes ne sont pas inventées. Les fiches identifient les retours d’expérience restant à compléter. Les prototypes historiques ne sont pas remis en ligne sans revue.

Sauvegarder la base et `public/uploads/`. Les tests navigateur utilisent Chromium seulement ; compléter les essais sur autres navigateurs et lecteurs d’écran avant publication. La livraison n’inclut aucun déploiement, merge ou push distant.

## Complément — administration et Docker local

À la demande de l’éditeur, compte de test créé en base MySQL avec un mot de passe haché et l’alias `admin`, utilisable seulement en environnement `dev`. `LocalAdminChecker` refuse ce compte en production. Les sessions `portfolio_dev`, `portfolio_test` et `portfolio_prod` sont distinctes. Aucun mot de passe de compte n’est versionné.

Portfolio raccordé au domaine Traefik existant `portfolio.localhost` : PHP 8.4-FPM dédié, Nginx limité à `public/`, nouvelle configuration reproductible `compose.traefik.yaml`. La configuration locale ignorée `docker-compose.local.yaml` a été sauvegardée avant adaptation ; le service MariaDB historique n’a pas été recréé.

SMTP changé vers le **MailHog de Vite & Gourmand**, identifié dans `/home/caim/Projets/studi/ECF/vite-gourmand/docker-compose.yaml`. Utilisation de son réseau existant, sans modification du projet Vite & Gourmand et sans purge de sa boîte. Le mode de stockage `memory` a été confirmé par l’aide du binaire et l’absence de surcharge de stockage.

Mentions légales adaptées à la version locale : identité de l’éditeur retrouvée dans la documentation historique, hébergement sur la machine de développement, traitement des données, boîte de test partagée et stockage en mémoire. Les anciens liens sociaux renvoient aux pages générales des plateformes : ils ne sont pas repris comme liens personnels. CV, adresse privée et photo de test restent non publiés. Les droits de diffusion du panorama ne sont pas attestés pour une publication publique. Références pour la rédaction des informations du formulaire : [CNIL, information des personnes](https://www.cnil.fr/fr/conformite-rgpd-information-des-personnes-et-transparence).

Vérifications complémentaires : **14 tests PHPUnit, 63 assertions** ; **7 tests Chromium sur Docker/Traefik**, incluant la connexion/déconnexion du compte local et la réception du contact dans MailHog. Le test décode le quoted-printable de l’e-mail pour vérifier le message réel. Aucune nouvelle migration ni dépendance Composer/npm.

## Complément — projets externes et archivage

Le champ existant `demoUrl` devient « Lien externe du projet » dans l’administration ; les liens principaux des cartes ouvrent cette URL directement. HTTP et HTTPS sont validés, notamment pour les sites Traefik `.localhost`. Une publication sans URL est refusée, tandis qu’un brouillon reste autorisé sans URL. Les textes longs et technologies sont facultatifs ; les études de cas internes restent accessibles comme complément. Aucune migration nécessaire.

Le catalogue MySQL était déjà vide avant l’intervention. Les trois exemples ont été retrouvés dans l’ancienne base SQLite locale et exportés. Les 40 fichiers hérités (ancien index, fragments, pages, styles/scripts et médias), l’ancien importeur d’exemples et ses outils sont déplacés sous `.local/project-examples/20261013-161026/files/` avec contrôle des empreintes SHA-256. Ce dossier est ignoré par Git et hors de `public/`. Aucun enregistrement applicatif MySQL n’a été supprimé pour cet archivage. `projects.json` préserve toutes les colonnes des anciennes fiches, images et relations ; `mysql-examples.json` préserve l’état initial côté MySQL.

Ajout de `app:restore-project-examples <dossier>` : restauration en brouillon, respect des projets existants, copie des médias sans remplacement. Les tests vérifient la restauration et son idempotence dans un répertoire temporaire et une transaction. La commande réattribue les IDs et dates lors d’une restauration, les valeurs originales restant dans l’archive.

L’import automatique des exemples est retiré des commandes d’installation et de tests. Les tests PHP utilisent désormais `var/external-project-tests.db`, avec des fixtures synthétiques créées et annulées par transaction. Les tests navigateur créent leurs catégories et projets temporaires via l’administration, vérifient les liens et filtres, puis retirent seulement ces données de test. Les catégories laissées par un premier essai interrompu ont été identifiées par leurs noms/slugs exacts et retirées après vérification qu’aucun projet ne les utilisait.

Résultats finaux de ce complément : `make check` et `make assets` réussis ; **17 tests PHPUnit, 79 assertions** ; **7 tests Chromium** sur `portfolio.localhost`, dont création des projets dans EasyAdmin, ouverture des destinations externes interceptées par le test, filtres au clavier et réception SMTP dans MailHog. Les données temporaires sont retirées en fin de test ; le catalogue MySQL et ses catégories restent vides comme avant l’intervention. Les 40 fichiers de l’archive ont été revérifiés après les tests et Git confirme l’exclusion du dossier.
