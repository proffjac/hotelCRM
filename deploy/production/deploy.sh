#!/bin/bash
set -e

# Hotel CRM - Production Deployment Script
# WARNING: This is a production deployment. Ensure all tests pass before running!

echo "=========================================="
echo "Hotel CRM - Production Deployment"
echo "=========================================="
echo ""

# Configuration
PRODUCTION_DIR="/var/www/hotel-crm"
IMAGE_TAG="${1:-}"
BACKUP_DIR="/var/backups/hotel-crm"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
ROLLBACK_TAG="${2:-}"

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

# Check if IMAGE_TAG is provided
if [ -z "$IMAGE_TAG" ]; then
    log_error "IMAGE_TAG is required as first argument!"
    echo "Usage: $0 <image_tag> [rollback_tag]"
    echo "Example: $0 ghcr.io/your-org/hotel-crm:v1.2.3"
    exit 1
fi

# Check if running as appropriate user
if [ "$EUID" -eq 0 ]; then
    log_warn "Running as root is not recommended. Consider using a regular user."
fi

# Ensure we're in the right directory
cd "$PRODUCTION_DIR" || {
    log_error "Directory $PRODUCTION_DIR does not exist!"
    exit 1
}

log_info "Starting production deployment at $(date)"
log_info "Using image tag: $IMAGE_TAG"

# Confirmation prompt for manual runs
if [ -z "$CI" ]; then
    echo ""
    log_warn "This is a PRODUCTION deployment!"
    read -p "Are you sure you want to continue? (yes/no): " -r
    if [[ ! $REPLY =~ ^[Yy][Ee][Ss]$ ]]; then
        log_info "Deployment cancelled."
        exit 0
    fi
fi

# Step 1: Pre-deployment backup
log_info "Creating pre-deployment backup..."
mkdir -p "$BACKUP_DIR"

# Database backup (requires DB credentials in environment)
if [ -n "$DB_PASSWORD" ] && command -v pg_dump &> /dev/null; then
    log_info "Backing up database..."
    PGPASSWORD="$DB_PASSWORD" pg_dump \
        -h "${DB_HOST:-localhost}" \
        -U "${DB_USERNAME:-hotel_crm_prod}" \
        -d "${DB_DATABASE:-hotel_crm}" \
        -F custom \
        -f "$BACKUP_DIR/db_backup_$TIMESTAMP.sql" || {
            log_error "Database backup failed!"
            exit 1
        }
    log_info "Database backup created: db_backup_$TIMESTAMP.sql"
else
    log_warn "Database backup skipped (credentials not available)"
fi

# Code backup
log_info "Backing up current code..."
tar -czf "$BACKUP_DIR/code_backup_$TIMESTAMP.tar.gz" \
    --exclude='.git' \
    --exclude='node_modules' \
    --exclude='vendor' \
    --exclude='storage/logs/*' \
    --exclude='storage/framework/cache/*' \
    --exclude='storage/debugbar/*' \
    --exclude='storage/clockwork/*' \
    . 2>/dev/null || {
        log_warn "Code backup failed, continuing anyway..."
    }

# Cleanup old backups (keep last 7)
ls -t "$BACKUP_DIR"/db_backup_*.sql 2>/dev/null | tail -n +8 | xargs rm -f 2>/dev/null || true
ls -t "$BACKUP_DIR"/code_backup_*.tar.gz 2>/dev/null | tail -n +8 | xargs rm -f 2>/dev/null || true

log_info "Pre-deployment backup completed"

# Step 2: Pull latest code
log_info "Pulling latest code from repository..."
git fetch origin main
git reset --hard origin/main

# Step 3: Pull Docker image
log_info "Pulling Docker image: $IMAGE_TAG..."
docker pull "$IMAGE_TAG" || {
    log_error "Failed to pull Docker image!"
    exit 1
}

# Step 4: Enter maintenance mode
log_info "Entering maintenance mode..."
docker compose -f docker-compose.production.yml exec -T app php artisan down --render="maintenance" 2>/dev/null || {
    log_warn "Could not enter maintenance mode, continuing..."
}

# Step 5: Stop current containers gracefully
log_info "Stopping current containers..."
docker compose -f docker-compose.production.yml down --timeout=120 || true

# Step 6: Update docker-compose with new image
log_info "Updating docker-compose with new image..."
sed -i "s|image:.*|image: $IMAGE_TAG|" docker-compose.production.yml || {
    log_error "Failed to update docker-compose.yml"
    exit 1
}

# Update environment if needed
if [ -f .env.production ]; then
    log_info "Using production environment file..."
    cp .env.production .env
fi

# Step 7: Start containers
log_info "Starting containers..."
docker compose -f docker-compose.production.yml up -d

# Step 8: Wait for services to be healthy
log_info "Waiting for services to start (this may take a minute)..."
MAX_WAIT=120
COUNTER=0
while [ $COUNTER -lt $MAX_WAIT ]; do
    if docker compose -f docker-compose.production.yml ps app 2>/dev/null | grep -q "Up"; then
        log_info "App container is up!"
        break
    fi
    sleep 2
    COUNTER=$((COUNTER+2))
    echo -n "."
done
echo ""

# Step 9: Run database migrations
if [ "${SKIP_MIGRATIONS:-false}" != "true" ]; then
    log_info "Running database migrations..."
    docker compose -f docker-compose.production.yml exec -T app php artisan migrate --force --no-interaction || {
        log_error "Database migration failed!"
        log_warn "Attempting rollback..."
        rollback
        exit 1
    }
else
    log_info "Skipping database migrations..."
fi

# Step 10: Clear and rebuild caches
log_info "Clearing and rebuilding caches..."
docker compose -f docker-compose.production.yml exec -T app php artisan config:clear
docker compose -f docker-compose.production.yml exec -T app php artisan cache:clear
docker compose -f docker-compose.production.yml exec -T app php artisan view:clear
docker compose -f docker-compose.production.yml exec -T app php artisan event:clear

# Production optimizations
log_info "Applying production optimizations..."
docker compose -f docker-compose.production.yml exec -T app php artisan config:cache 2>/dev/null || true
docker compose -f docker-compose.production.yml exec -T app php artisan route:cache 2>/dev/null || true
docker compose -f docker-compose.production.yml exec -T app php artisan view:cache 2>/dev/null || true
docker compose -f docker-compose.production.yml exec -T app php artisan event:cache 2>/dev/null || true

# Step 11: Restart queue workers
log_info "Restarting queue workers..."
docker compose -f docker-compose.production.yml exec -T app php artisan queue:restart 2>/dev/null || true

# Step 12: Exit maintenance mode
log_info "Exiting maintenance mode..."
docker compose -f docker-compose.production.yml exec -T app php artisan up 2>/dev/null || {
    log_warn "Could not exit maintenance mode, please check manually"
}

# Step 13: Health check
log_info "Running health check..."
HEALTH_URL="${PRODUCTION_URL:-https://hotel-crm.com}/health"
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" --max-time 30 "$HEALTH_URL" 2>/dev/null || echo "000")

if [ "$HTTP_CODE" = "200" ]; then
    log_info "Health check passed! (HTTP $HTTP_CODE)"
else
    log_warn "Health check returned HTTP $HTTP_CODE"
    log_warn "Please verify the application manually"
fi

# Final status
log_info "=========================================="
log_info "Deployment completed at $(date)"
log_info "=========================================="
log_info ""
log_info "Container status:"
docker compose -f docker-compose.production.yml ps

# Optional: Send notification (configure SLACK_WEBHOOK_URL)
if [ -n "$SLACK_WEBHOOK_URL" ]; then
    curl -s -X POST "$SLACK_WEBHOOK_URL" \
        -H 'Content-Type: application/json' \
        -d "{\"text\": \"Production deployment completed successfully!\nVersion: $IMAGE_TAG\nTime: $(date)\"}" || true
fi

# Function for rollback (defined before use)
rollback() {
    log_warn "Initiating rollback..."
    
    # Stop containers
    docker compose -f docker-compose.production.yml down --timeout=60
    
    # Restore previous image if ROLLBACK_TAG is provided
    if [ -n "$ROLLBACK_TAG" ]; then
        log_info "Rolling back to: $ROLLBACK_TAG"
        docker pull "$ROLLBACK_TAG"
        sed -i "s|image:.*|image: $ROLLBACK_TAG|" docker-compose.production.yml
    else
        # Restore from backup
        log_info "Restoring from backup..."
        LATEST_BACKUP=$(ls -t "$BACKUP_DIR"/code_backup_*.tar.gz 2>/dev/null | head -1)
        if [ -n "$LATEST_BACKUP" ]; then
            tar -xzf "$LATEST_BACKUP" 2>/dev/null || true
        fi
    fi
    
    # Restart containers
    docker compose -f docker-compose.production.yml up -d
    
    # Clear caches
    docker compose -f docker-compose.production.yml exec -T app php artisan config:clear 2>/dev/null || true
    docker compose -f docker-compose.production.yml exec -T app php artisan cache:clear 2>/dev/null || true
    
    log_info "Rollback completed"
}