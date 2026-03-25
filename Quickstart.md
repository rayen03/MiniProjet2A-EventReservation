# Event Reservation - Quickstart Guide

A Symfony 7.2 backend API with WebAuthn/Passkeys authentication and React frontend.

## Prerequisites

- Docker & Docker Compose
- Node.js 18+ (for frontend development)
- Git
- (Optional) OpenSSL for generating keys

---

## Docker Setup (Recommended)

### Step 1: Clone the Repository
```bash
git clone https://github.com/rayen03/MiniProjet2A-EventReservation.git
cd MiniProjet2A-EventReservation
```

### Step 2: Generate JWT Keys (if not present)
```bash
mkdir -p config/jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
# Enter passphrase: admin (or change JWT_PASSPHRASE in .env)
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

### Step 3: Generate SSL Certificates (if not present)
```bash
mkdir -p docker/ssl
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
  -keyout docker/ssl/key.pem \
  -out docker/ssl/cert.pem \
  -subj "//CN=localhost"
```

### Step 4: Start Docker Containers
```bash
docker-compose up -d --build
```

### Step 5: Install Dependencies
```bash
docker-compose exec php composer install
```

### Step 6: Run Database Migrations
```bash
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

### Step 7: Verify Installation
```bash
# Check containers are running
docker-compose ps

# Test the API
curl -k -X POST https://localhost/api/auth/login/options

# Access the frontend
# Open https://localhost/app/ in your browser
```

Expected response:
```json
{
  "data": {
    "challenge": "...",
    "timeout": 60000,
    "rpId": "localhost",
    "userVerification": "preferred"
  },
  "error": null
}
```

---

## API Endpoints

### Authentication (Public)
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/auth/register/options` | Get WebAuthn registration options |
| POST | `/api/auth/register/verify` | Verify registration credential |
| POST | `/api/auth/login/options` | Get WebAuthn login options |
| POST | `/api/auth/login/verify` | Verify login assertion |
| POST | `/api/auth/refresh` | Refresh JWT token |

### Events (Authenticated)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/events` | List all events |
| GET | `/api/events/{id}` | Get event details |

### Reservations (Authenticated)
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/reservations` | Create reservation |
| GET | `/api/reservations` | List user reservations |
| DELETE | `/api/reservations/{id}` | Cancel reservation |

### Admin (ROLE_ADMIN required)
| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/admin/events` | List all events |
| POST | `/api/admin/events` | Create event |
| PUT | `/api/admin/events/{id}` | Update event |
| DELETE | `/api/admin/events/{id}` | Delete event |
| GET | `/api/admin/events/{id}/reservations` | List event reservations |

---

## API Usage Examples

### Register a New User
```bash
# Step 1: Get registration options
curl -k -X POST https://localhost/api/auth/register/options \
  -H "Content-Type: application/json" \
  -d '{"email": "user@example.com", "displayName": "Test User"}'

# Step 2: Use browser WebAuthn API to create credential
# Step 3: POST credential to /api/auth/register/verify
```

### Login
```bash
# Step 1: Get login options
curl -k -X POST https://localhost/api/auth/login/options \
  -H "Content-Type: application/json"

# Step 2: Use browser WebAuthn API to get assertion
# Step 3: POST assertion to /api/auth/login/verify
# Response includes JWT access_token and refresh_token
```

### Authenticated Request
```bash
curl -k -X GET https://localhost/api/events \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

---

## Environment Configuration

Default credentials (for development only):

| Variable | Default Value |
|----------|---------------|
| DB_USER | app |
| DB_PASSWORD | admin |
| DB_NAME | app |
| JWT_PASSPHRASE | admin |
| JWT_TOKEN_TTL | 3600 (1 hour) |

To customize, create `.env.local` and override values.

---

## Troubleshooting

### Database Connection Failed
```bash
# Remove old volumes and recreate
docker-compose down -v
docker-compose up -d --build
docker-compose exec php composer install
docker-compose exec php bin/console doctrine:migrations:migrate --no-interaction
```

### JWT Token Invalid
Ensure JWT keys exist and passphrase matches:
```bash
ls -la config/jwt/
# Should show private.pem and public.pem
```

### Clear Cache
```bash
docker-compose exec php bin/console cache:clear
```

---

## Tech Stack

- **Framework:** Symfony 7.2
- **Frontend:** React 18 + Vite + TypeScript + Tailwind CSS
- **Database:** PostgreSQL 15
- **Authentication:** WebAuthn/Passkeys + JWT
- **Web Server:** Nginx + PHP-FPM 8.2
- **Containerization:** Docker Compose

---

## Frontend

The React SPA is pre-built and available at:

**URL:** `https://localhost/app/`

### Features
- Landing page with featured events
- Event listing with search/filter
- Event detail with reservation form
- User dashboard for managing reservations
- Admin panel for event CRUD

### Frontend Development

To modify the frontend:

```bash
cd frontend
npm install
npm run dev    # Development server with HMR
npm run build  # Build to public/app/
```

After building, restart Nginx to serve the new files:
```bash
docker-compose exec nginx nginx -s reload
```
