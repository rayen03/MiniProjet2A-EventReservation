# Event Reservation System

A modern event reservation platform built with Symfony 7 and Twig, featuring passwordless authentication via WebAuthn/Passkeys.

## Screenshots

### Landing Page
![Landing Page](screenshots/landing.png)

### Events List
![Events](screenshots/events.png)

### Registration (Passkey)
![Registration](screenshots/registration.png)

### Sign In
![Sign In](screenshots/sign_in.png)

### User Dashboard
![Dashboard](screenshots/dashboard.png)

## Tech Stack

| Component | Technology |
|-----------|------------|
| Backend | Symfony 7.2 |
| Frontend | Twig Templates |
| Database | PostgreSQL 15 |
| Authentication | WebAuthn/Passkeys + JWT |
| Container | Docker (PHP-FPM + Nginx) |

## Quick Start

### Prerequisites
- Docker & Docker Compose
- OpenSSL

### 1. Clone & Setup Keys

```bash
git clone <repository-url>
cd MiniProjet2A-EventReservation

# Generate JWT keys (passphrase: admin)
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
chmod 600 config/jwt/*.pem

# Generate SSL certificate
mkdir -p docker/ssl
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/ssl/key.pem -out docker/ssl/cert.pem -subj "//CN=localhost"
```

### 2. Start Application

```bash
docker-compose down --remove-orphans
docker-compose up -d --build
docker-compose exec php composer install
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
docker-compose exec php bin/console cache:clear
```

### 3. Access Application

Open **https://localhost** in your browser.

## Project Structure

```
├── config/                 # Symfony configuration
├── docker/                 # Docker configs (nginx, php)
├── public/                 # Web root
│   └── js/auth.js         # WebAuthn client
├── src/
│   ├── Controller/        # Web & API controllers
│   ├── Entity/            # Doctrine entities
│   ├── Repository/        # Data repositories
│   ├── Security/          # JWT Cookie Authenticator
│   └── Service/           # Business logic
├── templates/             # Twig templates
│   ├── admin/            # Admin pages
│   ├── auth/             # Login/register
│   ├── dashboard/        # User dashboard
│   ├── event/            # Event pages
│   └── home/             # Landing page
└── tests/                # PHPUnit tests
```

## Routes

### Web Pages
| URL | Description |
|-----|-------------|
| `/` | Home page |
| `/events` | Browse events |
| `/events/{id}` | Event details |
| `/auth` | Login/Register |
| `/dashboard` | My reservations (auth required) |
| `/admin` | Admin panel (admin only) |

### API Endpoints
| Method | URL | Description |
|--------|-----|-------------|
| POST | `/api/auth/register/options` | Get passkey registration options |
| POST | `/api/auth/register/verify` | Complete registration |
| POST | `/api/auth/login/options` | Get passkey login options |
| POST | `/api/auth/login/verify` | Complete login |
| POST | `/api/token/refresh` | Refresh JWT token |
| GET | `/api/events` | List events |
| POST | `/api/reservations` | Create reservation |

## Common Commands

```bash
# View logs
docker-compose logs -f

# Enter container
docker-compose exec php bash

# Clear cache
docker-compose exec php bin/console cache:clear

# Run tests
docker-compose exec php bin/phpunit

# Stop containers
docker-compose down
```

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `DB_USER` | app | Database username |
| `DB_PASSWORD` | admin | Database password |
| `JWT_PASSPHRASE` | admin | JWT key passphrase |
| `APP_DOMAIN` | localhost | WebAuthn domain |

## Development

### Adding a New Page

1. Create controller in `src/Controller/`
2. Create template in `templates/`
3. Clear cache: `bin/console cache:clear`

### Template Structure

All templates extend `base.html.twig` which includes:
- Navigation bar
- Flash messages
- Footer
- All CSS styles (inline)

## Author

Rayen Hassen - FIA2-GL
