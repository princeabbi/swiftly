# Swiftly — Cab Booking & Ride Sharing

Full-stack starter: **HTML + CSS + JS** frontend, **PHP 8** REST API, **MongoDB** database.

> ⚠️ This is a working starter scaffold — auth, ride booking, driver dashboard, admin panel, wallet, ratings, and the full REST API are implemented. Advanced features listed in the original spec (Stripe live mode, push notifications, AI fraud detection, live GPS streaming, social login) are stubbed with clear extension points. Build on top of this — don't ship as-is to production without filling those in and hardening security.

---

## 📁 Folder Structure

```
swiftly/
├── frontend/
│   ├── index.html              # Landing page
│   ├── css/styles.css          # Full design system
│   ├── js/
│   │   ├── api.js              # API client
│   │   ├── auth.js             # Auth helpers
│   │   ├── app.js              # Landing page
│   │   ├── booking.js          # Ride booking flow
│   │   ├── driver.js           # Driver dashboard
│   │   └── admin.js            # Admin panel
│   ├── pages/
│   │   ├── login.html
│   │   ├── register.html
│   │   ├── dashboard.html      # Passenger dashboard
│   │   ├── booking.html        # Book a ride
│   │   ├── rides.html          # Ride history
│   │   ├── wallet.html
│   │   ├── driver.html         # Driver dashboard
│   │   └── admin.html          # Admin panel
│   └── assets/
├── backend/
│   ├── index.php               # Front controller / router
│   ├── .htaccess               # Apache rewrite rules
│   ├── config/
│   │   ├── config.php          # App config
│   │   └── database.php        # MongoDB connection
│   ├── models/                 # User, Driver, Ride, Wallet, Review, Coupon
│   ├── controllers/            # Auth, User, Driver, Ride, Wallet, Admin
│   ├── routes/routes.php       # API route table
│   ├── middleware/             # JWT auth, CORS, rate limit
│   └── utils/                  # JWT, Response, Validator helpers
├── database/
│   ├── schema.md               # MongoDB collection schemas
│   └── seed.php                # Sample seed data
└── README.md
```

---

## 🧰 Requirements

- **PHP 8.0+** with `mongodb` extension
- **MongoDB 5.0+** (local or Atlas)
- **Composer** (for `mongodb/mongodb` driver library)
- A local web server (Apache, Nginx, or `php -S`)

---

## 🚀 Installation

### 1. Install PHP MongoDB extension

**Windows (XAMPP):**
1. Download `php_mongodb.dll` from https://pecl.php.net/package/mongodb
2. Place in `xampp/php/ext/`
3. Add `extension=mongodb` to `php.ini`
4. Restart Apache

**Linux/Mac:**
```bash
sudo pecl install mongodb
echo "extension=mongodb.so" | sudo tee -a /etc/php/8.x/cli/php.ini
```

### 2. Install Composer dependencies

```bash
cd backend
composer require mongodb/mongodb firebase/php-jwt
```

If you don't have Composer, install from https://getcomposer.org/

### 3. Start MongoDB

```bash
# Local
mongod --dbpath /your/data/path

# Or use MongoDB Atlas (cloud) — update MONGO_URI in backend/config/config.php
```

### 4. Configure

Edit `backend/config/config.php`:

```php
define('MONGO_URI', 'mongodb://localhost:27017');
define('DB_NAME', 'swiftly');
define('JWT_SECRET', 'change-this-to-a-long-random-string');
define('STRIPE_SECRET', 'sk_test_...');  // optional
```

### 5. Seed sample data

```bash
cd backend
php ../database/seed.php
```

This creates: 1 admin, 3 drivers, 5 users, sample rides, coupons.

**Default logins:**
- Admin: `admin@swiftly.test` / `admin123`
- Driver: `driver1@swiftly.test` / `driver123`
- User: `user1@swiftly.test` / `user123`

### 6. Run

**Option A — PHP built-in server (easiest):**
```bash
# Terminal 1: serve backend on port 8000
cd backend && php -S localhost:8000

# Terminal 2: serve frontend on port 3000
cd frontend && php -S localhost:3000
```

Open http://localhost:3000

**Option B — Apache (XAMPP/WAMP):**
1. Copy `swiftly/` to `htdocs/`
2. Visit `http://localhost/swiftly/frontend/`
3. Update `frontend/js/api.js` → `API_BASE = 'http://localhost/swiftly/backend'`

---

## 🔌 API Endpoints

All responses are JSON. Auth endpoints return a JWT — send it as `Authorization: Bearer <token>` on protected routes.

### Auth
- `POST /api/auth/register` — `{name, email, password, phone, role}`
- `POST /api/auth/login` — `{email, password}`
- `POST /api/auth/forgot` — `{email}`
- `GET  /api/auth/me` 🔒

### Rides
- `POST /api/rides/estimate` 🔒 — `{pickup, dropoff, rideType}`
- `POST /api/rides/book` 🔒 — `{pickup, dropoff, rideType, paymentMethod}`
- `GET  /api/rides/my` 🔒
- `GET  /api/rides/:id` 🔒
- `POST /api/rides/:id/cancel` 🔒
- `POST /api/rides/:id/rate` 🔒 — `{rating, comment}`

### Driver
- `POST /api/driver/online` 🔒
- `POST /api/driver/offline` 🔒
- `GET  /api/driver/requests` 🔒
- `POST /api/driver/accept/:id` 🔒
- `POST /api/driver/reject/:id` 🔒
- `POST /api/driver/complete/:id` 🔒
- `GET  /api/driver/earnings` 🔒

### Wallet
- `GET  /api/wallet` 🔒
- `POST /api/wallet/topup` 🔒 — `{amount, method}`
- `GET  /api/wallet/transactions` 🔒

### Admin
- `GET    /api/admin/stats` 🔒👑
- `GET    /api/admin/users` 🔒👑
- `POST   /api/admin/users/:id/block` 🔒👑
- `DELETE /api/admin/users/:id` 🔒👑
- `GET    /api/admin/drivers` 🔒👑
- `POST   /api/admin/drivers/:id/approve` 🔒👑
- `GET    /api/admin/rides` 🔒👑
- `POST   /api/admin/coupons` 🔒👑

---

## 🗄️ Database Collections

See `database/schema.md` for full schemas. Collections: `users`, `drivers`, `vehicles`, `rides`, `payments`, `wallets`, `transactions`, `reviews`, `notifications`, `coupons`, `chats`, `admin_logs`.

---

## 🔒 Security checklist (do this before going live)

- [ ] Change `JWT_SECRET` to a 64+ char random string
- [ ] Enable HTTPS (Let's Encrypt)
- [ ] Restrict CORS in `backend/middleware/cors.php`
- [ ] Add rate limiting on `/auth/*` endpoints (Redis recommended)
- [ ] Validate & sanitize ALL inputs (helpers in `utils/Validator.php`)
- [ ] Set `password_hash` rounds to 12+ for production
- [ ] Move `JWT_SECRET` & `STRIPE_SECRET` into environment variables
- [ ] Enable MongoDB auth and connect over TLS
- [ ] Add CSRF tokens on state-changing requests if you use cookie sessions
- [ ] Audit RBAC on every admin route

---

## 🧩 Extension points (intentionally stubbed)

| Feature | File | What to do |
|---|---|---|
| Stripe payments | `controllers/WalletController.php::topup` | Use Stripe PHP SDK, create PaymentIntent |
| Google Maps | `frontend/js/booking.js::geocode` | Replace mock with Maps JS API |
| Live tracking | — | Add WebSocket server (Ratchet/Soketi) |
| SMS OTP | `controllers/AuthController.php::sendOTP` | Twilio/Vonage |
| Push notifications | — | FCM or web-push |
| Social login | `controllers/AuthController.php` | OAuth via league/oauth2-client |

---

## 📝 License

MIT — use it, fork it, ship it.
