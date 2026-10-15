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

## Complément — direction artistique, quatre projets réels et conteneurs

Conversation de design consultée dans Chromium (le lecteur web ne fournissait pas le texte). Thème sombre/violet conservé ; ajout de 22 icônes placées sous les noms, headings Compétences/Parcours à droite sur ordinateur, titres à gauche sur mobile et grille de projets sur deux colonnes. Icônes SVG locales, sans paquet complet dans le bundle. Source/licences décrites dans `docs/ASSETS.md`.

Quatre projets ajoutés en base : Vite & Gourmand (`http://localhost/`), Mémo Game, CV perso et Diablo Frame Lab, avec les liens fournis par l’éditeur. Captures réelles des quatre applications et descriptions fondées sur leurs README/code, sans modification de ces projets. Le CV conserve son état actuel incomplet et son portrait de test. Les résultats estimatifs de Diablo ne sont pas présentés comme des mesures validées. Le catalogue s’importe de façon idempotente avec `make catalog-import`, sans remplacer les modifications administrateur. La validation des URL accepte désormais `localhost` sans suffixe de domaine. Aucune migration nécessaire.

Le conteneur Nginx actif est renommé **`portfollioetcours`** par Compose. L’ancien conteneur MariaDB `portefolliocours-local` est retiré après dump de 3 214 098 octets dans `.local/container-backups/20261013/legacy-mariadb.sql`, avec droits restreints. Son bind mount `mariadb/` est conservé ; aucune commande de suppression de volume n’est utilisée. Les aliases make ciblent la stack active ; les configurations historiques requièrent le profil `legacy` pour éviter un redémarrage accidentel de l’ancienne base. Les services des autres projets et MailHog ne sont pas modifiés.

Contrôles : `make check`, compilation production, **18 tests PHPUnit, 86 assertions** ; import effectif de quatre fiches, puis réimport de zéro fiche ; contrôles Chromium des captures chargées, des 22 logos, de l’alternance desktop/mobile et du fonctionnement existant. Le bref délai de découverte Traefik après renommage a été suivi d’une vérification HTTP 200 et d’une capture du site complet.


## Complément — grille et stack MariaDB unifiée

Quatre cartes par ligne sur ordinateur (>= 992 px), deux sur tablette et une sous 768 px. Bouton Connexion relié à la route existante. Compétences vérifiées dans les sources de CV PHP, Mémo Game, Diablo Frame Lab, Genesis Reborn et Vite & Gourmand ; MariaDB/PostgreSQL et Docker remplacent les entrées MySQL/PhpStorm, la rubrique qualité conserve PHPUnit, Responsive et Validation serveur. HTML, CSS et JavaScript sont conservés.

Stack unique `portefollioetcours`, Nginx/PHP/MariaDB 11.4, root/root sur 127.0.0.1:3307. Dump avant transfert dans `.local/container-backups/20261013-mariadb/`, collation MySQL 0900 remplacée par unicode_ci dans la copie importée. Quatre projets et un compte conservés, schéma Doctrine synchronisé et migration à jour. Ancienne stack `kevin-portfolio` et son réseau retirés ; volume MySQL conservé pour récupération. Ajout de la dépendance Nginx → PHP pour éviter une résolution DNS trop tôt au démarrage.

Compilation réussie ; 18 tests PHPUnit / 87 assertions ; lint YAML/Twig/conteneur, Composer et PHP CS Fixer réussis. Validation base exécutée dans PHP Docker car le sandbox ne permet pas la connexion native au port local.

Chromium : 6 tests réussis, dont les quatre cartes alignées, le lien Connexion, les 22 icônes chargées, le mobile, Axe et la réception SMTP. Deux tests administrateur ignorés faute de mot de passe fourni dans l’environnement. Les deux liens ChatGPT partagés n’ont pas livré de contenu exploitable au lecteur web ; le second essai dans Chromium a également renvoyé une page sans texte.


## Complément — administration, galerie, pictogrammes et MailHog

Accueil admin sombre/violet avec quatre compteurs, bouton d’ajout et aperçus de couvertures. Styles Encore dédiés à l’admin, sans charger les styles du site public. La galerie conserve son CRUD d’images supplémentaires et affiche également les couvertures des projets avec des liens vers leur édition. Pas de duplication d’images ni de modification du schéma. Test HTTP authentifié de l’accueil, de la galerie et du lien d’édition de couverture.

Pictogrammes SVG originaux pour les huit boîtes à outils ; les logos des technologies sont conservés. Un relais Nginx connecte Traefik au MailHog existant : mailhog.localhost répond HTTP 200 et affiche MailHog. SMTP et API vérifiés via ce domaine. Le test API utilise l’adresse loopback avec le bon Host pour Node, qui ne résout pas les sous-domaines localhost comme Chromium.

Validation : make check et compilation production réussis ; 19 tests PHPUnit / 98 assertions ; 6 tests navigateur réussis (dont SMTP via mailhog.localhost), 2 contrôles administrateur navigateur ignorés faute de mot de passe fourni. Les parcours admin restent couverts par PHPUnit avec une connexion de test isolée.

Bouton + ajouté à côté de la flèche sur les visuels des cartes : lien interne vers app_project, nom accessible propre à chaque projet et cible de 44 px. Les liens sont frères, sans ancrages imbriqués. Compilation et 19 tests PHP / 99 assertions réussis ; ouverture réelle de la fiche et visibilité mobile vérifiées dans Chromium.


## Complément — fiches projets, couvertures et animation de code

Fiche détaillée retravaillée : introduction en deux colonnes, aperçu en fenêtre, technologies, sommaire sticky, sections numérotées, fonctionnalités en liste, galerie et projets associés. Contrôle Chromium à 1440 et 390 px : aucun débordement mobile, ancres fonctionnelles, aucune violation Axe A/AA détectée. Quota de contact local réinitialisé après tests ; limite antispam de trois demandes par quinze minutes conservée.

Les quatre applications ont été recapturées. Couvertures validées avec Symfony Image, enregistrées comme fichiers UUID sous public/uploads et associées via Doctrine. Copies JPEG, manifeste (anciens/nouveaux chemins et SHA-256) et dump MariaDB dans .local/cover-backups/20261013-172106. Cause de perte identifiée dans StringToFileTransformer : slash initial interdit, ancien chemin renvoyé comme null à la sauvegarde. Normalisation des setters de couverture et d’image galerie ; test HTTP d’upload et de sauvegarde sans nouvel upload garantissant le maintien de la couverture.

Lien Étude de cas retiré du bas des cartes ; + placé au-dessus de la flèche. Animation Stimulus editor : caractères révélés une fois, syntaxe conservée, hauteur constante, pause en arrière-plan, timers nettoyés, texte complet avec réduction des animations ou sans JS. Tests navigateur de progression, achèvement et changement de préférence en direct.


## Complément — classification des boîtes à outils

Twig déplacé du back-end au front-end avec Bootstrap, SCSS et les contrôleurs Stimulus ; entrée JavaScript retirée de cette liste selon la demande. Bases de données limitées à MariaDB/PostgreSQL ; pas d’entrée SQL redondante ni d’ORM présenté comme moteur. Frameworks remplacé par Accès aux données (Doctrine ORM, PDO, migrations, requêtes préparées), tous présents dans les projets consultés. Grille conservée à huit boîtes, quatre colonnes sur ordinateur.

La contrainte de huit boîtes est levée : six groupes cohérents, grille 3 × 2 sur ordinateur, deux colonnes sur tablette et une sur petit mobile. Formulaires/e-mails rattachés au back-end, MailHog aux outils ; moteurs et techniques d’accès réunis sous Données & persistance avec une description explicite.


## Complément — sections Twig de l’accueil

Index réduit à l’héritage, aux métadonnées et à six inclusions explicites. Sections hero, about, skills, projects, journey et contact sous templates/portfolio/sections ; editor_window extrait dans components. HTML/Twig indenté, données transmises avec with/only, code préformaté conservé. Validation Twig : 23 fichiers valides ; 20 tests PHP / 104 assertions ; 6 tests navigateur réussis, 3 tests optionnels ignorés (identifiants administrateur/SMTP non fournis). Mobile, affichage sans JavaScript, icônes, accessibilité et animation editor vérifiés.

Dernière sélection : quatre boîtes Back-end, Front-end, Bases de données, Outils de développement, sur une ligne dès 992 px. Doctrine ORM/PDO déplacés au back-end, BDD limitée aux deux moteurs ; PHPUnit rejoint les outils. Rubriques hors sélection retirées. Compilation et lint YAML réussis ; deux contrôles navigateur réussis (icônes/rendu et mobile).

Sélection des boîtes à outils affinée : retrait de HTML, CSS, PDO, Symfony Form, Symfony Mailer, MailHog et PHPUnit de l’affichage uniquement. Quatre groupes et treize entrées conservés ; les fonctionnalités et les icônes utilisées ailleurs restent disponibles.

Icônes génériques Twig/MariaDB/PostgreSQL/Docker remplacées : favicon officiel Twig PNG 32 px, SVG de marques exportés de Simple Icons pour les trois autres. Source et attribution locales documentées ; sélection du script icons étendue pour conserver les logos lors d’un nouvel export. Configuration YAML validée.


## Revue de qualité front-end et préparation du commit

Formatage de tous les Twig/SCSS/JS applicatifs, lints réutilisables, sélecteurs dupliqués et media queries regroupés, boutons de filtre explicites, libellé ARIA corrigé et menu compatible sans IntersectionObserver. Rapport détaillé : docs/FRONTEND-REVIEW.md. Exclusions Git et Prettier actualisées ; dépendances et rapports ignorés, sources/outils conservés. Audit Composer et npm production sans alerte ; dix dépendances npm de développement restent affectées par l’unique faille braces sans correctif disponible.

Dernier ajustement avant commit : Composer retiré des boîtes à outils, Webpack Encore déplacé au front-end. Douze outils affichés ; Git/Docker restent dans Outils de développement.

SQLite et MongoDB ajoutés à la boîte BDD à la demande de l’éditeur, avec logos locaux. Sélection finale de quatorze outils ; Composer absent, Webpack Encore au front-end.


## Carrousels dans les boîtes à outils

Contrôleur Stimulus skill-carousel : un outil visible par carte, intervalle de quatre secondes, boutons précédent/suivant/pause, compteurs, pause au survol/focus/hors écran/onglet masqué. Préférence reduced-motion suivie en direct ; rotation automatique arrêtée et navigation manuelle disponible. Sans JS, toutes les entrées restent visibles et les commandes restent cachées. Timers et observateurs nettoyés à la déconnexion.

Les quatre cartes gardent une hauteur identique sur ordinateur et mobile ; aperçu des logos agrandi à 64 px. Capture visuelle contrôlée, mobile sans débordement (quatre cartes de 426 px de hauteur à 390 px de largeur). Lint front, syntaxe Twig et compilation réussis. Dix tests navigateur réussis, dont progression automatique, maintien des dimensions, pause, navigation manuelle, réduction des animations, fallback sans JS, HTML5 et Axe ; trois tests optionnels ignorés faute d’identifiants/SMTP fournis.

Carrousel affiné : compteur et pause/lecture visibles retirés, deux chevrons SVG discrets intégrés sur les côtés du panneau. Glissement horizontal synchronisé de 650 ms, avec entrée depuis la droite et sortie vers la gauche ; sens inverse pour le bouton précédent. Les panneaux se superposent uniquement pendant la transition, puis un seul reste visible. Animations annulées proprement lors de clics rapides, changement de préférence ou déconnexion. Pause au survol/focus/hors écran conservée, annonce accessible du nom de l’outil sur navigation manuelle. Lints et compilation réussis ; tests des transitions, clics successifs, tailles fixes, réduction des animations, HTML5, Axe et mobile réussis (dix contrôles navigateur au total, trois optionnels ignorés).
