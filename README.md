# Event Reservation Web Application

A modern event reservation system built with Symfony 7, featuring passwordless authentication via WebAuthn/Passkeys and a server-rendered Twig frontend.

## Tech Stack

- **Backend**: Symfony 7.x with Twig templating
- **Database**: PostgreSQL 15
- **Authentication**:
  - WebAuthn/Passkeys (web-auth/webauthn-symfony-bundle)
  - JWT Access Tokens (lexik/jwt-authentication-bundle)
  - Refresh Tokens (gesdinet/jwt-refresh-token-bundle)
- **API**: RESTful JSON API with CORS support
- **Containerization**: Docker with PHP-FPM, Nginx, PostgreSQL

## Requirements

- PHP 8.2+
- Composer 2.x
- Docker and Docker Compose (for containerized setup)
- PostgreSQL 15 (for native setup)
- OpenSSL (for JWT key generation)

## Quick Setup (Docker)

1. Clone the repository:
```bash
git clone https://github.com/your-org/MiniProjet2A-EventReservation.git
cd MiniProjet2A-EventReservation
```

2. Copy the environment file:
```bash
cp .env.example .env.local
```

3. Generate JWT keys:
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
chmod 600 config/jwt/*.pem
```

4. Generate SSL certificates:
```bash
mkdir -p docker/ssl
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/ssl/key.pem \
  -out docker/ssl/cert.pem \
  -subj "//CN=localhost"
```

5. Start the containers:
```bash
docker-compose up -d --build
```

6. Install dependencies and run migrations:
```bash
docker-compose exec php composer install
docker-compose exec php php setup_dirs.php
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
docker-compose exec php bin/console cache:clear
```

7. Access the application at https://localhost

## Native Setup (Without Docker)

1. Install dependencies:
```bash
composer install
```

2. Configure your database in `.env.local`:
```
DATABASE_URL="postgresql://user:password@127.0.0.1:5432/event_reservation?serverVersion=15&charset=utf8"
```

3. Generate JWT keys (see step 3 above)

4. Setup templates and run migrations:
```bash
php setup_dirs.php
bin/console doctrine:migrations:migrate
bin/console cache:clear
```

5. Start the development server:
```bash
symfony server:start
```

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
│   ├── js/           # JavaScript files
│   └── images/       # Static images
├── src/               # PHP source code
│   ├── Controller/   # Web and API controllers
│   ├── Entity/       # Doctrine entities
│   ├── Repository/   # Data repositories
│   ├── Security/     # Authentication
│   └── Service/      # Business logic
├── templates/         # Twig templates
│   ├── admin/        # Admin pages
│   ├── auth/         # Login/register
│   ├── dashboard/    # User dashboard
│   ├── event/        # Event pages
│   └── home/         # Landing page
├── tests/            # PHPUnit tests
└── var/              # Cache and logs
```

## Web Routes

| URL | Description |
|-----|-------------|
| `/` | Home page with featured events |
| `/events` | Browse all events |
| `/events/{id}` | Event details and reservation |
| `/auth` | Login/Register with passkey |
| `/dashboard` | User's reservations (auth required) |
| `/admin` | Admin panel (admin role required) |

## API Endpoints

### Authentication (Public)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register/options` | Get WebAuthn registration options |
| POST | `/api/auth/register/verify` | Verify registration and get tokens |
| POST | `/api/auth/login/options` | Get WebAuthn login options |
| POST | `/api/auth/login/verify` | Verify login and get tokens |
| POST | `/api/token/refresh` | Refresh access token |

### Events & Reservations (Authenticated)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/events` | List all events |
| GET | `/api/events/{id}` | Get event details |
| POST | `/api/reservations` | Create a reservation |
| GET | `/api/reservations` | List user's reservations |
| DELETE | `/api/reservations/{id}` | Cancel a reservation |

### Admin (ROLE_ADMIN)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/admin/events` | Create an event |
| PUT | `/api/admin/events/{id}` | Update an event |
| DELETE | `/api/admin/events/{id}` | Delete an event |
| GET | `/api/admin/events/{id}/reservations` | Get event reservations |

## Development

### Modifying Templates

Templates are located in `templates/`. The structure is:
- `base.html.twig` - Main layout with CSS
- `home/` - Landing page
- `event/` - Event listing and details
- `auth/` - Authentication pages
- `dashboard/` - User dashboard
- `admin/` - Admin pages

### Adding CSS

Styles are embedded in `templates/base.html.twig` using CSS custom properties for consistent theming.

### Common Commands

```bash
# Clear cache
docker-compose exec php bin/console cache:clear

# Run tests
docker-compose exec php bin/phpunit

# View logs
docker-compose logs -f

# Enter PHP container
docker-compose exec php bash
```

## Running Tests

```bash
# Using Docker
docker-compose exec php bin/phpunit

# Native
bin/phpunit
```

## Environment Variables

| Variable | Description | Default |
|----------|-------------|---------|
| `APP_ENV` | Environment (dev, prod, test) | `dev` |
| `APP_SECRET` | Application secret | - |
| `APP_DOMAIN` | Domain for WebAuthn | `localhost` |
| `DATABASE_URL` | PostgreSQL connection string | - |
| `JWT_SECRET_KEY` | Path to JWT private key | `config/jwt/private.pem` |
| `JWT_PUBLIC_KEY` | Path to JWT public key | `config/jwt/public.pem` |
| `JWT_PASSPHRASE` | Passphrase for JWT key | - |
| `JWT_TOKEN_TTL` | JWT token TTL in seconds | `3600` |

## Team

- Rayen Hassen - FIA2-GL
