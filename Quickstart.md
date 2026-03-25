## Quickstart Guide

### Prerequisites

- PHP 8.2+ with extensions: pdo_pgsql, json, ctype, iconv
- Composer 2.x
- PostgreSQL 15 (or Docker)
- OpenSSL
- Git

---

### Option A: Docker Setup (Recommended)

#### Step 1: Clone and Navigate
```bash
git clone https://github.com/rayen03/MiniProjet2A-EventReservation.git
cd MiniProjet2A-EventReservation
```

#### Step 2: Create Environment File
```bash
cp .env .env.local
```

Edit `.env.local` with secure values:
```env
APP_ENV=dev
APP_SECRET=your_random_32_char_secret_here
APP_DOMAIN=localhost

DATABASE_URL="postgresql://app:your_db_password@db:5432/app?serverVersion=15&charset=utf8"

JWT_PASSPHRASE=your_secure_jwt_passphrase
JWT_TOKEN_TTL=3600

WEBAUTHN_RP_NAME="Event Reservation"
CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'

DB_USER=app
DB_PASSWORD=your_db_password
DB_NAME=app
```

#### Step 3: Generate JWT Keys (if not present)
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
# Enter passphrase matching JWT_PASSPHRASE in .env.local
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
chmod 600 config/jwt/*.pem
```

#### Step 4: Generate SSL Certificates (if not present)
```bash
mkdir -p docker/ssl
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/ssl/key.pem \
  -out docker/ssl/cert.pem \
  -subj "//CN=localhost"
```

#### Step 5: Start Docker Containers
```bash
docker-compose up -d --build
```

#### Step 6: Install Dependencies
```bash
docker-compose exec php composer install
```

#### Step 7: Create Database Schema
```bash
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

If no migrations exist yet:
```bash
docker-compose exec php bin/console make:migration
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

#### Step 8: Verify Installation
```bash
# Check container status
docker-compose ps

# Check Symfony console
docker-compose exec php bin/console about

# Test API endpoint
curl -k https://localhost/api/auth/login/options -X POST
```

#### Step 9: Access Application
- API: https://localhost/api
- Database: localhost:5432 (if exposed)

---

### Option B: Native Setup (Without Docker)

#### Step 1: Clone and Install
```bash
git clone https://github.com/your-org/MiniProjet2A-EventReservation.git
cd MiniProjet2A-EventReservation
composer install
```

#### Step 2: Configure Environment
```bash
cp .env .env.local
```

Edit `.env.local`:
```env
DATABASE_URL="postgresql://username:password@127.0.0.1:5432/event_reservation?serverVersion=15"
APP_DOMAIN=localhost
JWT_PASSPHRASE=your_passphrase
CORS_ALLOW_ORIGIN='^https?://(localhost|127\.0\.0\.1)(:[0-9]+)?$'
```

#### Step 3: Generate JWT Keys
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
chmod 600 config/jwt/*.pem
```

#### Step 4: Create Database
```bash
# Create PostgreSQL database
createdb event_reservation

# Run migrations
php bin/console doctrine:migrations:migrate --no-interaction
```

#### Step 5: Start Development Server
```bash
symfony server:start --allow-http
# OR
php -S localhost:8000 -t public
```

#### Step 6: Test
```bash
curl http://localhost:8000/api/auth/login/options -X POST
```

---

### Verification Checklist

After setup, verify these work:

| Test | Command | Expected |
|------|---------|----------|
| Container health | `docker-compose ps` | All services "Up" |
| Symfony console | `bin/console about` | Shows Symfony 7.x info |
| Database connection | `bin/console doctrine:schema:validate` | OK or schema sync needed |
| JWT keys | `bin/console lexik:jwt:check-config` | Keys valid |
| Register options | `POST /api/auth/register/options` with `{"email":"test@test.com"}` | 200 with challenge |
| Protected route | `GET /api/events` without token | 401 Unauthorized |

---

## Part 3: Fixes Required Before Launch

### Files to Modify

| File | Changes |
|------|---------|
| `.env` | Add `CORS_ALLOW_ORIGIN` variable |
| `config/packages/security.yaml` | Fix firewall pattern to `^/api/auth/(register\|login)/` |
| `src/Controller/AuthController.php` | Add rate limiting injection and checks |
| `src/Controller/AdminController.php` | Replace bare Exception catch with date validation |
| `src/Exception/AuthenticationException.php` | CREATE - parent class |
| `src/Exception/DomainException.php` | Already created |
| `src/Exception/ChallengeNotFoundException.php` | Extend AuthenticationException |
| `src/Exception/InvalidCredentialException.php` | Extend AuthenticationException |
| `src/Exception/EventFullException.php` | Extend DomainException |
| `src/Exception/DuplicateReservationException.php` | Extend DomainException |
| `config/packages/lexik_jwt_authentication.yaml` | Add `algorithm: RS256` |

### Git Commits Plan

1. `fix: security firewall pattern`
2. `fix: add cors env variable`
3. `fix: exception hierarchy`
4. `fix: rate limiting auth`
5. `fix: admin date validation`
6. `fix: jwt configuration`
7. `feat: add migrations`

---

## Part 4: API Testing Examples

### Register New User
```bash
# Step 1: Get registration options
curl -X POST https://localhost/api/auth/register/options \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "displayName": "Test User"}' \
  -k

# Step 2: Use browser WebAuthn API to create credential
# Step 3: POST credential to /api/auth/register/verify
```

### Login
```bash
# Step 1: Get login options
curl -X POST https://localhost/api/auth/login/options \
  -H "Content-Type: application/json" \
  -k

# Step 2: Use browser WebAuthn API to get assertion
# Step 3: POST assertion to /api/auth/login/verify
```

### Authenticated Request
```bash
curl -X GET https://localhost/api/events \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -k
```

---

## Summary

**Status:** Application requires 7 fixes before production-ready.

**Estimated Fix Time:** 30-45 minutes

**What Works Now:** All core functionality is implemented. After fixes, the application will be fully functional for:
- Passwordless authentication with WebAuthn/Passkeys
- JWT-based API authentication with refresh tokens
- Event listing and management
- Reservation creation and tracking
- Admin CRUD operations
