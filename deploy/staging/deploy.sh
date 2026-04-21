#!/bin/bash
set -e

# Hotel CRM - Staging Deployment Script
# This script is typically run by GitHub Actions but can be run manually

echo "=========================================="
echo "Hotel CRM - Staging Deployment"
echo "=========================================="
echo ""

# Configuration
STAGING_DIR="/var/www/hotel-crm"
IMAGE_TAG="${1:-staging}"
BACKUP_DIR="/var/backups/hotel-crm"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

log_info() {
    echo -e "${GREEN}[INFO]${NC} $1"
}

log_warn() {
    echo -e "${YELLOW}[WARN]${NC} $1"
}

log_error() {
    echo -e "${RED}[ERROR]${NC} $1"
}

# Check if running as appropriate user
if [ "$EUID" -eq 0 ]; then
    log_warn "Running as root is not recommended. Consider using a regular user."
fi

# Ensure we're in the right directory
cd "$STAGING_DIR" || {
    log_error "Directory $STAGING_DIR does not exist!"
    exit 1
}

log_info "Starting deployment at $(date)"
log_info "Using image tag: $IMAGE_TAG"

# Step 1: Create backup
log_info "Creating backup..."
mkdir -p "$BACKUP_DIR"

# Database backup
if command -v pg_dump &> /dev/null; then
    pg_dump -h "${DB_HOST:-localhost}" \
            -U "${DB_USERNAME:-hotel_crm}" \
            -d "${DB_DATABASE:-hotel_crm_staging}" \
            -F custom \
            -f "$BACKUP_DIR/db_backup_$TIMESTAMP.sql" \
            2>/dev/null || log_warn "Database backup skipped (pg_dump not available or DB not accessible)"
fi

# Code backup
tar -czf "$BACKUP_DIR/code_backup_$TIMESTAMP.tar.gz" \
    --exclude='.git' \
    --exclude='node_modules' \
    --exclude='vendor' \
    --exclude='storage/logs/*' \
    --exclude='storage/framework/cache/*' \
    . 2>/dev/null || log_warn "Code backup skipped"

# Cleanup old backups (keep last 10)
ls -t "$BACKUP_DIR"/db_backup_*.sql 2>/dev/null | tail -n +11 | xargs rm -f 2>/dev/null || true
ls -t "$BACKUP_DIR"/code_backup_*.tar.gz 2>/dev/null | tail -n +11 | xargs rm -f 2>/dev/null || true

log_info "Backup completed"

# Step 2: Pull latest code
log_info "Pulling latest code from repository..."
git fetch origin main
git reset --hard origin/main

# Step 3: Build Docker images
log_info "Building Docker images..."
docker compose -f docker-compose.staging.yml build app nginx

# Step 4: Pull required images
log_info "Pulling Docker images..."
docker compose -f docker-compose.staging.yml pull

# Step 5: Enter maintenance mode (optional)
if [ "${MAINTENANCE_MODE:-false}" = "true" ]; then
    log_info "Entering maintenance mode..."
    docker compose -f docker-compose.staging.yml exec -T app php artisan down 2>/dev/null || true
fi

# Step 6: Stop current containers
log_info "Stopping current containers..."
docker compose -f docker-compose.staging.yml down --timeout=60 || true

# Step 7: Update environment file if needed
if [ -f .env.staging ]; then
    log_info "Using staging environment file..."
    cp .env.staging .env
fi

# Step 8: Start containers
log_info "Starting containers..."
docker compose -f docker-compose.staging.yml up -d

# Step 9: Wait for services to be healthy
log_info "Waiting for services to start..."
sleep 30

# Step 10: Run database migrations
if [ "${SKIP_MIGRATIONS:-false}" != "true" ]; then
    log_info "Running database migrations..."
    docker compose -f docker-compose.staging.yml exec -T app php artisan migrate --force
else
    log_info "Skipping database migrations..."
fi

# Step 11: Clear and optimize caches
log_info "Clearing and optimizing caches..."
docker compose -f docker-compose.staging.yml exec -T app php artisan config:clear
docker compose -f docker-compose.staging.yml exec -T app php artisan cache:clear
docker compose -f docker-compose.staging.yml exec -T app php artisan view:clear

# Production-style optimizations (if APP_ENV=production)
if grep -q "APP_ENV=production" .env 2>/dev/null; then
    log_info "Applying production optimizations..."
    docker compose -f docker-compose.staging.yml exec -T app php artisan config:cache 2>/dev/null || true
    docker compose -f docker-compose.staging.yml exec -T app php artisan route:cache 2>/dev/null || true
    docker compose -f docker-compose.staging.yml exec -T app php artisan view:cache 2>/dev/null || true
fi

# Step 12: Restart queue workers
log_info "Restarting queue workers..."
docker compose -f docker-compose.staging.yml exec -T app php artisan queue:restart 2>/dev/null || true

# Step 13: Exit maintenance mode
if [ "${MAINTENANCE_MODE:-false}" = "true" ]; then
    log_info "Exiting maintenance mode..."
    docker compose -f docker-compose.staging.yml exec -T app php artisan up 2>/dev/null || true
fi

# Step 14: Health check
log_info "Running health check..."
HEALTH_URL="${STAGING_URL:-http://localhost}/health"
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" "$HEALTH_URL" 2>/dev/null || echo "000")

if [ "$HTTP_CODE" = "200" ]; then
    log_info "Health check passed! (HTTP $HTTP_CODE)"
else
    log_warn "Health check returned HTTP $HTTP_CODE (server may still be starting)"
fi

# Final status
log_info "=========================================="
log_info "Deployment completed at $(date)"
log_info "=========================================="
log_info ""
log_info "Container status:"
docker compose -f docker-compose.staging.yml ps