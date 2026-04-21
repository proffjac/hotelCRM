# Production Deployment Guide

This document describes the production deployment process for Hotel CRM.

## Overview

Production environment is deployed when a GitHub Release is created. It uses zero-downtime deployment strategy with automatic backups and health checks.

## Environment Details

| Property | Value |
|----------|-------|
| URL | `https://hotel-crm.com` |
| Trigger | GitHub Release |
| Database | PostgreSQL 15 (dedicated) |
| Cache | Redis 7 (dedicated) |
| Search | Elasticsearch 8.11 |
| Broadcast | Laravel Reverb (SSL) |
| Backup | Daily automatic |

## Critical Considerations

### Before Deploying to Production

1. **All features must be tested on staging first**
2. **Database migrations must be backward compatible**
3. **Rollback plan must be ready**
4. **Maintenance window scheduled if needed**
5. **Team notified of deployment**

### Zero-Downtime Deployment

The deployment uses the following strategy:
1. Enter maintenance mode
2. Create database backup
3. Pull new Docker image
4. Run migrations
5. Restart services
6. Exit maintenance mode
7. Verify health

## Server Requirements

### Minimum Specifications

| Resource | Minimum | Recommended |
|----------|---------|-------------|
| CPU | 2 cores | 4 cores |
| RAM | 4 GB | 8 GB |
| Disk | 40 GB | 100 GB SSD |
| OS | Ubuntu 20.04 | Ubuntu 22.04 |

### Software Requirements

- Docker 24.0+
- Docker Compose v2
- PostgreSQL 15 (can be external)
- Redis 7 (can be external)
- SSL certificates (Let's Encrypt or commercial)

## Server Setup

### 1. Initial Server Configuration

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# Install Docker Compose
sudo apt install docker-compose-plugin

# Create docker group and add user
sudo groupadd docker
sudo usermod -aG docker $USER
newgrp docker

# Configure firewall
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```

### 2. Create Application Directory Structure

```bash
# Create directories
sudo mkdir -p /var/www/hotel-crm
sudo mkdir -p /var/backups/hotel-crm
sudo mkdir -p /var/log/hotel-crm

# Set permissions
sudo chown -R $USER:$USER /var/www/hotel-crm
sudo chown -R $USER:$USER /var/backups/hotel-crm
sudo chown -R $USER:$USER /var/log/hotel-crm

# Create SSL directory
sudo mkdir -p /etc/nginx/ssl
```

### 3. Production Docker Compose

Create `/var/www/hotel-crm/docker-compose.production.yml`:

```yaml
version: '3.8'

services:
  app:
    image: ${IMAGE_TAG:-ghcr.io/your-org/hotel-crm:production}
    container_name: hotel-crm-prod-app
    restart: always
    environment:
      - APP_ENV=production
      - APP_DEBUG=false
      - APP_URL=https://hotel-crm.com
      - DB_CONNECTION=pgsql
      - DB_HOST=${DB_HOST}
      - DB_PORT=${DB_PORT:-5432}
      - DB_DATABASE=${DB_DATABASE}
      - DB_USERNAME=${DB_USERNAME}
      - DB_PASSWORD=${DB_PASSWORD}
      - REDIS_HOST=${REDIS_HOST}
      - REDIS_PASSWORD=${REDIS_PASSWORD}
      - REDIS_PORT=${REDIS_PORT:-6379}
      - CACHE_DRIVER=redis
      - SESSION_DRIVER=redis
      - QUEUE_CONNECTION=redis
      - BROADCAST_CONNECTION=reverb
      - LOG_CHANNEL=daily
      - LOG_LEVEL=error
    volumes:
      - hotel_crm_storage:/var/www/storage
      - hotel_crm_cache:/var/www/bootstrap/cache
    healthcheck:
      test: ["CMD-SHELL", "pgrep -f 'php-fpm: master' > /dev/null || exit 1"]
      interval: 30s
      timeout: 10s
      retries: 3
    depends_on:
      db:
        condition: service_healthy
      redis:
        condition: service_healthy
    networks:
      - hotel-crm-prod
    deploy:
      resources:
        limits:
          memory: 1G
        reservations:
          memory: 512M

  nginx:
    image: nginx:1.25-alpine
    container_name: hotel-crm-prod-nginx
    restart: always
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./docker/nginx/nginx.conf:/etc/nginx/nginx.conf:ro
      - ./docker/nginx/production.conf:/etc/nginx/conf.d/production.conf:ro
      - hotel_crm_storage:/var/www/storage:ro
      - hotel_crm_logs:/var/log/nginx:rw
      - ./ssl:/etc/nginx/ssl:ro
    depends_on:
      - app
    networks:
      - hotel-crm-prod
    healthcheck:
      test: ["CMD", "nginx", "-t"]
      interval: 30s
      timeout: 10s
      retries: 3

  queue:
    image: ${IMAGE_TAG:-ghcr.io/your-org/hotel-crm:production}
    container_name: hotel-crm-prod-queue
    restart: always
    command: php artisan queue:work --sleep=3 --tries=3 --max-time=3600 --queue=default,notifications,emails
    environment:
      - APP_ENV=production
      - DB_CONNECTION=pgsql
      - DB_HOST=${DB_HOST}
      - REDIS_HOST=${REDIS_HOST}
      - REDIS_PASSWORD=${REDIS_PASSWORD}
      - QUEUE_CONNECTION=redis
    volumes:
      - hotel_crm_storage:/var/www/storage
    depends_on:
      - db
      - redis
    networks:
      - hotel-crm-prod
    deploy:
      resources:
        limits:
          memory: 512M

  scheduler:
    image: ${IMAGE_TAG:-ghcr.io/your-org/hotel-crm:production}
    container_name: hotel-crm-prod-scheduler
    restart: always
    command: >
      sh -c "echo '* * * * * php /var/www/artisan schedule:run >> /dev/null 2>&1' >> /etc/crontabs/root && cron -f"
    environment:
      - APP_ENV=production
      - DB_CONNECTION=pgsql
      - DB_HOST=${DB_HOST}
      - REDIS_HOST=${REDIS_HOST}
    volumes:
      - hotel_crm_storage:/var/www/storage
    depends_on:
      - db
      - redis
    networks:
      - hotel-crm-prod

  reverb:
    image: ${IMAGE_TAG:-ghcr.io/your-org/hotel-crm:production}
    container_name: hotel-crm-prod-reverb
    restart: always
    command: php artisan reverb:start --host=0.0.0.0 --port=8080
    environment:
      - APP_ENV=production
      - REVERB_HOST=0.0.0.0
      - REVERB_PORT=8080
      - REVERB_SCHEME=wss
      - REVERB_APP_KEY=${REVERB_APP_KEY}
      - REVERB_APP_ID=${REVERB_APP_ID}
      - REVERB_APP_SECRET=${REVERB_APP_SECRET}
      - REVERB_SERVER=reverb
    ports:
      - "8080:8080"
    volumes:
      - hotel_crm_storage:/var/www/storage
    depends_on:
      - redis
    networks:
      - hotel-crm-prod
    healthcheck:
      test: ["CMD-SHELL", "pgrep -f 'reverb:start' > /dev/null || exit 1"]
      interval: 30s
      timeout: 10s
      retries: 3

networks:
  hotel-crm-prod:
    driver: bridge

volumes:
  hotel_crm_storage:
    driver: local
  hotel_crm_cache:
    driver: local
  hotel_crm_logs:
    driver: local
```

### 4. Environment Configuration

Create `/var/www/hotel-crm/.env.production`:

```bash
# Application
APP_ENV=production
APP_DEBUG=false
APP_URL=https://hotel-crm.com

# Database (External PostgreSQL recommended for production)
DB_CONNECTION=pgsql
DB_HOST=localhost
DB_PORT=5432
DB_DATABASE=hotel_crm
DB_USERNAME=hotel_crm_prod
DB_PASSWORD=your_secure_production_password

# Redis (External Redis recommended for production)
REDIS_HOST=localhost
REDIS_PORT=6379
REDIS_PASSWORD=your_secure_redis_password

# Reverb
REVERB_APP_KEY=your_reverb_app_key
REVERB_APP_ID=hotel-crm
REVERB_APP_SECRET=your_reverb_app_secret

# Image tag (set by deployment script)
IMAGE_TAG=
```

### 5. SSL Certificate Setup

```bash
# Install Certbot
sudo apt install -y certbot python3-certbot-nginx

# Generate certificate with DNS challenge or HTTP
sudo certbot --nginx -d hotel-crm.com -d www.hotel-crm.com \
    --non-interactive --agree-tos -m admin@hotel-crm.com \
    --keep-until-expiring

# Setup auto-renewal
sudo crontab -e
# Add: 0 0 * * * certbot renew --quiet
```

## GitHub Actions Setup

### Required Secrets

| Secret | Description |
|--------|-------------|
| `PRODUCTION_SERVER_HOST` | Production server hostname |
| `PRODUCTION_SERVER_USER` | SSH username |
| `PRODUCTION_SSH_PRIVATE_KEY` | Private SSH key |
| `PRODUCTION_URL` | `https://hotel-crm.com` |
| `DB_PASSWORD` | Database password |

### Generate SSH Key

```bash
# On local machine
ssh-keygen -t ed25519 -C "github-actions-production"

# Copy to production server
ssh-copy-id -i ~/.ssh/id_ed25519.pub user@production-server

# Add private key to GitHub Secrets
cat ~/.ssh/id_ed25519
```

## Creating a Release

### Steps to Create Production Release

1. **Update version in code** (if applicable)
   ```bash
   # Update composer.json version
   # Update CHANGELOG.md
   git add -A && git commit -m "Release v1.2.3"
   ```

2. **Push to main**
   ```bash
   git push origin main
   ```

3. **Create GitHub Release**
   - Go to repository > Releases
   - Click "Draft a new release"
   - Tag version: `v1.2.3`
   - Release title: "Release v1.2.3"
   - Description: List changes
   - Click "Publish release"

4. **Monitor Deployment**
   - Go to Actions tab
   - Watch "Deploy to Production" workflow
   - Verify health checks pass

### Manual Deployment via GitHub

1. Go to Actions > Deploy to Production
2. Click "Run workflow"
3. Enter version tag (e.g., `v1.2.3`)
4. Configure options (skip migrations, etc.)
5. Click "Run workflow"

## Post-Deployment Verification

### Automatic Health Checks

The deployment workflow runs these checks:
1. HTTP health endpoint: `GET /health`
2. API health endpoint: `GET /api/health`
3. Main page loads: HTTP 200
4. Database connection
5. Redis connection

### Manual Verification

```bash
# SSH to server
ssh user@production-server

# Check all containers
docker compose -f docker-compose.production.yml ps

# Check logs
docker compose -f docker-compose.production.yml logs --tail=100 app

# Test health endpoint
curl https://hotel-crm.com/health

# Test API
curl https://hotel-crm.com/api/health

# Check queue jobs
docker compose -f docker-compose.production.yml exec app php artisan queue:monitor
```

### Test Checklist

- [ ] Homepage loads with HTTP 200
- [ ] Login page accessible
- [ ] User can log in
- [ ] API endpoints respond correctly
- [ ] Database queries execute
- [ ] Caching works
- [ ] Queue jobs are processed
- [ ] Scheduled tasks run
- [ ] Reverb WebSocket connects
- [ ] No errors in logs

## Backup and Recovery

### Automatic Backups

The deployment script automatically:
1. Creates PostgreSQL backup before deployment
2. Keeps last 7 database backups
3. Creates code archive backup

### Manual Backup

```bash
# SSH to server
ssh user@production-server
cd /var/www/hotel-crm

# Create database backup
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
docker compose -f docker-compose.production.yml exec -T db \
    pg_dump -U hotel_crm_prod hotel_crm > /var/backups/hotel-crm/db_backup_$TIMESTAMP.sql

# Create full backup
tar -czf /var/backups/hotel-crm/full_backup_$TIMESTAMP.tar.gz \
    .env.production storage bootstrap/cache 2>/dev/null
```

### Recovery from Backup

```bash
# SSH to server
ssh user@production-server
cd /var/www/hotel-crm

# Stop containers
docker compose -f docker-compose.production.yml down

# Restore database
cat /var/backups/hotel-crm/db_backup_20240101_120000.sql | \
    docker compose -f docker-compose.production.yml exec -T db \
    psql -U hotel_crm_prod hotel_crm

# Start containers
docker compose -f docker-compose.production.yml up -d

# Clear caches
docker compose -f docker-compose.production.yml exec -T app php artisan config:clear
```

## Rollback

### Quick Rollback via GitHub

1. Go to Actions > Deploy to Production
2. Select last working deployment
3. Click "Re-run jobs"

### Manual Rollback

```bash
# SSH to server
ssh user@production-server
cd /var/www/hotel-crm

# Get previous image
docker images | grep hotel-crm
# Note the previous image tag

# Update IMAGE_TAG in .env.production
# or edit docker-compose.production.yml

# Pull previous image
docker pull ghcr.io/your-org/hotel-crm:v1.2.2

# Restart containers
docker compose -f docker-compose.production.yml down
docker compose -f docker-compose.production.yml up -d

# Clear caches
docker compose -f docker-compose.production.yml exec -T app php artisan config:clear
```

### Database Rollback

```bash
# Check current migration status
docker compose -f docker-compose.production.yml exec app php artisan migrate:status

# Rollback last migration
docker compose -f docker-compose.production.yml exec app php artisan migrate:rollback --step=1

# Or rollback to specific migration
docker compose -f docker-compose.production.yml exec app php artisan migrate:rollback --to=20240101000000
```

## Monitoring and Logging

### View Logs

```bash
# All services
docker compose -f docker-compose.production.yml logs -f

# Specific service
docker compose -f docker-compose.production.yml logs -f app
docker compose -f docker-compose.production.yml logs -f nginx
docker compose -f docker-compose.production.yml logs -f queue
docker compose -f docker-compose.production.yml logs -f reverb

# Last 100 lines
docker compose -f docker-compose.production.yml logs --tail=100 app
```

### Monitor Resources

```bash
# Container stats
docker stats

# Disk usage
docker system df

# Cleanup unused images
docker image prune -a
```

### Log Rotation

Logs are stored in named volumes and rotated by Docker. To configure log rotation:

```bash
# Edit /etc/docker/daemon.json
{
  "log-driver": "json-file",
  "log-opts": {
    "max-size": "10m",
    "max-file": "3"
  }
}

# Restart Docker
sudo systemctl restart docker
```

## Security Considerations

### Firewall

```bash
# Only allow HTTP, HTTPS, and SSH
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw delete allow 8080/tcp  # If Reverb is internal only
```

### Database Security

- Use external managed database if possible
- Enable SSL connections
- Use strong passwords
- Restrict database user permissions

### SSL/TLS

- Use TLS 1.2 or higher
- Enable HSTS
- Regular certificate renewal
- Consider using Cloudflare or similar CDN

## Troubleshooting

### Container Won't Start

```bash
# Check logs
docker compose -f docker-compose.production.yml logs app

# Common issues:
# - Missing environment variables
# - Database connection refused
# - Port already in use
# - Volume permissions
```

### High Memory Usage

```bash
# Check memory usage
docker stats

# Restart containers
docker compose -f docker-compose.production.yml restart

# Increase memory limits in docker-compose.production.yml
```

### Performance Issues

```bash
# Clear all caches
docker compose -f docker-compose.production.yml exec app php artisan optimize:clear

# Rebuild caches
docker compose -f docker-compose.production.yml exec app php artisan config:cache
docker compose -f docker-compose.production.yml exec app php artisan route:cache
docker compose -f docker-compose.production.yml exec app php artisan view:cache

# Check queue backlog
docker compose -f docker-compose.production.yml exec app php artisan queue:monitor
```

## Maintenance Mode

### Enable Maintenance Mode

```bash
docker compose -f docker-compose.production.yml exec app php artisan down
```

### Disable Maintenance Mode

```bash
docker compose -f docker-compose.production.yml exec app php artisan up
```

## Support

For issues:
1. Check logs: `docker compose logs`
2. Verify environment variables
3. Check disk space: `df -h`
4. Check memory: `free -h`
5. Check database connectivity