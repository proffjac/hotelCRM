#!/bin/sh
set -e

echo "Starting Hotel CRM container..."

# Wait for database to be ready (if DB_HOST is set)
if [ -n "$DB_HOST" ] && [ "$DB_CONNECTION" = "pgsql" ]; then
    echo "Waiting for PostgreSQL at $DB_HOST..."
    timeout=60
    counter=0
    until pg_isready -h "$DB_HOST" -p "${DB_PORT:-5432}" -U "${DB_USERNAME:-hotel_crm}"; do
        counter=$((counter+1))
        if [ $counter -gt $timeout ]; then
            echo "WARNING: Database connection timeout, continuing anyway..."
            break
        fi
        echo "Database unavailable, sleeping... ($counter/$timeout)"
        sleep 1
    done
fi

# Wait for Redis to be ready (if REDIS_HOST is set)
if [ -n "$REDIS_HOST" ]; then
    echo "Waiting for Redis at $REDIS_HOST..."
    timeout=60
    counter=0
    until redis-cli -h "$REDIS_HOST" -p "${REDIS_PORT:-6379}" ping 2>/dev/null | grep -q PONG; do
        counter=$((counter+1))
        if [ $counter -gt $timeout ]; then
            echo "WARNING: Redis connection timeout, continuing anyway..."
            break
        fi
        echo "Redis unavailable, sleeping... ($counter/$timeout)"
        sleep 1
    done
fi

# Check if .env file exists
if [ ! -f /var/www/.env ]; then
    echo "WARNING: .env file not found, please mount your configuration"
fi

# Ensure storage directories exist and are writable
echo "Setting up storage directories..."
mkdir -p /var/www/storage/logs
mkdir -p /var/www/storage/framework/cache
mkdir -p /var/www/storage/framework/sessions
mkdir -p /var/www/storage/framework/views
mkdir -p /var/www/storage/app/public
mkdir -p /var/www/bootstrap/cache
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache 2>/dev/null || true
chmod -R 755 /var/www/storage /var/www/bootstrap/cache 2>/dev/null || true

# Run Laravel optimizations based on environment
if [ "$APP_ENV" = "production" ]; then
    echo "Running production optimizations..."
    
    # Clear all caches
    php /var/www/artisan config:clear
    php /var/www/artisan cache:clear
    
    # Optimize for production
    php /var/www/artisan config:cache || true
    php /var/www/artisan route:cache || true
    php /var/www/artisan view:cache || true
    
    # Warm up caches
    php /var/www/artisan about --only=Environment 2>/dev/null || true
fi

# If first run (no database), run migrations and seed
if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "Running database migrations..."
    php /var/www/artisan migrate --force
fi

if [ "$RUN_SEEDS" = "true" ]; then
    echo "Running database seeds..."
    php /var/www/artisan db:seed --force
fi

# If maintenance mode is enabled, run it
if [ "$MAINTENANCE_MODE" = "true" ]; then
    echo "Entering maintenance mode..."
    php /var/www/artisan down
fi

echo "Container startup complete. Running command: $@"

# Execute the passed command
exec "$@"