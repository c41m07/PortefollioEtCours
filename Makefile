.DEFAULT_GOAL := help

GGSHIELD ?= $(HOME)/.local/bin/ggshield

.PHONY: secrets-login secrets-hook secrets-check
secrets-login: ## Connecter ggshield au compte GitGuardian (navigateur)
	"$(GGSHIELD)" auth login
secrets-hook: ## Installer le contrôle GitGuardian avant push dans ce dépôt
	@set -eu; \
	hook="$$(git rev-parse --git-path hooks/pre-push)"; \
	expected="$$(printf '%s\n' '#!/bin/sh' 'exec "$(GGSHIELD)" secret scan pre-push "$$@"')"; \
	legacy="$$(printf '%s\n' '#!/bin/sh' 'exec $(GGSHIELD) secret scan pre-push "$$@"')"; \
	if [ -e "$$hook" ]; then \
		if [ "$$(cat "$$hook")" = "$$expected" ] || [ "$$(cat "$$hook")" = "$$legacy" ]; then \
			test -x "$$hook" || chmod +x "$$hook"; \
			printf '%s\n' 'Le hook GitGuardian est déjà installé.'; \
		else \
			printf '%s\n' 'Un autre hook pre-push existe. Examiner son contenu avant de le remplacer.' >&2; \
			exit 1; \
		fi; \
	else \
		"$(GGSHIELD)" install --mode local --hook-type pre-push; \
		printf '%s\n' "$$expected" > "$$hook"; \
	fi
secrets-check: ## Détecter les secrets dans les modifications indexées (git add)
	@if git diff --cached --quiet; then \
		printf '%s\n' 'Aucune modification indexée : utiliser git add avant make secrets-check.'; \
	else \
		"$(GGSHIELD)" secret scan pre-commit; \
	fi

## Commandes communes
help: ## Afficher les commandes disponibles (sans démarrer de services)
	@awk 'BEGIN {FS = ":.*## "} /^[a-zA-Z0-9_-]+:.*## / {line = sprintf("  %-20s %s\n", $$1, $$2); if ($$1 ~ /^(help|boot|start|stop|log|connect|test|lint|fixer|check|watch)$$/) common = common line; else specific = specific line} END {printf "Commandes communes\n%s", common; if (specific != "") printf "\nCommandes propres au projet et alias historiques\n%s", specific}' $(MAKEFILE_LIST)

start: setup ## Préparer et démarrer le portfolio (configuration, migrations, assets)
log: ## Suivre les logs de la stack portfolio (Ctrl+C pour quitter)
	$(PORTFOLIO_COMPOSE) logs -f
connect: ## Ouvrir un shell interactif dans le service PHP du portfolio
	$(PORTFOLIO_COMPOSE) exec portfolio_php sh
lint: ## Vérifier le style PHP puis les contrôles frontend existants
	vendor/bin/php-cs-fixer fix --dry-run --sequential --using-cache=no
	$(MAKE) lint-front
fixer: ## Appliquer le formatage PHP et frontend (modifie les sources)
	vendor/bin/php-cs-fixer fix --sequential --using-cache=no
	$(MAKE) format-front

.PHONY: help start log connect lint fixer upgrade boot stop

## Commandes existantes et propres au projet
# Alias historiques limités à la stack portfolio.
upgrade: portfolio-up ## Construire et démarrer la stack portfolio (alias historique)
boot: portfolio-up ## Construire et démarrer la stack portfolio existante
stop: portfolio-stop ## Arrêter uniquement la stack portfolio

# Services dédiés au portfolio ; commandes PHP/Node exécutées sur l’hôte.
PORTFOLIO_COMPOSE = docker compose --env-file .env.local -f compose.portfolio.yaml -f compose.traefik.yaml -p portefollioetcours
TEST_ENV = APP_ENV=test DATABASE_URL='sqlite:///%kernel.project_dir%/var/external-project-tests.db'

.PHONY: install setup portfolio-up portfolio-stop serve migrate assets watch test test-browser check admin
install: ## Installer les dépendances Composer et npm (modificatrice)
	composer install --no-interaction
	npm ci
setup: ## Préparer la configuration locale, migrer et compiler (modificatrice)
	php scripts/setup-local.php
	$(MAKE) portfolio-up migrate assets
portfolio-up: ## Construire et démarrer la stack portfolio
	$(PORTFOLIO_COMPOSE) up -d --build --wait
portfolio-stop: ## Arrêter uniquement la stack portfolio
	$(PORTFOLIO_COMPOSE) stop
serve: ## Lancer le serveur PHP natif sur 127.0.0.1:8000
	php -S 127.0.0.1:8000 -t public
migrate: ## Appliquer les migrations (modifie la base)
	php bin/console doctrine:migrations:migrate --no-interaction
assets: ## Compiler les assets frontend
	npm run build
watch: ## Recompiler les assets en continu (Ctrl+C pour quitter)
	npm run watch
admin: ## Créer un compte administrateur (interactive, modifie la base)
	php bin/console app:create-admin
test: ## Préparer la base SQLite de test puis exécuter PHPUnit (modificatrice)
	$(TEST_ENV) php bin/console doctrine:migrations:migrate --no-interaction
	$(TEST_ENV) php bin/console cache:pool:clear cache.rate_limiter
	php bin/phpunit
test-browser: ## Exécuter Playwright sur un site déjà démarré (peut modifier ses données)
	npm run test:e2e
check: ## Vérifier le backend puis le frontend, sans correction
	composer validate --strict
	composer check-platform-reqs
	php bin/console lint:yaml config
	php bin/console lint:twig templates
	php bin/console lint:container
	php bin/console doctrine:schema:validate
	php bin/console doctrine:migrations:status
	vendor/bin/php-cs-fixer fix --dry-run --sequential --using-cache=no
	$(MAKE) lint-front

.PHONY: catalog-import
catalog-import: ## Importer les fiches absentes du catalogue (modifie la base)
	php bin/console app:import-project-catalog

.PHONY: format-front lint-front
format-front: ## Appliquer Prettier (modifie les sources frontend)
	npm run format
lint-front: ## Vérifier Prettier, ESLint, Stylelint et Twig
	npm run lint
	php bin/console lint:twig templates
