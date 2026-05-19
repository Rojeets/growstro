# Growstro — Restaurant Management System

A production-grade restaurant management platform built with Laravel 12, demonstrating real-time order processing, role-based access control, and secure payment gateway integrations.

---

## At a Glance

| | |
|---|---|
| **Type** | Restaurant management application |
| **Backend** | PHP 8.2+, Laravel 12 |
| **Frontend** | Blade templates, Vite 6, vanilla JavaScript |
| **Database** | SQLite (dev), MySQL/PostgreSQL (prod) |
| **Real-Time** | Laravel Reverb (WebSockets) |
| **Payments** | eSewa, Khalti, Cash on Delivery |
| **Auth/RBAC** | Laravel Breeze + Spatie Permission |

---

## Key Features

### Order Management
- Waiters create and manage orders from a role-based dashboard
- Full order lifecycle: `pending` → `preparing` → `ready` → `completed`
- Orders linked to tables, menu items, and staff

### Real-Time Kitchen Display
- Kitchen staff see incoming orders instantly via WebSocket broadcasting
- Zero page refresh — DOM updates live as orders arrive
- Status transitions managed directly from the kitchen dashboard

### Customer Portal
- Public menu browsing with category filtering
- Direct customer ordering from `/menu`
- Real-time order tracking page with live status updates

### Payment Processing
- **eSewa** — Full HMAC-SHA256 signature generation, server-side callback verification, transaction UUID for idempotency
- **Khalti** — Integration via verified third-party package with payment verification
- **Cash on Delivery** — Fallback payment method
- Factory pattern with interface contract for extensible payment gateway architecture

### Role-Based Access Control
- Four roles: `owner`, `waiter`, `kitchen`, `admin`
- Middleware-enforced route protection
- Spatie Laravel Permission for granular role management

---

## Architecture Highlights

### Real-Time Event Broadcasting
- `OrderSubmitted` and `OrderStatusChanged` events implement `ShouldBroadcast`
- Broadcasts to role-specific channels for kitchen staff
- Laravel Reverb handles WebSocket connections natively
- Frontend subscribes via Pusher.js for live DOM updates

### Payment Gateway Design
- `PaymentGatewayInterface` contract defines the gateway API
- `PaymentGatewayFactory` selects the correct gateway at runtime
- Each gateway (`EsewaGateway`, `KhaltiGateway`, `CashOnDeliveryGateway`) implements the interface independently
- Easy to add new payment providers without modifying existing code

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 12.x |
| Language | PHP 8.2+ |
| Database | SQLite / MySQL / PostgreSQL |
| Frontend | Blade, Vite 6, vanilla JS, Axios |
| WebSockets | Laravel Reverb 1.x |
| Auth | Laravel Breeze 2.x |
| RBAC | Spatie Laravel Permission 6.x |
| HTTP Client | Axios (frontend), Laravel HTTP Client (backend) |
| Queues | Database driver |
| Testing | PHPUnit 11.x, Mockery |
| Code Style | Laravel Pint |

---

## Getting Started

```bash
# Install dependencies
composer install
pnpm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Migrate and seed demo data
php artisan migrate --seed

# Start all services (single command)
npm run start
```

Or start services individually:

```bash
php artisan serve           # Web server (port 8000)
php artisan reverb:start    # WebSocket server (port 8080)
php artisan queue:listen    # Queue worker
npm run dev                 # Vite HMR
```

Visit `http://localhost:8000`

### Demo Credentials

| Role | Email | Password |
|---|---|---|
| Owner | owner@demo.test | password |
| Waiter | waiter1@demo.test | password |
| Kitchen | kitchen@demo.test | password |

---

## Project Structure

```
growstro/
├── app/
│   ├── Events/              # Broadcasting events
│   ├── Http/
│   │   ├── Controllers/     # Route handlers
│   │   └── Middleware/      # Role middleware
│   ├── Interfaces/          # Payment gateway contract
│   ├── Models/              # Eloquent models
│   ├── Services/
│   │   └── Payments/        # Payment gateway implementations
│   └── Observers/           # Model observers
├── config/                  # Broadcasting, Reverb, services
├── database/
│   ├── factories/           # Model factories
│   ├── migrations/          # Schema definitions
│   └── seeders/             # Demo data (users, menu, tables)
├── resources/
│   └── views/               # Blade templates
├── routes/
│   ├── web.php              # Web routes
│   ├── channels.php         # Broadcast channel auth
│   └── console.php          # Artisan commands
└── tests/                   # PHPUnit test suite
```

---

## Design Decisions

### Why Laravel Reverb over Pusher?
- Native Laravel package — zero external dependencies
- Self-hosted — no third-party service reliance
- Same broadcasting API as Pusher (drop-in compatible)
- **Alternative**: Pusher for managed WebSocket infrastructure

### Why interface-based payment design?
- Open/Closed Principle — add gateways without modifying existing code
- Consistent API across all payment providers
- Factory pattern abstracts gateway selection
- Easy to mock for testing

---

## Security Considerations

- HMAC-SHA256 signatures for eSewa payment requests
- Server-side payment verification (never trust client callbacks)
- Transaction UUID for payment idempotency
- Amounts stored in smallest currency unit (paisa) to avoid floating-point errors
- Role-based middleware protects all authenticated routes

