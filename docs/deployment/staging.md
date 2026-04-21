# Staging Deployment Guide

This document describes the staging deployment process for Hotel CRM.

## Overview

Staging environment is automatically deployed when code is pushed to the `main` branch. It serves as a pre-production environment for testing and validation.

## Environment Details

| Property | Value |
|----------|-------|
| URL | `https://staging.hotel-crm.com` |
| Branch | `main` |
| Database | PostgreSQL 15 |
| Cache | Redis 7 |
| Search | Elasticsearch 8.11 |
| Broadcast | Laravel Reverb |

## Prerequisites

### Server Requirements

- Ubuntu 20.04+ or similar Linux distribution
- Docker 24.0+ and Docker Compose v2
- 2GB+ RAM
- 20GB+ disk space
- SSH access with sudo privileges

### Required Services

- PostgreSQL 15 (can run in Docker)
- Redis 7 (can run in Docker)
- Elasticsearch 8 (optional, for search)
- Domain with DNS configured

## Server Setup

### 1. Install Docker

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# Install Docker Compose
sudo apt install docker-compose-plugin

# Add user to docker group
sudo usermod -aG docker $USER
```

### 2. Create Application Directory

```bash
# Create directory
sudo mkdir -p /var/www/hotel-crm
sudo chown -R $USER:$USER /var/www/hotel-crm

# Create backup directory
sudo mkdir -p /var/backups/hotel-crm
sudo chown -R $USER:$USER /var/backups/hotel-crm
```

### 3. Create Docker Compose File

Create `/var/www/hotel-crm/docker-compose.staging.yml`:

```yaml
version: '3.8'

services:
  app:
    image: ghcr.io/your-org/hotel-crm:staging
    container_name: hotel-crm-staging-app
    restart: unless-stopped
    environment:
      - APP_ENV=staging
      - APP_DEBUG=true
      - APP_URL=https://staging.hotel-crm.com
      - DB_CONNECTION=pgsql
      - DB_HOST=db
      - DB_PORT=5432
      - DB_DATABASE=hotel_crm_staging
      - DB_USERNAME=hotel_crm
      - DB_PASSWORD=${DB_PASSWORD}
      - REDIS_HOST=redis
      - REDIS_PASSWORD=${REDIS_PASSWORD}
      - CACHE_DRIVER=redis
      - SESSION_DRIVER=redis
      - QUEUE_CONNECTION=redis
      - BROADCAST_CONNECTION=reverb
    volumes:
      - ./storage:/var/www/storage
      - ./bootstrap/cache:/var/www/bootstrap/cache
    depends_on:
      - db
      - redis
    networks:
      - hotel-crm-staging

  nginx:
    image: nginx:1.25-alpine
    container_name: hotel-crm-staging-nginx
    restart: unless-stopped
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./docker/nginx/nginx.conf:/etc/nginx/nginx.conf:ro
      - ./storage/logs:/var/log/nginx
      - ./ssl:/etc/nginx/ssl:ro
    depends_on:
      - app
    networks:
      - hotel-crm-staging

  db:
    image: postgres:15-alpine
    container_name: hotel-crm-staging-db
    restart: unless-stopped
    environment:
      - POSTGRES_DB=hotel_crm_staging
      - POSTGRES_USER=hotel_crm
      - POSTGRES_PASSWORD=${DB_PASSWORD}
    volumes:
      - postgres_staging_data:/var/lib/postgresql/data
    networks:
      - hotel-crm-staging

  redis:
    image: redis:7-alpine
    container_name: hotel-crm-staging-redis
    restart: unless-stopped
    command: redis-server --appendonly yes --requirepass ${REDIS_PASSWORD}
    volumes:
      - redis_staging_data:/data
    networks:
      - hotel-crm-staging

  queue:
    image: ghcr.io/your-org/hotel-crm:staging
    container_name: hotel-crm-staging-queue
    restart: unless-stopped
    command: php artisan queue:work --sleep=3 --tries=3 --max-time=3600
    environment:
      - APP_ENV=staging
      - DB_CONNECTION=pgsql
      - DB_HOST=db
      - REDIS_HOST=redis
      - REDIS_PASSWORD=${REDIS_PASSWORD}
      - QUEUE_CONNECTION=redis
    volumes:
      - ./storage:/var/www/storage
    depends_on:
      - db
      - redis
    networks:
      - hotel-crm-staging

  scheduler:
    image: ghcr.io/your-org/hotel-crm:staging
    container_name: hotel-crm-staging-scheduler
    restart: unless-stopped
    command: >
      sh -c "echo '* * * * * php /var/www/artisan schedule:run >> /dev/null 2>&1' >> /etc/crontabs/root && cron -f"
    environment:
      - APP_ENV=staging
      - DB_CONNECTION=pgsql
      - DB_HOST=db
      - REDIS_HOST=redis
    volumes:
      - ./storage:/var/www/storage
    depends_on:
      - db
      - redis
    networks:
      - hotel-crm-staging

networks:
  hotel-crm-staging:
    driver: bridge

volumes:
  postgres_staging_data:
  redis_staging_data:
```

### 4. Configure Environment

Create `.env` file in `/var/www/hotel-crm/`:

```bash
DB_PASSWORD=your_secure_db_password
REDIS_PASSWORD=your_secure_redis_password
```

### 5. Setup SSL (Let's Encrypt)

```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Generate certificate
sudo certbot --nginx -d staging.hotel-crm.com --non-interactive --agree-tos -m admin@hotel-crm.com

# Auto-renewal (should be automatic, but verify)
sudo certbot renew --dry-run
```

## GitHub Actions Setup

### Required Secrets

In your GitHub repository, add these secrets:

| Secret | Description |
|--------|-------------|
| `STAGING_SERVER_HOST` | Staging server IP or hostname |
| `STAGING_SERVER_USER` | SSH username |
| `STAGING_SSH_PRIVATE_KEY` | Private SSH key |
| `STAGING_URL` | `https://staging.hotel-crm.com` |

### SSH Key Setup

```bash
# On your local machine
ssh-keygen -t ed25519 -C "github-actions-staging"

# Copy public key to staging server
ssh-copy-id -i ~/.ssh/id_ed25519.pub user@staging-server

# Add private key to GitHub Secrets as STAGING_SSH_PRIVATE_KEY
cat ~/.ssh/id_ed25519
```

## Initial Deployment

### Manual First-Time Setup

```bash
# SSH to staging server
ssh user@staging-server

# Navigate to application directory
cd /var/www/hotel-crm

# Clone repository (first time only)
git clone git@github.com:your-org/hotel-crm.git .

# Create docker-compose.staging.yml
# (paste content from section above)

# Create .env file
cat > .env << 'EOF'
DB_PASSWORD=your_secure_password
REDIS_PASSWORD=your_secure_password
EOF

# Pull Docker image
docker compose -f docker-compose.staging.yml pull

# Start containers
docker compose -f docker-compose.staging.yml up -d

# Run migrations
docker compose -f docker-compose.staging.yml exec -T app php artisan migrate --force

# Clear caches
docker compose -f docker-compose.staging.yml exec -T app php artisan config:clear
docker compose -f docker-compose.staging.yml exec -T app php artisan cache:clear
```

## Deployment via CI/CD

### Automatic Deployment Flow

1. Push code to `main` branch
2. CI pipeline runs (lint + tests)
3. Docker image is built and pushed to GHCR.io
4. GitHub Actions SSH to staging server
5. Server pulls new image
6. Runs database migrations
7. Restarts services
8. Smoke tests are executed
9. Notification sent to Slack (if configured)

### Manual Deployment via GitHub

1. Go to GitHub Actions tab
2. Select "Deploy to Staging" workflow
3. Click "Run workflow"
4. Select `main` branch
5. Optionally skip migrations or tests
6. Click "Run workflow"

## Verification

### Check Deployment Status

```bash
# SSH to server
ssh user@staging-server
cd /var/www/hotel-crm

# Check container status
docker compose -f docker-compose.staging.yml ps

# Check logs
docker compose -f docker-compose.staging.yml logs --tail=50 app

# Run health check
curl https://staging.hotel-crm.com/health
```

### Test Features

- [ ] Homepage loads correctly
- [ ] Login/Authentication works
- [ ] API endpoints respond
- [ ] Database connections work
- [ ] Queue jobs are processed
- [ ] Scheduled tasks run

## Rollback

### From GitHub Actions

1. Go to Actions > Deploy to Staging
2. Find the last working deployment
3. Click on it to view details
4. Click "Re-run all jobs"

### Manual Rollback

```bash
# SSH to server
ssh user@staging-server
cd /var/www/hotel-crm

# Stop current containers
docker compose -f docker-compose.staging.yml down

# Edit docker-compose.staging.yml and change image tag to previous version

# Start containers with previous version
docker compose -f docker-compose.staging.yml up -d

# Clear caches
docker compose -f docker-compose.staging.yml exec -T app php artisan config:clear
```

## Monitoring

### Logs

```bash
# All logs
docker compose -f docker-compose.staging.yml logs -f

# Specific service
docker compose -f docker-compose.staging.yml logs -f app
docker compose -f docker-compose.staging.yml logs -f nginx
docker compose -f docker-compose.staging.yml logs -f queue
```

### Resource Usage

```bash
# Check resource usage
docker stats

# Check disk usage
docker system df
```

## Troubleshooting

### Container won't start

```bash
# Check logs
docker compose -f docker-compose.staging.yml logs app

# Common issues:
# - Missing .env file
# - Database connection failure
# - Port already in use
```

### Database migration fails

```bash
# Check migration status
docker compose -f docker-compose.staging.yml exec app php artisan migrate:status

# Rollback if needed
docker compose -f docker-compose.staging.yml exec app php artisan migrate:rollback

# Re-run migrations
docker compose -f docker-compose.staging.yml exec app php artisan migrate --force
```

### SSL Certificate Issues

```bash
# Check certificate
openssl s_client -connect staging.hotel-crm.com:443 -servername staging.hotel-crm.com

# Renew certificate
sudo certbot --nginx -d staging.hotel-crm.com --non-interactive --agree-tos -m admin@hotel-crm.com
```

## Maintenance

### Update Dependencies

```bash
# SSH to server
ssh user@staging-server
cd /var/www/hotel-crm

# Pull latest code
git pull origin main

# Rebuild images
docker compose -f docker-compose.staging.yml build

# Restart containers
docker compose -f docker-compose.staging.yml up -d --force-recreate

# Clear caches
docker compose -f docker-compose.staging.yml exec -T app php artisan config:clear
```

### Database Backup

```bash
# Create backup
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
docker compose -f docker-compose.staging.yml exec -T db pg_dump -U hotel_crm hotel_crm_staging > /var/backups/hotel-crm/db_backup_$TIMESTAMP.sql

# Restore from backup
cat /var/backups/hotel-crm/db_backup_20240101_120000.sql | docker compose -f docker-compose.staging.yml exec -T db psql -U hotel_crm hotel_crm_staging