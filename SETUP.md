# First-Time Setup for Event Reservation System

## Quick Start (Copy & Paste)

### 1. Generate JWT Keys (one-time)
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
# When prompted for passphrase, enter: admin
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
chmod 600 config/jwt/*.pem
```

### 2. Generate SSL Certificates (one-time)
```bash
mkdir -p docker/ssl
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/ssl/key.pem \
  -out docker/ssl/cert.pem \
  -subj "//CN=localhost"
```

### 3. Fix Security Configuration
```bash
# Remove the problematic JwtCookieAuthenticator reference
# Edit config/packages/security.yaml and change lines 38-45 from:
#
#    main:
#        lazy: true
#        provider: app_user_provider
#        custom_authenticators:
#            - App\Security\JwtCookieAuthenticator
#        logout:
#            path: app_logout
#            target: app_home
#
# To:
#
#    main:
#        lazy: true
#        provider: app_user_provider
#        logout:
#            path: app_logout
#            target: app_home
```

**OR** use this command:
```bash
# Remove the problematic lines
sed -i '41,42d' config/packages/security.yaml
```

### 4. Start Docker Containers
```bash
docker-compose up -d --build
```

### 5. Install Dependencies
```bash
docker-compose exec php composer install
```

### 6. Setup Directories
```bash
docker-compose exec php php setup_dirs.php
```

### 7. Run Database Migrations
```bash
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

### 8. Clear Cache
```bash
docker-compose exec php bin/console cache:clear
```

### 9. (Optional) Seed Demo Data
```bash
docker-compose exec php bin/console seed:demo
```

## Verify Installation
```bash
# Check containers are running
docker-compose ps

# Should show: event_php, event_db, event_nginx all running

# Test API
curl -k -X POST https://localhost/api/auth/login/options

# Visit in browser: https://localhost/
```

## Environment
The `.env` file has defaults configured:
- **Database**: PostgreSQL with user `app` / password `admin`
- **JWT Passphrase**: `admin`
- **App Domain**: `localhost`

## Useful Commands

```bash
# View logs
docker-compose logs -f

# Enter PHP container shell
docker-compose exec php bash

# Run console commands
docker-compose exec php bin/console <command>

# Stop containers
docker-compose down

# Clear all data (warning: destructive)
docker-compose down -v
```

## Troubleshooting

### Error: "detected dubious ownership in repository"
This is a Docker/Git warning. Ignore it - composer will work fine.

### Error: "non-existent service JwtCookieAuthenticator"
Make sure you completed **Step 3** - Fix Security Configuration.

### Database connection failed
```bash
docker-compose down -v
docker-compose up -d --build
# Then run steps 5-8 again
```
# 1. Create directories and security files
php bin/console app:setup-twig

# 2. Generate all Twig templates
php bin/console app:generate-templates

# 3. Clear cache
php bin/console cache:clear

# 4. After verification, remove React frontend
rm -rf frontend/