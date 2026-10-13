# Revue du front-end et contrôle de sécurité — 13 octobre 2026

## Périmètre

23 templates Twig, 10 fichiers SCSS et 8 fichiers JavaScript applicatifs. Les sources de cours et des applications externes ne sont pas modifiées. Les modifications locales de l’IDE ne font pas partie du commit.

## Corrections

- Formatage homogène : indentation de quatre espaces, déclarations SCSS et instructions JavaScript sur des lignes distinctes, templates Twig dépliés. Le code préformaté de l’éditeur est exclu du reformatage de son élément `pre`.
- Cinq sélecteurs SCSS répétés réunis : `.skill-card`, `.skill-icon`, `.project-content h3`, `.project-content p` et `.visual-link`. Media queries identiques regroupées et valeurs finales conservées.
- Contrôleurs Stimulus : blocs avec accolades explicites, événements et nettoyage lisibles ; garde pour IntersectionObserver dans le menu. Sans cette API, le menu continue de fonctionner, tandis que le suivi de section reste facultatif.
- HTML : rôle image pour l’illustration de code portant un libellé ARIA ; type button explicite pour les filtres de projets.
- Outillage réutilisable : `make format-front`, `make lint-front`, Prettier avec parseur Twig, ESLint, Stylelint et validation HTML5 des pages publiques rendues.

## Validation

- Prettier, ESLint, Stylelint, lint Twig et compilation production réussis.
- 20 tests PHPUnit / 104 assertions réussis, dont accès admin, CSRF, validation des URL, uploads et maintien des couvertures.
- Tests navigateur couvrant mobile, clavier, absence de JavaScript, réduction des animations, chargement des images/icônes, Axe, animation editor, HTML5 de l’accueil/connexion/mentions légales/fiches projets et menu sans IntersectionObserver.
- Le contrôle HTML utilise une configuration qui accepte les deux syntaxes HTML5 valides pour les balises vides et les attributs booléens. Les espaces générés par Symfony et la longueur SEO du titre ne sont pas des erreurs de structure. Les caractères bruts restent contrôlés en mode HTML5 relaxed.

## Contrôle de sécurité

- `composer audit` : aucune alerte ni paquet abandonné.
- `npm audit --omit=dev` : aucune alerte.
- `npm audit` complet : dix dépendances de développement affectées, correspondant à la faille de déni de service [GHSA-vfj7-8cjw-p6xm](https://github.com/advisories/GHSA-vfj7-8cjw-p6xm) dans braces <= 3.0.3, via les motifs de glob de Stylelint. Aucun correctif disponible selon npm lors du contrôle. Ne pas présenter l’audit global comme exempt d’alertes. Les outils de lint restent des dépendances de développement et ne sont pas servis aux visiteurs.
- Les routes admin restent protégées par ROLE_ADMIN ; login et logout utilisent CSRF, le login est limité en fréquence et l’alias admin local est refusé hors dev.
- Les rendus de contenu utilisateur restent échappés par Twig. Les deux usages de raw sont limités au JSON encodé pour le contexte script et aux dessins SVG statiques ; l’éditeur restaure seulement le contenu du template, sans contenu fourni par un utilisateur.
- Les uploads sont limités aux images JPEG/PNG/WebP, 5 Mo et 6000 px ; noms UUID et validation des chemins. Nginx expose uniquement public et refuse les fichiers PHP autres que le contrôleur frontal.
- La base MariaDB root/root sur 127.0.0.1:3307 est la configuration locale explicitement demandée ; elle n’est pas une configuration de publication.
- `.env.local`, sauvegardes, dumps, médias uploadés, caches, dépendances et rapports sont exclus de Git. `.env` reste un fichier de valeurs locales par défaut, avec APP_SECRET vide.

Cette revue et ces tests ne constituent pas un audit de pénétration ou une garantie de sécurité exhaustive. Les dépendances de développement doivent être réauditées lorsqu’un correctif de braces devient disponible.

Résultats finaux : 8 tests navigateur réussis, 3 contrôles optionnels ignorés faute de configuration SMTP/identifiants admin. Accès HTTP à .env, .env.local, .git et .local refusé (403), sources Cours et fichier PHP arbitraire dans uploads non exposés (404). Les modifications finales des boîtes à outils sont incluses dans le contrôle de chargement des icônes.

Avant commit : 108 fichiers préparés, aucune signature de clé privée/token connue et aucun chemin de secrets/sauvegardes/uploads détecté dans l’index. Les changements .idea existants sont laissés hors commit. Les contrôles de signatures restent limités et ne remplacent pas une revue exhaustive des secrets.
