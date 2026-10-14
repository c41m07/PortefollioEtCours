# Workflow de développement — Portfolio

## Commandes et compatibilité

| Commande | Fonction |
|---|---|
| `make start` | Alias de `setup` : configuration locale si absente, migrations et assets |
| `make boot` | Alias conservé de `portfolio-up` : construction et démarrage Docker |
| `make stop` | Alias de `portfolio-stop` : arrêt du portfolio uniquement |
| `make log` / `make connect` | Logs de la stack / shell de `portfolio_php` |
| `make lint` | Contrôle PHP CS Fixer en dry-run puis Prettier, ESLint, Stylelint et Twig |
| `make fixer` | Corrections PHP CS Fixer et Prettier (sources modifiées) |
| `make check` | Contrôles backend existants, puis `lint-front`, sans correction |
| `make test` | Migrations et nettoyage du rate limiter dans l’environnement de test, puis PHPUnit |

`check` vérifie également le schéma et l’état des migrations de la base configurée, en lecture seule. Il ne lance ni migration ni test navigateur. `test` prépare une base SQLite dédiée ; ne pas l’utiliser comme contrôle purement statique. Les tests navigateur peuvent créer des données dans le site ciblé : réserver leur exécution à un environnement de test maîtrisé.

Les cibles `install`, `setup`, `portfolio-up`, `portfolio-stop`, `upgrade`, `format-front`, `lint-front`, `serve`, `assets`, `watch`, `admin`, `migrate`, `catalog-import` et `test-browser` sont conservées. PHP, Composer et npm restent exécutés sur l’hôte pour leurs commandes existantes ; aucun basculement général vers Docker n’est effectué.

Le réseau Traefik et le MailHog partagé restent nécessaires au fonctionnement documenté. Aucun service de Vite & Gourmand n’est démarré, arrêté ou modifié par cette harmonisation.

## Développement et conventions Git

Les commandes se lancent depuis la racine du projet, dans Debian WSL. `make` sans argument affiche l’aide ; `make help` décrit uniquement les cibles existantes. Les contrôles sont séparés des corrections : `check` et `lint` ne reformattent pas les sources. Une commande peut écrire des caches ou des fichiers de test ; elle ne prépare pas la base applicative.

Pour les futures branches, utiliser `<type>/<description-courte>` avec les préfixes `feat/`, `fix/`, `refactor/`, `docs/`, `test/`, `chore/` ou `hotfix/`. Conserver les branches historiques et le modèle d’intégration propre au projet ; ces conventions ne créent pas de branche `develop` ni ne renomment `feature/*`.

Messages de commit : `<type>[optionnellement(scope)]: description`, par exemple `chore: harmoniser les commandes de développement` ou `fix(auth): corriger la redirection`. Préférer un commit ciblé et une description à l’impératif ; aucun hook ni outil de validation supplémentaire n’est imposé.

Ne pas versionner de secret. Préserver les fichiers d’environnement réels et utiliser les modèles existants lorsqu’ils sont disponibles. Les ports, volumes et réseaux propres au projet ne sont pas interchangeables avec ceux des autres applications.

L’EditorConfig vise les futures éditions : UTF-8, LF, ligne finale, espaces, exception Markdown et tabulations pour les recettes Make. Les règles des outils de formatage déjà configurés restent prioritaires pour leurs formats.

Les attributs Git fixent LF uniquement pour les fichiers de workflow listés dans `.gitattributes`, malgré `core.autocrlf` global. Aucune renormalisation des sources ni modification de la configuration Git globale n’est effectuée.
