# Hotel CRM Deployment Guide

This directory contains deployment documentation for Hotel CRM system.

## Overview

Hotel CRM uses a containerized deployment approach with Docker and GitHub Actions for CI/CD.

## Deployment Environments

| Environment | Branch | Trigger | URL |
|------------|--------|---------|-----|
| Development | local | manual | localhost |
| Staging | main | push to main | staging.hotel-crm.com |
| Production | release tags | release published | hotel-crm.com |

## Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                        GitHub                               │
│  ┌─────────┐  ┌─────────┐  ┌─────────────┐  ┌─────────────┐ │
│  │   CI    │  │ Staging │  │ Production │  │ Build/Push  │ │
│  │ Pipeline│  │ Pipeline│  │   Pipeline  │  │   Workflow  │ │
│  └────┬────┘  └────┬────┘  └──────┬──────┘  └──────┬──────┘ │
└───────┼────────────┼──────────────┼───────────────┼────────┘
        │            │              │               │
        ▼            ▼              ▼               ▼
   ┌─────────┐  ┌─────────┐   ┌─────────┐   ┌─────────────┐
   │ GitHub  │  │ Staging │   │Production│   │   GHCR.io   │
   │ Packages│  │ Server  │   │  Server  │   │   Registry  │
   └─────────┘  └────┬────┘   └────┬────┘   └─────────────┘
                     │             │
                     ▼             ▼
              ┌─────────────────────────────┐
              │      Docker Compose         │
              │  ┌─────┐ ┌─────┐ ┌───────┐ │
              │  │ APP │ │ NGINX│ │ Queue │ │
              │  └─────┘ └─────┘ └───┬───┘ │
              │  ┌─────┐ ┌─────┐ ┌───┴───┐ │
              │  │ DB  │ │Redis│ │Reverb │ │
              │  └─────┘ └─────┘ └───────┘ │
              └─────────────────────────────┘
```

## Directory Structure

```
docs/deployment/
├── README.md           # This file
├── staging.md          # Staging deployment guide
├── production.md       # Production deployment guide
├── docker-compose.staging.yml.example
└── docker-compose.production.yml.example
```

## Quick Start

### Local Development

```bash
# Install dependencies
make install

# Start development environment
make dev

# Run tests
make test

# Run linting
make lint
```

### CI/CD Pipeline

The GitHub Actions workflows handle:

1. **CI Pipeline** (`.github/workflows/ci.yml`)
   - PHPStan/Pint linting
   - PHPUnit tests
   - Security audits
   - Docker build verification

2. **Staging Deployment** (`.github/workflows/staging.yml`)
   - Automatic on push to `main`
   - Docker image build and push
   - Database migrations
   - Smoke tests

3. **Production Deployment** (`.github/workflows/production.yml`)
   - Triggered on release
   - Pre-deployment backup
   - Zero-downtime deployment
   - Health checks

## Required Secrets

Configure these in GitHub repository Settings > Secrets:

### For Staging
- `STAGING_SERVER_HOST` - Staging server hostname
- `STAGING_SERVER_USER` - SSH username
- `STAGING_SSH_PRIVATE_KEY` - SSH private key
- `STAGING_URL` - Staging URL for tests

### For Production
- `PRODUCTION_SERVER_HOST` - Production server hostname
- `PRODUCTION_SERVER_USER` - SSH username
- `PRODUCTION_SSH_PRIVATE_KEY` - SSH private key
- `PRODUCTION_URL` - Production URL for health checks
- `DB_PASSWORD` - Database password

### Optional
- `SLACK_WEBHOOK_URL` - For deployment notifications

## Deployment Flow

### Staging Flow

```
1. Push to main branch
2. CI pipeline runs (lint + tests)
3. Build Docker image
4. Push to GHCR.io
5. SSH to staging server
6. Pull new image
7. Run database migrations
8. Restart services
9. Run smoke tests
10. Send notification
```

### Production Flow

```
1. Create GitHub Release
2. CI pipeline runs
3. Build Docker image with version tag
4. Pre-deployment database backup
5. Enter maintenance mode
6. Stop containers
7. Update docker-compose with new image
8. Start containers
9. Run migrations
10. Clear and rebuild caches
11. Exit maintenance mode
12. Health checks
13. Send notification
```

## Rollback Procedure

### From GitHub

1. Go to Actions > Deploy to Production
2. Select the previous successful deployment
3. Click "Re-run jobs"

### Manual SSH

```bash
# SSH to production server
ssh user@production-server

# Navigate to application
cd /var/www/hotel-crm

# Get previous image tag from backups
docker images | grep hotel-crm

# Update docker-compose with previous image
vim docker-compose.production.yml

# Restart services
docker compose -f docker-compose.production.yml up -d

# Clear caches
docker compose -f docker-compose.production.yml exec app php artisan config:clear
```

## Monitoring

### Health Check Endpoint

- Staging: `https://staging.hotel-crm.com/health`
- Production: `https://hotel-crm.com/health`

### Logs

```bash
# View all logs
make logs

# View specific service logs
make logs-app
make logs-nginx
make logs-queue
```

## Troubleshooting

### Container won't start

```bash
# Check container status
docker ps -a

# View logs
docker logs hotel-crm-app

# Rebuild without cache
make build-no-cache
```

### Database migration failed

```bash
# SSH to server
ssh user@staging-server

# Run migrations manually
docker compose exec app php artisan migrate:status
docker compose exec app php artisan migrate --force
```

### Performance issues

```bash
# Check resource usage
docker stats

# Clear all caches
docker compose exec app php artisan cache:clear config:clear view:clear route:clear

# Rebuild optimized caches
docker compose exec app php artisan config:cache route:cache view:cache
```

## Next Steps

- [Staging Deployment Guide](staging.md)
- [Production Deployment Guide](production.md)