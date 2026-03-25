# Event Reservation Web Application

A modern event reservation system built with Symfony 7, featuring passwordless authentication via WebAuthn/Passkeys.

## Tech Stack

- **Framework**: Symfony 7.x
- **Database**: PostgreSQL 15
- **Authentication**:
  - WebAuthn/Passkeys (web-auth/webauthn-symfony-bundle)
  - JWT Access Tokens (lexik/jwt-authentication-bundle)
  - Refresh Tokens (gesdinet/jwt-refresh-token-bundle)
- **API**: RESTful JSON API with CORS support (nelmio/cors-bundle)
- **Containerization**: Docker with PHP-FPM, Nginx, PostgreSQL

## Requirements

- PHP 8.2+
- Composer 2.x
- Docker and Docker Compose (for containerized setup)
- PostgreSQL 15 (for native setup)
- OpenSSL (for JWT key generation)

## Local Setup

### Using Docker (Recommended)

1. Clone the repository:
```bash
git clone https://github.com/your-org/MiniProjet2A-EventReservation.git
cd MiniProjet2A-EventReservation
```

2. Copy the environment file and configure:
```bash
cp .env .env.local
```

3. Generate JWT keys:
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
chmod 600 config/jwt/private.pem config/jwt/public.pem
```

4. Generate SSL certificates for local HTTPS:
```bash
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/ssl/key.pem \
  -out docker/ssl/cert.pem \
  -subj "//CN=localhost"
```

5. Start the containers:
```bash
docker-compose up -d
```

6. Install dependencies and run migrations:
```bash
docker-compose exec php composer install
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

7. Access the application at https://localhost

### Native Setup

1. Clone and install dependencies:
```bash
git clone https://github.com/your-org/MiniProjet2A-EventReservation.git
cd MiniProjet2A-EventReservation
composer install
```

2. Configure your database in `.env.local`:
```
DATABASE_URL="postgresql://user:password@127.0.0.1:5432/event_reservation?serverVersion=15&charset=utf8"
```

3. Generate JWT keys (see step 3 above)

4. Run migrations:
```bash
bin/console doctrine:migrations:migrate
```

5. Start the development server:
```bash
symfony server:start
```

## JWT Key Generation Commands

```bash
# Generate private key with passphrase
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096

# Extract public key from private key
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout

# Set proper permissions
chmod 600 config/jwt/private.pem config/jwt/public.pem
```

## Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_ENV` | Application environment (`dev`, `prod`, `test`) | `dev` |
| `APP_SECRET` | Application secret for security | - |
| `APP_DOMAIN` | Domain for WebAuthn RP ID | `localhost` |
| `DATABASE_URL` | PostgreSQL connection string | - |
| `JWT_SECRET_KEY` | Path to JWT private key | `config/jwt/private.pem` |
| `JWT_PUBLIC_KEY` | Path to JWT public key | `config/jwt/public.pem` |
| `JWT_PASSPHRASE` | Passphrase for JWT private key | - |
| `JWT_TOKEN_TTL` | JWT access token TTL in seconds | `3600` |
| `WEBAUTHN_RP_NAME` | Human-readable name for WebAuthn | `Event Reservation` |
| `DB_USER` | PostgreSQL username (Docker) | `app` |
| `DB_PASSWORD` | PostgreSQL password (Docker) | - |
| `DB_NAME` | PostgreSQL database name (Docker) | `app` |

## API Endpoints

### Authentication (Public)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register/options` | Get WebAuthn registration options |
| POST | `/api/auth/register/verify` | Verify registration and get tokens |
| POST | `/api/auth/login/options` | Get WebAuthn login options |
| POST | `/api/auth/login/verify` | Verify login and get tokens |
| POST | `/api/token/refresh` | Refresh access token |

### User Endpoints (Requires JWT)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/auth/me` | Get current user info |
| GET | `/api/events` | List all events |
| GET | `/api/events/{id}` | Get event details |
| POST | `/api/reservations` | Create a reservation |
| GET | `/api/reservations` | List user's reservations |

### Admin Endpoints (Requires ROLE_ADMIN)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/admin/events` | List all events |
| POST | `/api/admin/events` | Create an event |
| PUT | `/api/admin/events/{id}` | Update an event |
| DELETE | `/api/admin/events/{id}` | Delete an event |
| GET | `/api/admin/events/{id}/reservations` | Get event reservations |

## Running Tests

```bash
# Using Docker
docker-compose exec php bin/phpunit

# Native
bin/phpunit
```

## Team

- Rayen Hassen - FIA2-GL


