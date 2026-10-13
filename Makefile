DOCKER_COMPOSE = docker-compose

upgrade: ## Upgrade containers
	$(DOCKER_COMPOSE) stop
	$(DOCKER_COMPOSE) build
	$(DOCKER_COMPOSE) up -d

boot: ## Start containers
	$(DOCKER_COMPOSE) up -d

stop: ## Stop containers
	$(DOCKER_COMPOSE) stop


# Dedicated portfolio services; legacy database targets above are preserved.
PORTFOLIO_COMPOSE = docker compose --env-file .env.local -f compose.portfolio.yaml -p kevin-portfolio
PORTFOLIO_WEB_COMPOSE = docker compose -f compose.traefik.yaml -p portefollioetcours
TEST_ENV = APP_ENV=test DATABASE_URL='sqlite:///%kernel.project_dir%/var/test.db'

.PHONY: install setup portfolio-up portfolio-stop serve migrate import assets watch test test-browser check admin
install:
	composer install --no-interaction
	npm ci
setup:
	php scripts/setup-local.php
	$(MAKE) portfolio-up migrate import assets
portfolio-up:
	$(PORTFOLIO_COMPOSE) up -d --build --wait
	COMPOSE_IGNORE_ORPHANS=true $(PORTFOLIO_WEB_COMPOSE) up -d --no-deps web
portfolio-stop:
	$(PORTFOLIO_WEB_COMPOSE) stop web
	$(PORTFOLIO_COMPOSE) stop
serve:
	php -S 127.0.0.1:8000 -t public
migrate:
	php bin/console doctrine:migrations:migrate --no-interaction
import:
	php bin/console app:import-legacy
assets:
	npm run build
watch:
	npm run watch
admin:
	php bin/console app:create-admin
test:
	$(TEST_ENV) php bin/console doctrine:migrations:migrate --no-interaction
	$(TEST_ENV) php bin/console app:import-legacy
	$(TEST_ENV) php bin/console cache:pool:clear cache.rate_limiter
	php bin/phpunit
test-browser:
	npm run test:e2e
check:
	composer validate --strict
	composer check-platform-reqs
	php bin/console lint:yaml config
	php bin/console lint:twig templates
	php bin/console lint:container
	php bin/console doctrine:schema:validate
	php bin/console doctrine:migrations:status
	vendor/bin/php-cs-fixer fix --dry-run --sequential --using-cache=no
