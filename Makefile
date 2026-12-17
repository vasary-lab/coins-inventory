# Compose reads infrastructure settings; Symfony reads .env.local itself.
# Optional engine-specific settings, e.g. COMPOSE_OVERRIDE=.docker/compose.podman.yaml.
COMPOSE_OVERRIDE ?=
COMPOSE = docker compose -f .docker/compose.yaml $(if $(COMPOSE_OVERRIDE),-f $(COMPOSE_OVERRIDE)) --env-file .env.infrastructure.local
EXEC = $(COMPOSE) exec -T coin-service

# The test environment reads .env.test, never .env.local. The Redis password is the one secret it needs: it is
# read from .env.infrastructure.local when the command runs and handed to that single exec, not to Compose.
TEST_EXEC = $(COMPOSE) exec -T -e APP_ENV=test -e DB_PASSWORD="$$(sed -n 's/^REDIS_PASSWORD=//p' .env.infrastructure.local)" coin-service

export HOST_UID := $(shell id -u)
export HOST_GID := $(shell id -g)

IMAGE ?= coins-inventory
TAG ?= $(shell git rev-parse --short HEAD 2>/dev/null || echo dev)

# Coverage: the report the gate reads, and the minimum line coverage of src/.
COVERAGE_FILE = var/coverage/clover.xml
COVERAGE_MIN ?= 75

# Targets that forward the rest of the command line: make console cache:clear, make test tests/Qa.
# The extra words are goals make would try to build, so .DEFAULT swallows them, only while one of these runs.
# An argument starting with a dash is parsed by make itself, so flags still need c="…".
PASSTHROUGH := console composer test logs

ifneq ($(filter $(firstword $(MAKECMDGOALS)),$(PASSTHROUGH)),)
ARGS := $(wordlist 2,$(words $(MAKECMDGOALS)),$(MAKECMDGOALS))
.DEFAULT:
	@:
endif

# One QA step. The status sits at the start of the line: [..] while the tool runs, then the same line is
# rewritten to [OK] or [FAIL]. The rewrite needs a terminal, so without one only the result is printed.
# A failing step prints the tool's whole output and exits, so make stops there.
# A third argument keeps the step's last output line and prints it after the name.
define qa_step
@if [ -t 1 ]; then printf '  %-6s %s' '[..]' "$(1)"; fi; \
if out=$$($(2) 2>&1); then \
	if [ -t 1 ]; then printf '\r'; fi; \
	note=''; \
	if [ -n "$(3)" ] && [ -n "$$out" ]; then note=" — $$(printf '%s' "$$out" | tail -n 1)"; fi; \
	printf '  \033[32m%-6s\033[0m %s%s\n' '[OK]' "$(1)" "$$note"; \
else \
	if [ -t 1 ]; then printf '\r'; fi; \
	printf '  \033[31m%-6s\033[0m %s\n\n' '[FAIL]' "$(1)"; printf '%s\n' "$$out"; exit 1; \
fi
endef

.DEFAULT_GOAL := help
.PHONY: help init up down restart build ps logs sh console composer test-db test-cache test coverage tailwind tailwind-watch \
	cs cs-fix deptrac arch stan qa xdebug-on xdebug-off image image-check push deploy-argocd-github-secret

help: ## Show available commands
	@grep -hE '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

deploy-argocd-github-secret: ## Decrypt and apply the GitHub PAT for the Argo CD preview ApplicationSet
	@bash -o pipefail -c 'sops -d .deployment/argocd/secrets/argocd-github.sops.yaml | kubectl --context geron apply -f -'

.env.local:
	cp .docker/.env.local.example .env.local
	@echo "Review .env.local and set a unique APP_SECRET."

.env.infrastructure.local:
	cp .docker/.env.infrastructure.example .env.infrastructure.local
	@echo "Review .env.infrastructure.local and set a strong REDIS_PASSWORD."

ENV_FILES = .env.local .env.infrastructure.local

init: $(ENV_FILES) ## First run: create env files, build, install dependencies, start
	$(COMPOSE) build
	$(COMPOSE) run --rm --no-deps coin-service composer install
	$(COMPOSE) up -d
	$(MAKE) tailwind

up: $(ENV_FILES) ## Start development environment
	$(COMPOSE) up -d

down: ## Stop and remove development containers
	$(COMPOSE) down --remove-orphans

restart: ## Restart development environment
	$(MAKE) down
	$(MAKE) up

build: $(ENV_FILES) ## Rebuild the development image
	$(COMPOSE) build --pull

ps: ## Show container status
	$(COMPOSE) ps

logs: ## Follow logs of every service, or one: make logs coin-db
	$(COMPOSE) logs -f --tail=100 $(s) $(ARGS)

sh: ## Open a shell in the app container
	$(COMPOSE) exec coin-service sh

console: ## Symfony console: make console about, or c="…" for flags
	$(EXEC) php bin/console $(ARGS) $(c)

composer: ## Composer: make composer install, or c="…" for flags
	$(EXEC) composer $(ARGS) $(c)

test-db: up ## Start the environment and wait until Redis answers (tests use logical database 1)
	@# NOAUTH also proves the server is up, so the probe needs no password.
	$(COMPOSE) exec -T coin-db sh -c 'for i in 1 2 3 4 5 6 7 8 9 10; do redis-cli ping 2>&1 | grep -qE "PONG|NOAUTH" && exit 0; sleep 1; done; exit 1'

test-cache: ## Rebuild the test container (run by test, coverage and qa)
	@# Symfony never checks a non-debug test container for staleness, and PHPStan reads the debug one:
	@# both are rebuilt here so neither a test nor the analysis runs against yesterday's wiring.
	$(TEST_EXEC) php bin/console cache:clear --env=test

test: test-db tailwind test-cache ## PHPUnit: make test tests/Qa, or flags through c="--filter Foo"
	$(TEST_EXEC) php bin/phpunit -c tests/phpunit.dist.xml $(ARGS) $(c)

coverage: test-db tailwind test-cache ## Line coverage of src/ (Xdebug): HTML in var/coverage/html, fails below COVERAGE_MIN
	$(TEST_EXEC) env XDEBUG_MODE=coverage php bin/phpunit -c tests/phpunit.dist.xml \
		--coverage-clover $(COVERAGE_FILE) --coverage-html var/coverage/html
	$(EXEC) php qa/coverage-threshold.php $(COVERAGE_FILE) $(COVERAGE_MIN)

# Tailwind builds from assets/styles/app.css and scans the Twig under @source. Nothing watches the templates,
# so a new utility class only reaches var/tailwind/app.built.css when this runs.
tailwind: ## Rebuild the stylesheet (run after adding CSS classes to a template)
	$(EXEC) php bin/console tailwind:build

tailwind-watch: ## Rebuild the stylesheet on every change; leave it running in its own terminal
	$(COMPOSE) exec coin-service php bin/console tailwind:build --watch

cs: ## Code style check (PHP_CodeSniffer, qa/phpcs.xml.dist)
	$(EXEC) vendor/bin/phpcs --standard=qa/phpcs.xml.dist --cache=var/cache/phpcs.cache $(c)

cs-fix: ## Code style auto-fix (phpcbf); not part of infrastructure-only changes
	$(EXEC) vendor/bin/phpcbf --standard=qa/phpcs.xml.dist $(c) || [ $$? -eq 1 ]

# One target per tool, so a single check can run on its own. make qa calls these, so every command is written once.
deptrac: ## Layer and module coupling only (Deptrac, qa/deptrac.yaml)
	$(EXEC) vendor/bin/deptrac analyse --config-file=qa/deptrac.yaml --cache-file=var/cache/deptrac.cache --no-progress

arch: ## Layer rules only (PHPArkitect, qa/phparkitect.php)
	$(EXEC) vendor/bin/phparkitect check --config=qa/phparkitect.php

stan: ## Static analysis only (PHPStan max, qa/phpstan.dist.neon); reads the container built by make test-cache
	$(EXEC) vendor/bin/phpstan analyse -c qa/phpstan.dist.neon --no-progress --memory-limit=1G

qa: test-db ## Code style, architecture, static analysis, tests and coverage; stops at the first failure
	$(call qa_step,Stylesheet,$(MAKE) -s tailwind)
	$(call qa_step,Code style,$(MAKE) -s cs)
	$(call qa_step,Module coupling,$(MAKE) -s deptrac)
	$(call qa_step,Layers,$(MAKE) -s arch)
	$(call qa_step,Container,$(MAKE) -s test-cache)
	$(call qa_step,Static analysis,$(MAKE) -s stan)
	$(call qa_step,Tests,$(TEST_EXEC) env XDEBUG_MODE=coverage php bin/phpunit -c tests/phpunit.dist.xml --coverage-clover $(COVERAGE_FILE))
	$(call qa_step,Coverage,$(EXEC) php qa/coverage-threshold.php $(COVERAGE_FILE) $(COVERAGE_MIN),summary)

xdebug-on: ## Enable Xdebug and recreate app container
	XDEBUG_MODE=debug $(COMPOSE) up -d --force-recreate coin-service

xdebug-off: ## Disable Xdebug and recreate app container
	XDEBUG_MODE=off $(COMPOSE) up -d --force-recreate coin-service

image: ## Build production image: make image TAG=...
	docker build -f .docker/Dockerfile --target production -t $(IMAGE):$(TAG) .

push: image ## Build and push the production image: make push IMAGE=... TAG=...
	docker push $(IMAGE):$(TAG)

image-check: image ## Inspect production image contents and size
	docker run --rm --entrypoint sh $(IMAGE):$(TAG) -c 'id; ls -la /app; du -sh /app/vendor /app/var 2>/dev/null'
	@docker image ls $(IMAGE):$(TAG)
