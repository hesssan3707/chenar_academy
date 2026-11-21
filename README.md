# Chenar Academy

A Persian (RTL) educational commerce platform built with Laravel. It publishes and sells study booklets (notes), recorded video lessons, and structured courses, and ships with a customer library, a role-based admin panel, ticketing, surveys, a blog, and online payments.

The interface is Persian and right-to-left; this document is in English for developers and maintainers.

---

## About the project

Chenar Academy is an **EdTech / online education** platform for Iranian university students and exam candidates. It combines an educational content storefront with a digital delivery system: customers buy a product once and then stream it from a personal library, while admins manage content, orders, payments, and student support from one panel.

### Field of activity

| Area | What the platform does |
| --- | --- |
| Educational publishing | Distributes study booklets and lecture notes as protected digital files. |
| Online video education | Sells recorded video lessons and multi-section courses with previews. |
| Exam preparation | Targets final exams, MSc/PhD entrance exams, and university admissions. |
| Skills training | Offers specialized software training and educational webinars. |
| Digital commerce | Handles carts, coupons, discounts, taxes, and IRR/IRT pricing. |
| Academic institutions | Organizes content by institution (e.g., PNU, IAU) and subject category. |
| Student services | Provides purchase-based library access, order history, and support tickets. |

Primary users: university students, entrance-exam candidates, and educational institutions/tutors who publish content on the platform.

### Product types

The catalog is built around three purchasable types: **notes/booklets** (downloadable study material), **videos** (a single recorded lesson), and **courses** (structured sections containing multiple lessons). Products can also expose previews, files, reviews, and time-limited access, and are organized by institution and subject category.

---

## Feature highlights

**Storefront** — home page with banners and featured content, product catalog with type/institution/category filters and search, dedicated booklet (`/booklets`) and video (`/videos`) catalogs, course pages with free preview lessons, product reviews, blog, about/contact, and surveys. The public UI uses SPA-like navigation, page transitions, and a mobile-style bottom nav. Additional capabilities include product parts and previews, review moderation, banners and social links, configurable site settings, and Jalali date support in admin forms.

**Commerce** — per-user cart, checkout with coupons and tax, Zarinpal online payment, manual card-to-card payment with receipt review, and a mock gateway for local development. Purchases create time-limited product access records.

**Customer panel** (`/panel`) — library of purchased products, streaming for videos, booklets, product parts, and lessons, order history, profile/password management, and support tickets.

**Admin panel** (`/admin`) — separate admin guard and dashboard; management of users and manual access grants, categories, products, courses, booklets, videos, orders, payments, coupons, category discounts, posts, banners, social links, settings, review moderation, surveys, tickets, media, roles, and granular permissions. Admins can also scope the panel to a single user.

---

## Tech stack

| Layer | Technology |
| --- | --- |
| Backend | PHP 8.1+, Laravel 10.50 |
| Database | MySQL / MariaDB (SQLite for tests) |
| Frontend | Blade, vanilla JavaScript, custom CSS design system |
| Assets | Vite 7 + `laravel-vite-plugin` |
| Auth | Session auth, separate `admin` guard, OTP login |
| SMS | SMS.ir HTTP API |
| Payments | Zarinpal SDK, mock gateway, card-to-card |
| Dates | `morilog/jalali`, `@majidh1/jalalidatepicker` |
| Testing / style | PHPUnit 10, Laravel Pint |

No JavaScript framework is used; the frontend is server-rendered Blade enhanced by `resources/js/app.js` and `resources/js/spa.js`.

**Requirements:** PHP 8.1+ with standard Laravel extensions, Composer 2, Node.js 18+/npm, and MySQL 5.7+/MariaDB 10.3+ (or SQLite). FTP/SFTP storage, SMS.ir, and a Zarinpal merchant ID are optional and only needed for those integrations.

---

## Installation

```bash
git clone https://github.com/hesssan3707/chenar_academy.git
cd chenar_academy
composer install
copy .env.example .env       # Windows; use: cp .env.example .env on Linux/macOS
php artisan key:generate
```

Create a database, update `DB_*` in `.env` (see [Environment configuration](#environment-configuration)), then:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Open the URL printed by Artisan (usually `http://127.0.0.1:8000`). Use `npm run dev` instead of `npm run build` for hot reload.

> **Warning:** with `APP_ENV=production`, `db:seed` runs `ProductionDatabaseSeeder`, which **truncates all tables** before importing the production dataset. Never run it against a live database unless that is intentional.

### Useful commands

```bash
php artisan optimize:clear          # clear config/route/view caches
php artisan migrate:fresh --seed    # rebuild local data (destructive)
php artisan route:list              # inspect registered routes
php artisan tinker                  # interactive shell
```

If configuration or asset changes are not reflected, clear caches and rebuild: `php artisan optimize:clear && npm run build`. Ensure `storage/` and `bootstrap/cache/` are writable by the web server.

### XAMPP / subdirectory

This project is commonly served from XAMPP at `C:\xampp\htdocs\chenar_academy`. Either open `http://localhost/chenar_academy/public/` or create a virtual host whose `DocumentRoot` points to the `public` directory. Keep `APP_URL`/`ASSET_URL` consistent with the URL you use:

```env
APP_URL=http://localhost/chenar_academy/public
ASSET_URL=http://localhost/chenar_academy/public
```

`vite.config.js` hardcodes `base: '/chenar_academy/public/build/'`; update it and rebuild assets if you deploy under another path or domain.

---

## Environment configuration

Copy `.env.example` to `.env` and adjust these values.

### Core

| Variable | Description |
| --- | --- |
| `APP_NAME` | Application name shown in the UI and emails. |
| `APP_ENV` | `local`, `testing`, `staging`, or `production`. |
| `APP_KEY` | Encryption key generated by `key:generate`. |
| `APP_DEBUG` | Show detailed errors; keep `false` in production. |
| `APP_URL` / `ASSET_URL` | Base URL for URL generation and `asset()`. |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Database connection. |
| `SESSION_DRIVER` | `database` here (run migrations first). |
| `CACHE_DRIVER`, `QUEUE_CONNECTION` | `file` and `sync` by default. |
| `FILESYSTEM_DISK` | Default disk (`local`). |

### Integrations

| Variable | Description |
| --- | --- |
| `VIDEOS_FTP_HOST`, `VIDEOS_FTP_USERNAME`, `VIDEOS_FTP_PASSWORD` | FTP/SFTP access for protected video files. |
| `VIDEOS_FTP_PORT`, `VIDEOS_FTP_ROOT`, `VIDEOS_FTP_PASSIVE`, `VIDEOS_FTP_SSL`, `VIDEOS_FTP_TIMEOUT` | FTP connection options (port `21`, passive on, SSL off, 30s timeout). |
| `SMS_IR_URL`, `SMS_IR_API_KEY`, `SMS_IR_TEMPLATE_ID` | SMS.ir credentials; all three are required for OTP login. |
| `ZARINPAL_MERCHANT_ID` | Zarinpal merchant ID for online payments. |

The `videos` disk in `config/filesystems.php` uses the FTP variables; leave them empty to keep videos on a local disk. Mail uses the standard Laravel `MAIL_*` variables.

Payment gateway selection (`AppServiceProvider`): `APP_ENV=local` uses `MockPaymentGateway`; every other environment uses `ZarinpalGateway`, which runs in **sandbox** unless `APP_ENV=production`. Card-to-card is always available and reviewed manually by an admin.

### Application settings

Runtime options are stored in the `settings` table and edited in **Admin → Settings**. Common keys:

- Commerce: `commerce.currency`, `commerce.tax_percent`, `commerce.access_expiration_days`
- Reviews: `commerce.reviews.public`, `commerce.ratings.public`, `commerce.reviews.require_approval`
- Card-to-card: `commerce.card_to_card.card1.name` / `.number`, `commerce.card_to_card.card2.name` / `.number`
- Site: `social.instagram.url`, `social.telegram.url`, `social.youtube.url`, `theme.active`

---

## Database and seeders

Migrations in `database/migrations` create users/roles/permissions/OTP/sessions, media, catalog (`categories`, `category_types`, `products`, `product_parts`, `product_reviews`, `product_accesses`, `courses`, `course_sections`, `course_lessons`, `videos`, `booklets`), commerce (`carts`, `cart_items`, `orders`, `order_items`, `payments`, `coupons`, `coupon_redemptions`), content (`posts`, `post_blocks`, `banners`, `settings`, `social_links`), and engagement (`surveys`, `survey_responses`, `tickets`, `ticket_messages`).

| Seeder | Purpose |
| --- | --- |
| `DatabaseSeeder` | Entry point; chooses production vs. local seeding. |
| `RoleSeeder`, `UserSeeder` | Create the `admin` role and demo users. |
| `CategoryTypeSeeder` | Seeds types: `institution`, `video`, `note`, `ticket`, `post`. |
| `CategorySeeder`, `CatalogSeeder` | Seed base categories and sample catalog/content data. |
| `CsvImportSeeder` | Imports `database/customers.csv`, `products.csv`, and `orders.csv`. |
| `ProductionDatabaseSeeder` | Purges all tables, then runs the production seeders below. |
| `ProductionCategorySeeder`, `ProductionUserSeeder`, `ProductionProductSeeder`, `ProductionOrderSeeder` | Build the production dataset (plus `ProductionSeedData*`). |

`db:seed` runs `ProductionDatabaseSeeder` when `APP_ENV=production`; otherwise it runs `RoleSeeder`, `UserSeeder`, `CategoryTypeSeeder`, `CatalogSeeder`, and `CsvImportSeeder`. CSVs under `database/` contain Persian content; missing files are skipped.

### Domain model

| Model(s) | Responsibility |
| --- | --- |
| `Product` | Sellable item (`note`, `video`, or `course`) with pricing, discounts, categories, institution, media, parts, reviews, and accesses. |
| `Category` / `CategoryType` | Typed categories mapped through `category_type_id`. |
| `Course` → `CourseSection` → `CourseLesson` | Structured course content; lessons can be free previews. |
| `Video` / `Booklet` | Type-specific product details (video source, booklet files, previews). |
| `Cart` / `CartItem` | Active per-user cart and line items. |
| `Order` / `OrderItem` / `Payment` | Orders, purchased lines, and gateway or card-to-card payments. |
| `Coupon` / `CouponRedemption` | Discount codes and per-user usage tracking. |
| `ProductAccess` | Grants a user library access, optionally until an expiry date. |
| `Post` / `PostBlock` | Blog posts with block-based content. |
| `Banner`, `Setting`, `SocialLink` | Site content and runtime configuration. |
| `Survey` / `SurveyResponse` | Surveys and submitted answers. |
| `Ticket` / `TicketMessage` | Support conversations. |
| `Media` | Uploaded files on public or protected disks. |
| `User`, `Role`, `Permission`, `OtpCode` | Accounts, authorization, and OTP login. |

### Category types (important)

`categories` has no `type` column; it references `category_types` via `category_type_id`.

- `App\Models\Category` exposes a `type` accessor/setter, and its `CategoryBuilder` maps `where('type', ...)` / `whereIn('type', [...])` to `category_type_id`. The key `course` normalizes to `video`.
- **Raw queries bypass the builder.** In `DB::table(...)`, raw SQL, `select('type')`, `orderBy('type')`, and validation rules, use `category_type_id` with `Category::typeId('...')`.
- Type keys: `institution`, `video`, `note`, `ticket`, `post`.

---

## Accounts and authentication

| Role | Phone | Password |
| --- | --- | --- |
| Admin (dev) | `09377947853` | `12345678` |
| Admin (dev) | `09211099564` | `12345678` |
| Regular user (dev) | `09120000001` | `password` |
| Admin (production seeder) | `09100000000` | none — OTP only |

Production customers are imported from `customers.csv`. Customer login is `/login`; admin login is `/admin/login`.

- Regular users use the `web` guard and are limited to `/panel`; admins use a separate `admin` guard and must have the `admin` or `super_admin` role.
- Login supports phone + password or phone + OTP. Registration, login, password reset, and admin login can all use OTP.
- OTP codes are stored in `otp_codes`, rate-limited, and consumed on success. They require the SMTP/SMS.ir settings above.
- Access is enforced by `EnsureRegularUser`, `EnsureAdminPanelAccess`, and `AdminUserScope`; admin routes also use `admin.panel`, `admin.scope`, and `admin.flash`.

---

## Commerce and payments

1. Add products to the cart (`/cart`) and open `/checkout` (authentication required).
2. Optionally apply a coupon, then choose a payment method:
   - **Zarinpal** — creates a `Payment` and redirects to the gateway; the callback verifies it and finalizes the order.
   - **Card-to-card** — shows configured card numbers, accepts a receipt, and creates a `pending_review` order for admin approval.
3. On success, `ProductAccess` records grant library access for `commerce.access_expiration_days` (or indefinitely when unset).
4. Order lifecycle: `pending` → `pending_review` (card-to-card) or `initiated` (gateway) → `paid` / `failed` → `checked_out`, `rejected`, or `cancelled`.

Payments are implemented in `app/Services/Payment` (`PaymentGatewayInterface`, `ZarinpalGateway`, `MockPaymentGateway`). Coupons support usage limits, per-user redemption tracking, and expiration; admin discounts apply to products or entire categories; prices support IRR/IRT via `App\Support\Currency`.

### Typical flows

**Customer purchase:** browse a catalog → open a product → register or log in (password or OTP) → add to cart → checkout → apply a coupon → pay online or upload a card-to-card receipt → order becomes `paid` (or `pending_review`) → product appears in the panel library → stream content or open a support ticket.

**Content admin:** create a product (`note`, `video`, or `course`) → assign categories and institution → set price/discount and upload media → publish → moderate reviews, process orders and payments, and manage users or tickets. Access can also be granted manually from the user detail page.

---

## Media, theming, and permissions

- **Media:** public covers/thumbnails use the `public` disk (`storage:link` required); full videos, previews, and booklets use the `videos` disk (FTP/SFTP or local). Videos may be uploads or external `video_url` values normalized by `App\Support\VideoEmbedHelper`.
- **Streaming:** protected endpoints are `/panel/library/{product}/stream`, `/panel/library/{product}/booklet/stream`, `/panel/library/{product}/parts/{part}/stream`, and `/panel/library/{product}/lessons/{lesson}/stream`; public previews use `/products/{slug}/preview` and the course lesson preview route.
- **Themes:** `config/theme.php` offers `default`, `light`, `midnight`, `sand`, `graphite`, and `wood`. The active theme is stored as `theme.active` in `settings`, resolved by `App\Theme\ThemeManager` (60s cache), applied via `data-theme`, and changeable in **Admin → Settings**. The design system lives in `resources/css/ds/`.
- **Permissions:** admin routes use `admin.permission:<key>`. Roles and permissions live in `roles`, `permissions`, `role_permissions`, and `user_roles`; manage them in **Admin → Roles/Permissions**. Keys: `admin.banners`, `admin.booklets`, `admin.categories`, `admin.coupons`, `admin.courses`, `admin.discounts`, `admin.media`, `admin.orders`, `admin.payments`, `admin.permissions`, `admin.posts`, `admin.products`, `admin.reviews`, `admin.roles`, `admin.settings`, `admin.social_links`, `admin.surveys`, `admin.tickets`, `admin.users`, `admin.videos`.

---

## Project structure

```text
app/
├── Http/Controllers/     # Admin, Auth, Blog, Catalog, Commerce, Page, Panel
├── Http/Middleware/      # Auth, admin access, scoping, session cookie
├── Models/               # Eloquent models
├── Providers/            # Service, auth, route, theme providers
├── Services/Payment/     # Gateway implementations
├── Support/              # Currency and video embed helpers
└── Theme/                # ThemeManager
config/                   # Laravel config + theme.php
database/                 # migrations, seeders, customers/products/orders CSV
resources/
├── css/                  # app, admin, spa, design-system styles
├── js/                   # app.js, spa.js, bootstrap.js
└── views/
    ├── admin/            # panel modules
    ├── auth/             # login, register, password reset
    ├── blog/             # post index and detail
    ├── catalog/          # products, booklets, videos, courses
    ├── commerce/         # cart, checkout, payment screens
    ├── layouts/          # app, spa, admin layouts
    ├── pages/            # about, contact
    └── panel/            # customer library, orders, tickets
routes/web.php            # All web routes
tests/                    # Feature and unit tests
```

---

## Routes

**Public:** `/` (home), `/about`, `/contact` (GET/POST), `/products` (filters, search, pagination), `/products/{slug}` and `/preview`, `POST /products/{slug}/reviews`, `/notes`, `/booklets`, `/videos`, `/courses/{slug}` and `/courses/{slug}/lessons/{lesson}/preview`, `/blog` and `/blog/{slug}`, `POST /surveys/{survey}/responses`, `/media/{media}/stream`. `/products/all` and `/courses` both 301-redirect to `/products`.

**Auth:** `/login`, `/register`, `/forgot-password`, `POST /otp/send`, `POST /logout`, and `/admin/login`.

**Customer panel** (`auth` + `regular.user`): `/panel` → library, `/panel/profile`, `PUT /panel/profile/password`, `/panel/library` and its product/video/booklet/part/lesson stream endpoints, `/panel/orders`, and `/panel/tickets` (plus `POST /panel/tickets/{ticket}/close`).

**Commerce:** `/cart` and `/cart/items`, plus `/checkout` with `/coupon`, `/pay`, `/card-to-card`, and `/checkout/zarinpal/{payment}/callback`.

**Admin** (`auth:admin` + admin middleware): `/admin` dashboard; resources for `users`, `categories`, `products`, `courses`, `orders`, `payments`, `coupons`, `booklets`, `videos`, `posts`, `banners`, `reviews`, `social-links`, `surveys`, `tickets`, `media`, `roles`, and `permissions`; `GET/PUT /admin/settings`; category/product discount actions; and extra actions for user accesses, card-to-card approve/reject/receipt, review approve/reject, survey results, permission bootstrap, and media WYSIWYG upload.

---

## Testing

```bash
php artisan test                 # or: vendor/bin/phpunit
php artisan test --filter=CartTest
vendor/bin/pint                  # code style
```

Tests use PHPUnit 10 with in-memory SQLite (`phpunit.xml`) and cover auth/OTP, access control, cart/checkout, coupons and discounts, catalog filters, panel library/orders/tickets, admin CRUD, uploads, surveys, caching, seeders, and date parsing. Some upload tests depend on local storage configuration and PHP extensions.

---

## Deployment notes

1. Set `APP_ENV=production` and `APP_DEBUG=false`; generate a strong `APP_KEY`.
2. Point the web server `DocumentRoot` at `public/` and serve over HTTPS.
3. Run `php artisan migrate --force`; **do not** seed production casually (it purges data).
4. Run `php artisan storage:link`, then check `storage/` and `bootstrap/cache/` permissions.
5. Build assets with `npm ci && npm run build`; update the Vite `base` and `ASSET_URL` for the target path.
6. Configure `SMS_IR_*` for OTP, `ZARINPAL_MERCHANT_ID` for payments, and the `videos` disk for protected content.
7. Cache config, routes, and views: `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
8. Remove or protect development-only endpoints such as `/fake-gateway` and `/debug-vite`.
9. Schedule regular database and media backups.

---

## Troubleshooting

| Symptom | Fix |
| --- | --- |
| `Unknown database` | Create the database and check `DB_DATABASE`. |
| Session errors | Run migrations (`sessions` table) or set `SESSION_DRIVER=file` temporarily. |
| Assets 404 / stale CSS | Run `npm run build` (or `npm run dev`); check `ASSET_URL`, `public/build/manifest.json`, and the Vite `base`. |
| OTP never arrives | Set the `SMS_IR_*` variables and check `storage/logs/laravel.log`. |
| Admin login rejected | The account needs the `admin` or `super_admin` role. |
| Empty catalog | Run `php artisan db:seed` (at least `CategoryTypeSeeder` and catalog seeders). |
| Category type errors | Use `where('type', ...)` on `Category` queries, or `category_type_id` in raw queries. |
| Protected video 404 | Check the `videos` disk configuration and that the file exists. |

Logs are written to `storage/logs/laravel.log`.

---

## License

Built on Laravel, open-source under the [MIT license](https://opensource.org/licenses/MIT). Add a project-specific license if applicable.
