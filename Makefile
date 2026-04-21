# Hotel CRM Makefile
# Usage: make [target]

# Default PHP executable
PHP := php
COMPOSER := composer
ARTISAN := $(PHP) artisan
NPM := npm

# Docker compose command (use docker compose for newer versions)
DC := docker compose
DC_FILE := -f docker-compose.yml
DC_PROD := -f docker-compose.production.yml
DC_STAGING := -f docker-compose.staging.yml

# Colors
GREEN  := \033[0;32m
YELLOW := \033[0;33m
BLUE   := \033[0;34m
NC     := \033[0m # No Color

# Targets
.PHONY: help install dev test lint lint-fix migrate seed fresh \
        queue scheduler reverb nginx logs logs-app logs-nginx logs-queue \
        build build-prod build-staging up up-prod up-staging down \
        restart clean prune deploy-staging deploy-production health

help: ## Show this help message
	@echo ""
	@echo "$(BLUE)Hotel CRM - Available Commands$(NC)"
	@echo ""
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  $(GREEN)%-18s$(NC) %s\n", $$1, $$2}'
	@echo ""

# ===========================================
# INSTALLATION & SETUP
# ===========================================

install: ## Install dependencies and setup environment
	@echo "$(YELLOW)Installing Hotel CRM...$(NC)"
	@cp -n .env.example .env || true
	$(COMPOSER) install --no-interaction --optimize-autoloader
	$(ARTISAN) key:generate --no-interaction
	$(ARTISAN) migrate --no-interaction || true
	@echo "$(GREEN)Installation complete!$(NC)"

setup: ## Setup the application (alias for install)
install

dev: ## Start development environment
	@echo "$(YELLOW)Starting development environment...$(NC)"
	$(DC) $(DC_FILE) up -d
	@echo "$(GREEN)Development environment started!$(NC)"
	@echo "  - App: http://localhost"
	@echo "  - Nginx: http://localhost"
	@echo "  - Reverb: ws://localhost:8080"

# ===========================================
# TESTING
# ===========================================

test: ## Run PHPUnit tests
	@echo "$(YELLOW)Running tests...$(NC)"
	$(ARTISAN) config:clear
	./vendor/bin/phpunit --colors=never

test-unit: ## Run unit tests only
	@echo "$(YELLOW)Running unit tests...$(NC)"
	./vendor/bin/phpunit --testsuite=Unit --colors=never

test-feature: ## Run feature tests only
	@echo "$(YELLOW)Running feature tests...$(NC)"
	./vendor/bin/phpunit --testsuite=Feature --colors=never

test-coverage: ## Run tests with coverage
	@echo "$(YELLOW)Running tests with coverage...$(NC)"
	./vendor/bin/phpunit --coverage-text --colors=never

dusk: ## Run Dusk tests (if installed)
	@echo "$(YELLOW)Running Dusk tests...$(NC)"
	$(ARTISAN) dusk --colors=never

# ===========================================
# CODE QUALITY
# ===========================================

lint: ## Run code style checks
	@echo "$(YELLOW)Running code style checks...$(NC)"
	@./vendor/bin/pint --test || true

lint-fix: ## Fix code style issues
	@echo "$(YELLOW)Fixing code style...$(NC)"
	./vendor/bin/pint

analyse: ## Run PHPStan static analysis
	@echo "$(YELLOW)Running static analysis...$(NC)"
	@./vendor/bin/phpstan analyse --memory-limit=1G || true

analyse-deep: ## Run deep static analysis
	@echo "$(YELLOW)Running deep static analysis...$(NC)"
	./vendor/bin/phpstan analyse --memory-limit=2G -vvv

# ===========================================
# DATABASE
# ===========================================

migrate: ## Run database migrations
	@echo "$(YELLOW)Running migrations...$(NC)"
	$(ARTISAN) migrate

migrate-fresh: ## Drop all tables and re-migrate
	@echo "$(YELLOW)Dropping and re-running migrations...$(NC)"
	$(ARTISAN) migrate:fresh --seed

migrate-rollback: ## Rollback last migration
	@echo "$(YELLOW)Rolling back last migration...$(NC)"
	$(ARTISAN) migrate:rollback

seed: ## Seed the database
	@echo "$(YELLOW)Seeding database...$(NC)"
	$(ARTISAN) db:seed

seed-specific SEEDER=DatabaseSeeder ## Seed with specific seeder
	$(ARTISAN) db:seed --class=$(SEEDER)

fresh: ## Drop all tables, re-migrate and re-seed
	@echo "$(YELLOW)Fresh database setup...$(NC)"
	$(ARTISAN) migrate:fresh --seed

# ===========================================
# QUEUE & SCHEDULING
# ===========================================

queue: ## Start queue worker
	@echo "$(YELLOW)Starting queue worker...$(NC)"
	$(ARTISAN) queue:work --sleep=3 --tries=3

queue-listener: ## Start queue listener
	@echo "$(YELLOW)Starting queue listener...$(NC)"
	$(ARTISAN) queue:listen --sleep=3 --tries=3

queue-restart: ## Restart queue workers
	@echo "$(YELLOW)Restarting queue workers...$(NC)"
	$(ARTISAN) queue:restart

scheduler: ## Run Laravel scheduler (for cron)
	@echo "$(YELLOW)Starting scheduler...$(NC)"
	$(ARTISAN) schedule:work

# ===========================================
# CACHING & OPTIMIZATION
# ===========================================

cache-clear: ## Clear all caches
	@echo "$(YELLOW)Clearing caches...$(NC)"
	$(ARTISAN) cache:clear
	$(ARTISAN) config:clear
	$(ARTISAN) view:clear
	$(ARTISAN) route:clear

cache-optimize: ## Optimize for production
	@echo "$(YELLOW)Optimizing for production...$(NC)"
	$(ARTISAN) config:cache
	$(ARTISAN) route:cache
	$(ARTISAN) view:cache
	$(ARTISAN) event:cache

# ===========================================
# DOCKER
# ===========================================

build: ## Build Docker images
	@echo "$(YELLOW)Building Docker images...$(NC)"
	$(DC) $(DC_FILE) build

build-prod: ## Build production Docker images
	@echo "$(YELLOW)Building production Docker images...$(NC)"
	$(DC) $(DC_PROD) build

build-no-cache: ## Build Docker images without cache
	@echo "$(YELLOW)Building Docker images (no cache)...$(NC)"
	$(DC) $(DC_FILE) build --no-cache

up: ## Start all containers
	@echo "$(YELLOW)Starting containers...$(NC)"
	$(DC) $(DC_FILE) up -d

up-prod: ## Start production containers
	@echo "$(YELLOW)Starting production containers...$(NC)"
	$(DC) $(DC_PROD) up -d

down: ## Stop all containers
	@echo "$(YELLOW)Stopping containers...$(NC)"
	$(DC) $(DC_FILE) down

restart: ## Restart all containers
	@echo "$(YELLOW)Restarting containers...$(NC)"
	$(DC) $(DC_FILE) restart

rebuild: ## Rebuild and restart containers
	@echo "$(YELLOW)Rebuilding containers...$(NC)"
	$(DC) $(DC_FILE) down && $(DC) $(DC_FILE) build && $(DC) $(DC_FILE) up -d

# ===========================================
# LOGS
# ===========================================

logs: ## Show all container logs
	$(DC) $(DC_FILE) logs --tail=100 -f

logs-app: ## Show app container logs
	$(DC) $(DC_FILE) logs --tail=100 -f app

logs-nginx: ## Show nginx container logs
	$(DC) $(DC_FILE) logs --tail=100 -f nginx

logs-queue: ## Show queue container logs
	$(DC) $(DC_FILE) logs --tail=100 -f queue

logs-reverb: ## Show reverb container logs
	$(DC) $(DC_FILE) logs --tail=100 -f reverb

# ===========================================
# HEALTH & STATUS
# ===========================================

health: ## Check container health
	@echo "$(YELLOW)Checking container health...$(NC)"
	@$(DC) $(DC_FILE) ps

ssh-app: ## SSH into app container
	$(DC) $(DC_FILE) exec app sh

ssh-nginx: ## SSH into nginx container
	$(DC) $(DC_FILE) exec nginx sh

# ===========================================
# CLEANUP
# ===========================================

clean: ## Remove containers, networks, and volumes
	@echo "$(YELLOW)Cleaning up...$(NC)"
	$(DC) $(DC_FILE) down -v --remove-orphans
	@echo "$(GREEN)Cleanup complete!$(NC)"

prune: ## Remove all unused Docker resources
	@echo "$(YELLOW)Pruning Docker resources...$(NC)"
	docker system prune -f
	@echo "$(GREEN)Prune complete!$(NC)"

# ===========================================
# DEPLOYMENT
# ===========================================

deploy-staging: ## Deploy to staging server
	@echo "$(YELLOW)Deploying to staging...$(NC)"
	@if [ ! -f deploy/staging/deploy.sh ]; then \
		echo "$(YELLOW)Staging deploy script not found. Run CI pipeline instead.$(NC)"; \
	else \
		./deploy/staging/deploy.sh; \
	fi

deploy-production: ## Deploy to production server
	@echo "$(YELLOW)Deploying to production...$(NC)"
	@if [ ! -f deploy/production/deploy.sh ]; then \
		echo "$(YELLOW)Production deploy script not found. Run release pipeline instead.$(NC)"; \
	else \
		./deploy/production/deploy.sh; \
	fi

# ===========================================
# DEVELOPMENT HELPERS
# ===========================================

tinker: ## Open Laravel Tinker shell
	$(ARTISAN) tinker

optimize: ## Optimize Laravel for production
	$(ARTISAN) optimize

serve: ## Start PHP development server
	$(PHP) artisan serve --host=0.0.0.0 --port=8000

# ===========================================
# FRONTEND
# ===========================================

npm-install: ## Install NPM dependencies
	$(NPM) install

npm-dev: ## Build frontend assets (development)
	$(NPM) run dev

npm-build: ## Build frontend assets (production)
	$(NPM) run build

npm-lint: ## Lint frontend code
	$(NPM) run lint || true

# ===========================================
# MAINTENANCE
# ===========================================

maintenance-up: ## Take application out of maintenance mode
	$(ARTISAN) up

maintenance-down: ## Put application into maintenance mode
	$(ARTISAN) down