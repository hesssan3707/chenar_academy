# Chenar Academy

A Persian (RTL) educational commerce platform built with Laravel. Chenar Academy sells and delivers study booklets (notes), video lessons, and structured courses, and provides a full customer panel, a role/permission-based admin panel, ticketing, surveys, a blog, and online payment integration.

The user interface is Persian and right-to-left, but this document is written in English for developers and maintainers.

---

## Table of contents

- [Features](#features)
- [Tech stack](#tech-stack)
- [Requirements](#requirements)
- [Installation](#installation)
- [Environment configuration](#environment-configuration)
- [Database, migrations, and seeders](#database-migrations-and-seeders)
- [Running the application](#running-the-application)
- [Default accounts](#default-accounts)
- [Authentication](#authentication)
- [Commerce and payments](#commerce-and-payments)
- [Media and protected streaming](#media-and-protected-streaming)
- [Theming](#theming)
- [Authorization and admin permissions](#authorization-and-admin-permissions)
- [Application structure](#application-structure)
- [Route overview](#route-overview)
- [Testing](#testing)
- [Deployment notes](#deployment-notes)
- [Troubleshooting](#troubleshooting)
- [License](#license)

---

## Features

### Public site

- Home page with banners, featured products, latest posts, and configurable site content.
- Product catalog (`/products`) with filtering by type, institution, and category, plus search and pagination.
- Separate catalog views for booklets (`/booklets`) and videos (`/videos`).
- Course pages (`/courses/{slug}`) with sections and lessons, and free preview lessons.
- Product detail pages with image previews, descriptions, reviews, and ratings.
- Blog with categorized posts and block-based post content.
- About and contact pages; contact form submission.
- Survey modal and response submission.
- SPA-like navigation, page transitions, site loader, auth modals, and a mobile-style bottom navigation.

### Commerce

- Shopping cart with per-user active cart and currency handling (`IRR` / `IRT`).
- Checkout with coupon codes, tax calculation, and invoice summary.
- Online payment through Zarinpal (sandbox in non-production environments).
- Manual card-to-card payment with receipt upload and admin approval/rejection.
- Mock/Fake payment gateway for local development.
- Order lifecycle: `pending`, `pending_review`, `paid`, `rejected`, `cancelled`, and `checked_out`.
- Product access records (`product_accesses`) with configurable expiration days.
- Coupons with per-user redemption tracking.
- Product discounts (percentage/fixed) applied per product or per category.

### Customer panel

- Library of purchased products.
- Streaming access to purchased videos, booklets, product parts, and course lessons.
- Order history and order details.
- Support tickets with messaging and closing.
- Profile management and password change.

### Admin panel

- Separate admin guard and dashboard.
- User management, including manual product access grants.
- Category management with typed categories (institution, video, note, ticket, post).
- Products, courses, booklets (notes), and videos.
- Orders (including card-to-card receipt review) and payments.
- Coupons and category-wide discounts.
- Blog posts, banners, social links, and site settings.
- Product review moderation (approve/reject).
- Surveys and survey results.
- Support tickets.
- Media library with uploads and streaming.
- Roles and granular permissions.
- Per-admin user scoping (limit the admin panel to a selected user).

---

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.1+, Laravel 10.50 |
| Database | MySQL / MariaDB (SQLite supported for tests) |
| Frontend | Blade templates, vanilla JavaScript, custom CSS design system |
| Asset bundler | Vite 7 + `laravel-vite-plugin` |
| Auth | Session auth, separate `admin` guard, OTP login |
| SMS | SMS.ir HTTP API |
| Payments | Zarinpal PHP SDK, mock gateway, card-to-card |
| Dates | `morilog/jalali` (Jalali calendar), `@majidh1/jalalidatepicker` |
| Testing | PHPUnit 10 (SQLite in-memory) |
| Code style | Laravel Pint |

No JavaScript framework is used. The frontend is server-rendered Blade with progressive enhancement in `resources/js/app.js` and `resources/js/spa.js`.

---

## Requirements

- PHP **8.1** or newer with the usual Laravel extensions (`openssl`, `pdo`, `mbstring`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `curl`).
- Composer 2.
- Node.js 18+ and npm (for building assets).
- MySQL 5.7+ / MariaDB 10.3+ (or SQLite for testing).
- Optional: an FTP/SFTP account for protected video storage.
- Optional: SMS.ir account for OTP delivery.
- Optional: Zarinpal merchant ID for real payments.

---

## Installation

### 1. Clone the repository

```bash
git clone https://github.com/hesssan3707/chenar_academy.git
cd chenar_academy
```

### 2. Install PHP dependencies

```bash
composer install
```

### 3. Create the environment file

Windows (PowerShell / CMD):

```powershell
copy .env.example .env
```

Linux/macOS:

```bash
cp .env.example .env
```

### 4. Generate the application key

```bash
php artisan key:generate
```

### 5. Configure the database

Create a database (for example `chenar`) and update the `DB_*` values in `.env`. See [Environment configuration](#environment-configuration).

### 6. Run migrations and seeders

```bash
php artisan migrate
php artisan db:seed
```

> **Warning:** when `APP_ENV=production`, `db:seed` runs `ProductionDatabaseSeeder`, which **truncates all tables** before importing the production dataset. Never run it against a live database unless that is intentional.

### 7. Create the storage symlink

```bash
php artisan storage:link
```

This is required for images and public media served from `storage/app/public`.

### 8. Install and build frontend assets

```bash
npm install
npm run build
```

For local development with hot reload:

```bash
npm run dev
```

### 9. Start the application

```bash
php artisan serve
```

Then open the URL printed by Artisan (usually `http://127.0.0.1:8000`).

### XAMPP / subdirectory installation

This project is commonly served from XAMPP at `C:\xampp\htdocs\chenar_academy`. Two options work:

1. **Serve the `public` directory directly** — open `http://localhost/chenar_academy/public/`.
2. **Create a virtual host** whose `DocumentRoot` points to `C:\xampp\htdocs\chenar_academy\public`.

Keep `APP_URL` and `ASSET_URL` consistent with the URL you actually use, for example:

```env
APP_URL=http://localhost/chenar_academy/public
ASSET_URL=http://localhost/chenar_academy/public
```

`vite.config.js` currently hardcodes the asset base path:

```js
base: '/chenar_academy/public/build/',
```

Update this value (and rebuild assets) if you deploy under a different path or domain.

---

## Environment configuration

Copy `.env.example` to `.env` and adjust the values below.

### Application

| Variable | Description | Example |
| --- | --- | --- |
| `APP_NAME` | Application name shown in the UI and emails | `Chenar Academy` |
| `APP_ENV` | `local`, `testing`, `staging`, or `production` | `local` |
| `APP_KEY` | Encryption key (generated by `key:generate`) | `base64:...` |
| `APP_DEBUG` | Show detailed errors; keep `false` in production | `true` |
| `APP_URL` | Base URL used for URL generation | `http://localhost/chenar_academy/public` |
| `ASSET_URL` | Base URL for `asset()` (defaults to `${APP_URL}public`) | `http://localhost/chenar_academy/public` |

### Database

| Variable | Description |
| --- | --- |
| `DB_CONNECTION` | `mysql`, `mariadb`, or `sqlite` |
| `DB_HOST` | Database host |
| `DB_PORT` | Database port (default `3306`) |
| `DB_DATABASE` | Database name |
| `DB_USERNAME` | Database user |
| `DB_PASSWORD` | Database password |

### Session and cache

| Variable | Description |
| --- | --- |
| `SESSION_DRIVER` | `database` in this project (run migrations first) |
| `SESSION_LIFETIME` | Session lifetime in minutes |
| `CACHE_DRIVER` | `file` by default |
| `QUEUE_CONNECTION` | `sync` by default |

### Filesystem and video storage

| Variable | Description |
| --- | --- |
| `FILESYSTEM_DISK` | Default disk (`local`) |
| `VIDEOS_FTP_HOST` | FTP/SFTP host for protected video files |
| `VIDEOS_FTP_USERNAME` | FTP username |
| `VIDEOS_FTP_PASSWORD` | FTP password |
| `VIDEOS_FTP_PORT` | FTP port (default `21`) |
| `VIDEOS_FTP_ROOT` | Root directory on the FTP server |
| `VIDEOS_FTP_PASSIVE` | Passive mode (`true`/`false`) |
| `VIDEOS_FTP_SSL` | Use FTPS (`true`/`false`) |
| `VIDEOS_FTP_TIMEOUT` | Connection timeout in seconds |

The `videos` disk defined in `config/filesystems.php` uses these values. If they are empty, keep videos on a local disk and adjust the disk configuration to match your infrastructure.

### SMS (OTP)

| Variable | Description |
| --- | --- |
| `SMS_IR_URL` | SMS.ir API endpoint |
| `SMS_IR_API_KEY` | SMS.ir API key |
| `SMS_IR_TEMPLATE_ID` | SMS.ir template ID |

OTP login and registration require all three values. If they are missing, OTP endpoints return a configuration error — use password login in local development instead.

### Payments

| Variable | Description |
| --- | --- |
| `ZARINPAL_MERCHANT_ID` | Zarinpal merchant ID |

Payment gateway selection (`app/Providers/AppServiceProvider.php`):

- `APP_ENV=local` → `MockPaymentGateway` (no real charges).
- Any other environment → `ZarinpalGateway`, which uses **sandbox mode** unless `APP_ENV=production`.
- Card-to-card is always available and reviewed manually by an admin.

### Mail

Standard Laravel mail variables (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, etc.).

---

## Database, migrations, and seeders

### Migrations

All schema changes live in `database/migrations`. Key areas:

- Users, roles, permissions, OTP codes, sessions, password resets.
- Media library.
- Catalog: `categories`, `category_types`, `products`, `product_categories`, `product_parts`, `product_reviews`, `product_accesses`, `courses`, `course_sections`, `course_lessons`, `videos`, `booklets`.
- Commerce: `carts`, `cart_items`, `orders`, `order_items`, `payments`, `coupons`, `coupon_redemptions`.
- Content: `posts`, `post_blocks`, `banners`, `settings`, `social_links`.
- Engagement: `surveys`, `survey_responses`, `tickets`, `ticket_messages`.

### Seeders

| Seeder | Purpose |
| --- | --- |
| `DatabaseSeeder` | Entry point. Chooses production vs. local seeding. |
| `RoleSeeder` | Creates the `admin` role. |
| `UserSeeder` | Creates demo admin and regular users (development). |
| `CategoryTypeSeeder` | Seeds category types: `institution`, `video`, `note`, `ticket`, `post`. |
| `CategorySeeder` | Seeds base categories. |
| `CatalogSeeder` | Seeds sample notes, videos, courses, posts, tickets, and banners. |
| `CsvImportSeeder` | Imports `database/customers.csv`, `database/products.csv`, and `database/orders.csv`. |
| `ProductionDatabaseSeeder` | Purges all tables, then imports the production dataset. |
| `ProductionCategorySeeder` | Creates institutions and subject categories for production data. |
| `ProductionUserSeeder` | Creates the production admin and imported users. |
| `ProductionProductSeeder` | Imports production products and related records. |
| `ProductionOrderSeeder` | Imports production orders. |
| `ProductionSeedData` / `ProductionSeedDataPayload` | Embedded production dataset used by the production seeders. |

Behavior of `php artisan db:seed`:

- **`APP_ENV=production`** → `ProductionDatabaseSeeder` (destructive purge + production data).
- **Otherwise** → `RoleSeeder`, `UserSeeder`, `CategoryTypeSeeder`, `CatalogSeeder`, `CsvImportSeeder`.

Import CSVs are committed under `database/` and contain Persian content. `CsvImportSeeder` skips missing files and reports import counts/errors in the console.

### Important: category types

The `categories` table does not have a `type` column; categories reference `category_types` through `category_type_id`.

- In application code, `App\Models\Category` exposes a `type` accessor/setter plus a `CategoryBuilder` that maps `where('type', ...)` and `whereIn('type', [...])` to `category_type_id`.
- The logical key `course` is normalized to `video`.
- **Raw queries bypass the builder.** In `DB::table(...)`, raw SQL, `select('type')`, `orderBy('type')`, and validation rules, use `category_type_id` with `Category::typeId('...')` instead of `type`.

Current type keys: `institution`, `video`, `note`, `ticket`, `post`.

---

## Running the application

Development:

```bash
php artisan serve
npm run dev
```

Production-ish local run:

```bash
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

If you change configuration, clear the caches:

```bash
php artisan optimize:clear
```

---

## Default accounts

### Development seeders (`UserSeeder`)

| Role | Phone | Password |
| --- | --- | --- |
| Admin | `09377947853` | `12345678` |
| Admin | `09211099564` | `12345678` |
| Regular user | `09120000001` | `password` |

### Production seeder (`ProductionUserSeeder`)

| Role | Phone | Password |
| --- | --- | --- |
| Admin | `09100000000` | none — OTP login only |

Regular production users are imported from `database/customers.csv`. Their credentials come from the CSV data.

> Passwords are only usable where they were seeded. Accounts without a password must use OTP login, which requires the SMS.ir configuration.

Login URLs:

- Customer login: `/login`
- Admin login: `/admin/login`

---

## Authentication

- **Regular users** authenticate through the `web` guard and are limited to the customer panel (`/panel`).
- **Admins** authenticate through a separate `admin` guard and can access `/admin`. A user must have the `admin` or `super_admin` role.
- Login supports either **phone + password** or **phone + OTP**.
- Registration, login, password reset, and admin login can all use OTP codes.
- OTP codes are stored in `otp_codes`, rate-limited, and consumed on successful verification.
- `EnsureRegularUser`, `EnsureAdminPanelAccess`, and `AdminUserScope` middleware enforce access boundaries.
- Admin sessions use a dedicated middleware stack (`admin.panel`, `admin.scope`, `admin.flash`).

Password policy is validated server-side (minimum length and character rules).

---

## Commerce and payments

### Cart and checkout

1. Add products to the cart (`/cart`).
2. Open checkout (`/checkout`) — requires authentication.
3. Optionally apply a coupon.
4. Choose a payment method:
   - **Online (Zarinpal)** — creates a `Payment` record and redirects to the gateway; the callback verifies the payment and finalizes the order.
   - **Card-to-card** — shows configured card numbers, accepts a receipt upload, and creates an order in `pending_review` for admin approval.
5. On successful payment, `ProductAccess` records are created for the purchased products, granting library access for the configured number of days (or indefinitely when unset).

### Payment gateway abstraction

`app/Services/Payment` contains:

- `PaymentGatewayInterface` — contract for request/verify operations.
- `ZarinpalGateway` — Zarinpal SDK implementation with sandbox/production switching.
- `MockPaymentGateway` — local-only fake gateway.

Bindings are configured in `AppServiceProvider`. Fake gateway routes (`/fake-gateway`) exist for development flows.

### Coupons and discounts

- Coupons support usage limits, per-user redemption tracking, and expiration.
- Admin discounts can be applied to individual products or entire categories.
- Prices support `IRR` and `IRT` with conversion through `App\Support\Currency`.

### Order statuses

`pending` → `pending_review` (card-to-card) or `initiated` (gateway) → `paid` / `failed` → `checked_out`, `rejected`, or `cancelled`.

---

## Media and protected streaming

- **Public media** (covers, thumbnails, images) use the `public` disk and are linked with `php artisan storage:link`.
- **Protected media** (full videos, preview videos, booklets) use the `videos` disk, which can be FTP/SFTP or local.
- Streaming endpoints check authentication and product access before serving content:
  - `/panel/library/{product}/stream`
  - `/panel/library/{product}/booklet/stream`
  - `/panel/library/{product}/parts/{part}/stream`
  - `/panel/library/{product}/lessons/{lesson}/stream`
  - `/products/{slug}/preview` and `/courses/{slug}/lessons/{lesson}/preview` for public previews.
- The admin media library supports uploads, WYSIWYG uploads, and streamed previews.
- Video sources can be uploaded files or external URLs (`video_url`); `App\Support\VideoEmbedHelper` normalizes embed URLs.

---

## Theming

Themes are configured in `config/theme.php`:

- Available themes: `default`, `light`, `midnight`, `sand`, `graphite`, `wood`.
- The active theme is stored in the `settings` table under the `theme.active` key.
- `App\Theme\ThemeManager` resolves the active theme, falls back to `THEME_DEFAULT`, and caches the result for 60 seconds.
- The theme is applied as `data-theme="..."` on the `<html>` element and can be changed from **Admin → Settings**.

The CSS design system lives in `resources/css/ds/` (reset, base, theme, components, utilities).

---

## Authorization and admin permissions

Admin permissions are checked with the `admin.permission:<key>` middleware. Roles and permissions are stored in `roles`, `permissions`, `role_permissions`, and `user_roles`.

Permission keys:

```text
admin.banners        admin.booklets       admin.categories     admin.coupons
admin.courses        admin.discounts      admin.media          admin.orders
admin.payments       admin.permissions    admin.posts          admin.products
admin.reviews        admin.roles          admin.settings       admin.social_links
admin.surveys        admin.tickets        admin.users          admin.videos
```

Use **Admin → Roles** and **Admin → Permissions** to assign them. `php artisan` can also bootstrap permissions through the admin permission controller (`permissions/bootstrap`).

Additional admin middleware:

- `admin.panel` — requires the `admin` or `super_admin` role.
- `admin.scope` — applies the selected user scope for scoped admin views.
- `admin.flash` — flashes admin form status messages.
- `admin.users` — guards user access management.

---

## Application structure

```text
app/
├── Console/                 # Artisan kernel (no custom commands yet)
├── Http/
│   ├── Controllers/
│   │   ├── Admin/           # Admin panel controllers
│   │   ├── Auth/            # Login, registration, OTP
│   │   ├── Blog/            # Public blog
│   │   ├── Catalog/         # Products, booklets, videos, courses
│   │   ├── Commerce/        # Cart, checkout, fake gateway
│   │   ├── Page/            # About, contact
│   │   └── Panel/           # Customer panel
│   └── Middleware/          # Auth, admin access, scope, session cookie
├── Models/                  # Eloquent models
├── Providers/               # Service, auth, route, theme providers
├── Services/Payment/        # Payment gateway implementations
├── Support/                 # Currency and video embed helpers
└── Theme/                   # ThemeManager

config/                      # Laravel and app-specific config (theme.php)
database/
├── migrations/
├── seeders/
├── customers.csv            # Import source
├── products.csv             # Import source
└── orders.csv               # Import source

resources/
├── css/                     # app, admin, spa, and design-system styles
├── js/                      # app.js, spa.js, bootstrap.js
└── views/
    ├── admin/               # Admin views
    ├── auth/                # Login, register, password reset
    ├── blog/                # Blog views
    ├── catalog/             # Public catalog views
    ├── commerce/            # Cart and checkout views
    ├── layouts/             # app, spa, admin, admin-auth layouts
    ├── pages/               # About and contact
    ├── panel/               # Customer panel views
    └── partials/            # Header and footer

routes/web.php               # All web routes
tests/                       # Feature and unit tests
```

---

## Route overview

### Public

| Method | URI | Name | Description |
| --- | --- | --- | --- |
| GET/HEAD | `/` | `home` | Home page |
| GET | `/about` | `about` | About page |
| GET/POST | `/contact` | `contact`, `contact.submit` | Contact page and form |
| GET | `/products` | `products.index` | Product catalog with filters |
| GET | `/products/all` | — | 301 redirect to `/products` |
| GET | `/products/{slug}` | `products.show` | Product detail |
| GET | `/products/{slug}/preview` | `products.preview` | Preview stream |
| POST | `/products/{slug}/reviews` | `products.reviews.store` | Submit a review (auth) |
| GET | `/notes` | `notes.index` | Notes catalog |
| GET | `/booklets` | `booklets.index` | Booklets catalog |
| GET | `/videos` | `videos.index` | Videos catalog |
| GET | `/courses` | `courses.index` | 301 redirect to `/products` |
| GET | `/courses/{slug}` | `courses.show` | Course detail |
| GET | `/courses/{slug}/lessons/{lesson}/preview` | `courses.lessons.preview` | Free lesson preview |
| GET | `/blog` | `blog.index` | Blog index |
| GET | `/blog/{slug}` | `blog.show` | Blog post |
| POST | `/surveys/{survey}/responses` | `surveys.responses.store` | Submit a survey |
| GET | `/media/{media}/stream` | `media.stream` | Stream public media |
| GET | `/fake-gateway` | `fake-gateway.show` | Development gateway |
| POST | `/fake-gateway` | `fake-gateway.process` | Development gateway callback |

### Authentication

| Method | URI | Description |
| --- | --- | --- |
| GET/POST | `/login` | Customer login |
| POST | `/otp/send` | Send an OTP |
| GET/POST | `/register` | Registration |
| GET/POST | `/forgot-password` | Password reset |
| POST | `/logout` | Logout |
| GET/POST | `/admin/login` | Admin login |

### Customer panel (`auth` + `regular.user`)

| Method | URI | Description |
| --- | --- | --- |
| GET | `/panel` | Redirects to the library |
| GET | `/panel/profile` | Profile |
| PUT | `/panel/profile/password` | Change password |
| GET | `/panel/library` | Purchased products |
| GET | `/panel/library/{product}` | Product viewer |
| GET | `/panel/library/{product}/stream` | Full video stream |
| GET | `/panel/library/{product}/booklet/stream` | Booklet stream |
| GET | `/panel/library/{product}/parts/{part}/stream` | Product part stream |
| GET | `/panel/library/{product}/lessons/{lesson}/stream` | Course lesson stream |
| GET | `/panel/orders`, `/panel/orders/{order}` | Order history |
| Resource | `/panel/tickets` | Support tickets |
| POST | `/panel/tickets/{ticket}/close` | Close a ticket |

### Commerce

| Method | URI | Description |
| --- | --- | --- |
| GET | `/cart` | Cart |
| POST | `/cart/items` | Add item |
| PUT/DELETE | `/cart/items/{item}` | Update/remove item |
| GET | `/checkout` | Checkout (auth) |
| POST | `/checkout/coupon` | Apply coupon |
| POST | `/checkout/pay` | Start gateway payment |
| GET/POST | `/checkout/card-to-card` | Card-to-card payment |
| GET | `/checkout/zarinpal/{payment}/callback` | Gateway callback |

### Admin (`auth:admin` + admin middleware)

All admin routes are prefixed with `/admin` and named `admin.*`:

- Dashboard: `/admin`
- Resources: `users`, `categories`, `products`, `courses`, `orders`, `payments`, `coupons`, `booklets`, `videos`, `posts`, `banners`, `reviews`, `social-links`, `surveys`, `tickets`, `media`, `roles`, `permissions`
- Settings: `GET/PUT /admin/settings`
- Discounts: `GET/POST /admin/discounts/category`, `POST /admin/discounts/products`
- Extra actions: user product accesses, card-to-card approve/reject/receipt, review approve/reject, survey results, permission bootstrap, media WYSIWYG upload.

---

## Testing

The test suite uses PHPUnit 10 with an in-memory SQLite database (see `phpunit.xml`).

```bash
php artisan test
```

Or directly:

```bash
vendor/bin/phpunit
```

Run a subset:

```bash
php artisan test --filter=CartTest
php artisan test tests/Feature/CheckoutFlowTest.php
```

Code style:

```bash
vendor/bin/pint
```

The suite covers authentication and OTP, access control, cart/checkout, coupons and discounts, product categories and filters, panel library/orders/tickets, admin CRUD smoke tests, uploads, surveys, content caching, seeders, and date parsing.

> Some environment-specific tests (for example video/booklet upload tests) may depend on local storage configuration and available PHP extensions.

---

## Deployment notes

1. Set `APP_ENV=production` and `APP_DEBUG=false`.
2. Use a strong `APP_KEY` (`php artisan key:generate`).
3. Point the web server **DocumentRoot** at the `public` directory.
4. Configure a real database and run `php artisan migrate --force`.
5. **Do not run `db:seed` casually in production** — it purges the database.
6. Run `php artisan storage:link` and verify permissions on `storage/` and `bootstrap/cache/`.
7. Build assets with `npm ci && npm run build`.
8. Update `vite.config.js` `base` and `ASSET_URL` if the app is not served from `/chenar_academy/public/build/`.
9. Configure `SMS_IR_*` for OTP login and `ZARINPAL_MERCHANT_ID` for payments.
10. Configure the `videos` disk (FTP/SFTP or local) for protected content.
11. Cache configuration and routes:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

12. Schedule regular database and media backups.
13. Remove or protect development-only endpoints such as `/fake-gateway` and `/debug-vite` before going live.
14. Serve over HTTPS so sessions and payment callbacks are secure.

---

## Troubleshooting

| Symptom | Likely cause / fix |
| --- | --- |
| `SQLSTATE[HY000] [1049] Unknown database` | Create the database and check `DB_DATABASE`. |
| Session errors on every request | Run migrations (`sessions` table) or set `SESSION_DRIVER=file` temporarily. |
| Assets return 404 | Run `npm run build`; check `ASSET_URL`, `public/build/manifest.json`, and the Vite `base` path. |
| CSS/JS changes not visible | Run `npm run dev` or rebuild; clear view/config caches. |
| OTP never arrives | Configure `SMS_IR_URL`, `SMS_IR_API_KEY`, and `SMS_IR_TEMPLATE_ID`; check `storage/logs/laravel.log`. |
| Admin login rejected | The account needs the `admin` or `super_admin` role. |
| Catalog pages are empty | Run `php artisan db:seed` (at least `CategoryTypeSeeder` and catalog seeders). |
| `ofType` / category type errors after custom queries | Use `where('type', ...)` on `Category` queries, or `category_type_id` in raw queries. |
| Protected video returns 404 | Verify the `videos` disk configuration and that the media file exists. |
| Payment stays pending in local development | Local environment uses `MockPaymentGateway`; complete the mock flow. |
| Images missing after upload | Run `php artisan storage:link` and check `storage/app/public` permissions. |

Logs are written to `storage/logs/laravel.log`.

---

## License

This project is based on Laravel, which is open-source software licensed under the [MIT license](https://opensource.org/licenses/MIT). Add a project-specific license here if one applies.
