# Event Reservation - Quickstart Guide

A modern event reservation system with Symfony 7.2 backend, Twig templating, and WebAuthn/Passkey authentication.

---

## Prerequisites

- **Docker** (v20.10+) and **Docker Compose** (v2.0+)
- **Git**
- **OpenSSL** (for generating certificates and keys)

---

## Quick Setup (Docker)

### 1. Clone the Repository
```bash
git clone https://github.com/rayen03/MiniProjet2A-EventReservation.git
cd MiniProjet2A-EventReservation
```

### 2. Configure Environment
```bash
# Copy the example environment file
cp .env.example .env.local

# Or use the defaults in .env 
```

### 3. Generate JWT Keys
```bash
mkdir -p config/jwt

# Generate private key (use passphrase: admin or update JWT_PASSPHRASE in .env.local)
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096

# Extract public key
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout

# Set permissions
chmod 600 config/jwt/*.pem
```

### 4. Generate SSL Certificates
```bash
mkdir -p docker/ssl

# Generate self-signed certificate for local HTTPS
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/ssl/key.pem \
  -out docker/ssl/cert.pem \
  -subj "//CN=localhost"
```

### 5. Start the Application
```bash
# Build and start all services
docker-compose up -d --build

# Install PHP dependencies
docker-compose exec php composer install

# Setup templates and directories
docker-compose exec php php setup_dirs.php

# Run database migrations
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction

# Clear cache
docker-compose exec php bin/console cache:clear
```

### 6. Access the Application

| URL | Description |
|-----|-------------|
| https://localhost/ | Home page |
| https://localhost/events | Browse events |
| https://localhost/auth | Login/Register |
| https://localhost/api/ | Backend API |

> **Note:** Accept the self-signed certificate warning in your browser.

---

## Verify Installation

```bash
# Check container status
docker-compose ps

# Test API endpoint
curl -k -X POST https://localhost/api/auth/login/options

# Expected response:
# {"data":{"challenge":"...","timeout":60000,"rpId":"localhost","userVerification":"preferred"},"error":null}
```

---

## Environment Variables

### Required Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `DB_USER` | PostgreSQL username | `app` |
| `DB_PASSWORD` | PostgreSQL password | `admin` |
| `DB_NAME` | PostgreSQL database name | `app` |
| `JWT_PASSPHRASE` | Passphrase for JWT private key | `admin` |

### Optional Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_ENV` | Environment (dev/prod/test) | `dev` |
| `APP_SECRET` | Application secret key | (provided) |
| `APP_DOMAIN` | Domain for WebAuthn | `localhost` |
| `JWT_TOKEN_TTL` | JWT expiration in seconds | `3600` |
| `NGINX_HTTP_PORT` | HTTP port | `80` |
| `NGINX_HTTPS_PORT` | HTTPS port | `443` |
| `DB_PORT` | PostgreSQL port | `5432` |

---

## Web Routes

| URL | Description | Auth Required |
|-----|-------------|---------------|
| `/` | Home page with featured events | No |
| `/events` | Browse all events | No |
| `/events/{id}` | Event details & reservation form | No (reservation requires auth) |
| `/auth` | Login/Register with passkey | No |
| `/dashboard` | User's reservations | Yes |
| `/admin` | Admin panel | Yes (ROLE_ADMIN) |

---

## API Endpoints

### Authentication (Public)
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register/options` | Get WebAuthn registration options |
| POST | `/api/auth/register/verify` | Verify registration and get tokens |
| POST | `/api/auth/login/options` | Get WebAuthn login options |
| POST | `/api/auth/login/verify` | Verify login and get tokens |
| POST | `/api/token/refresh` | Refresh JWT token |

### Events & Reservations (Authenticated)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/events` | List all events |
| GET | `/api/events/{id}` | Get event details |
| GET | `/api/reservations` | List user's reservations |
| POST | `/api/reservations` | Create a reservation |
| DELETE | `/api/reservations/{id}` | Cancel a reservation |

### Admin (ROLE_ADMIN)
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/admin/events` | Create an event |
| PUT | `/api/admin/events/{id}` | Update an event |
| DELETE | `/api/admin/events/{id}` | Delete an event |
| GET | `/api/admin/events/{id}/reservations` | Get event reservations |

---

## Development

### Modifying Templates

Templates are in the `templates/` directory:
- `base.html.twig` - Main layout (includes all CSS)
- `home/index.html.twig` - Landing page
- `event/index.html.twig` - Events list
- `event/show.html.twig` - Event detail & reservation
- `event/_card.html.twig` - Reusable event card
- `auth/login.html.twig` - Login/register page
- `dashboard/index.html.twig` - User dashboard
- `admin/events.html.twig` - Admin event list
- `admin/reservations.html.twig` - Admin reservations

### Regenerating Templates

If you need to regenerate templates:
```bash
docker-compose exec php php setup_dirs.php
docker-compose exec php bin/console cache:clear
```

---

## Common Commands

```bash
# View logs
docker-compose logs -f

# Enter PHP container
docker-compose exec php bash

# Run Symfony console commands
docker-compose exec php bin/console <command>

# Run PHPUnit tests
docker-compose exec php bin/phpunit

# Stop all containers
docker-compose down

# Stop and remove volumes (DESTROYS DATA)
docker-compose down -v
```

---

## Troubleshooting

### Database Connection Failed
```bash
# Recreate containers and volumes
docker-compose down -v
docker-compose up -d --build
docker-compose exec php composer install
docker-compose exec php php setup_dirs.php
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

### JWT Token Invalid
Ensure JWT keys exist and passphrase matches:
```bash
ls -la config/jwt/
# Should show private.pem and public.pem

# Verify passphrase matches JWT_PASSPHRASE in .env or .env.local
```

### Permission Denied Errors
```bash
# Fix permissions on var/ directory
docker-compose exec php chmod -R 777 var/
```

### SSL Certificate Issues
```bash
# Regenerate SSL certificates
rm docker/ssl/*.pem
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/ssl/key.pem \
  -out docker/ssl/cert.pem \
  -subj "//CN=localhost"

# Restart nginx
docker-compose restart nginx
```

### Clear All Caches
```bash
docker-compose exec php bin/console cache:clear
docker-compose exec php bin/console doctrine:cache:clear-metadata
```

---

## Tech Stack

| Component | Technology |
|-----------|------------|
| Backend Framework | Symfony 7.2 |
| Templating | Twig |
| Database | PostgreSQL 15 |
| Authentication | WebAuthn/Passkeys + JWT |
| Web Server | Nginx + PHP-FPM 8.2 |
| Containerization | Docker Compose |

---

## Project Structure

```
├── config/             # Symfony configuration
│   └── jwt/           # JWT key pair
├── docker/            # Docker configurations
│   ├── nginx/         # Nginx config
│   ├── php/           # PHP Dockerfile
│   └── ssl/           # SSL certificates
├── migrations/        # Database migrations
├── public/            # Web root
│   └── js/           # JavaScript (auth.js)
├── src/               # PHP source code
│   ├── Controller/   # Web & API controllers
│   ├── Entity/       # Doctrine entities
│   ├── Repository/   # Data repositories
│   ├── Security/     # Authentication
│   └── Service/      # Business logic
├── templates/         # Twig templates
│   ├── admin/        # Admin pages
│   ├── auth/         # Authentication
│   ├── dashboard/    # User dashboard
│   ├── event/        # Event pages
│   └── home/         # Landing page
├── tests/            # PHPUnit tests
└── var/              # Cache and logs
```
