# UNOclinic

A Web-Based Clinic Management System (capstone project).

- Framework: **Laravel 12** + **Blade** templates
- Auth: **Laravel Breeze** (Blade stack)
- Database: **MySQL** (ready for deployment on InfinityFree shared hosting)
- UI: **Custom CSS only** (no Bootstrap / no Tailwind)

---

## 1. Design system

Defined in `public/css/style.css`:

| Token                | Color    |
| -------------------- | -------- |
| `--primary`          | `#F97316` (Orange - main brand) |
| `--primary-hover`    | `#EA580C` |
| `--accent`           | `#0F4C81` (Blue - links/accents) |
| `--accent-hover`     | `#0C3A63` |
| `--bg`               | `#F9FAFB` |
| `--sidebar`          | `#1F2937` |
| `--text-primary`     | `#111827` |
| `--text-secondary`   | `#6B7280` |
| `--border`           | `#E5E7EB` |

Reusable classes: `.btn-primary`, `.btn-accent`, `.btn-outline`, `.btn-danger`,
`.card`, `.sidebar`, `.topbar`, `.uno-table`, `.badge-primary`, `.badge-accent`,
`.alert-*`, `.form-control`, `.row` / `.col-4/6/8/12`.

---

## 2. Project structure (key files)

```
app/
  Http/
    Controllers/
      Auth/                       <- Breeze auth controllers
      Module/
        BaseModuleController.php  <- shared base for clinic modules
      CertificateController.php
      DashboardController.php     <- role-based dashboard routing
      InventoryController.php
      PatientController.php
      ProfileController.php
      ReferralController.php
      VisitController.php
    Middleware/
      AdminMiddleware.php
      ClientMiddleware.php
      StaffMiddleware.php
  Models/
    ClientProfile.php
    Role.php
    User.php

bootstrap/
  app.php                         <- middleware aliases: admin / staff / client

database/
  migrations/
    0000_01_01_000000_create_roles_table.php
    0001_01_01_000000_create_users_table.php           (role_id FK added)
    0001_01_01_000003_create_client_profiles_table.php
    ...
  seeders/
    DatabaseSeeder.php            <- seeds admin, staff, client test users
    RoleSeeder.php

public/
  css/style.css                   <- global stylesheet with CSS variables

resources/views/
  admin/        (dashboard + patients/visits/certificates/referrals/inventory)
  staff/        (same set)
  client/       (dashboard + my-visits + my-certificates)
  auth/         (login, register, forgot/reset/confirm password, verify-email)
  profile/      (edit + partials)
  layouts/
    uno.blade.php    <- main sidebar + topbar layout  (@extends)
    app.blade.php    <- slot layout used by profile   (<x-app-layout>)
    guest.blade.php  <- auth-pages layout
  partials/
    module-placeholder.blade.php
  welcome.blade.php

routes/
  web.php                         <- role-grouped routes (admin, staff, client)
  auth.php                        <- Breeze auth routes
```

---

## 3. Database schema

### `roles`
| id | name (admin / staff / client) | timestamps |

### `users`
| id | name | email (unique) | password | role_id (FK -> roles) | email_verified_at | remember_token | timestamps |

### `client_profiles`
| id | user_id (FK -> users, cascade) | student_id (nullable) | course_or_position | contact_number | address | timestamps |

Relationships:
- `User belongsTo Role`
- `User hasOne ClientProfile`
- `Role hasMany User`
- `ClientProfile belongsTo User`

---

## 4. Role-based access

Middleware aliases registered in `bootstrap/app.php`:

```php
$middleware->alias([
    'admin'  => \App\Http\Middleware\AdminMiddleware::class,
    'staff'  => \App\Http\Middleware\StaffMiddleware::class,
    'client' => \App\Http\Middleware\ClientMiddleware::class,
]);
```

Access rules:
- **Admin** - full access. Can see everything in `/admin/*`. Admin also satisfies `staff` middleware.
- **Staff** - limited clinic access via `/staff/*` (patients, visits, certificates, referrals, inventory).
- **Client** - only their own data via `/client/*` (my visits, my certificates).

Route groups (excerpt):

```php
Route::middleware(['auth','admin'])->prefix('admin')->name('admin.')->group(...);
Route::middleware(['auth','staff'])->prefix('staff')->name('staff.')->group(...);
Route::middleware(['auth','client'])->prefix('client')->name('client.')->group(...);
```

The named route `dashboard` (used by Breeze after login) is redirected to the
user's role dashboard via `DashboardController::redirect`.

### Security rules enforced by design
1. Registration always assigns the **client** role; admins/staff must be created
   manually (e.g. via seeder, Artisan tinker, or a future Admin UI).
2. Client routes do not expose admin/staff data (mounted under `/client/*`).
3. Certificate download approval gate: add this in `CertificateController@download`
   when you wire it up -
   ```php
   abort_unless($certificate->status === 'approved', 403);
   ```
   The placeholder views already note "must be approved before download".
4. Staff cannot create Admin users (enforce in any future "Create User" form by
   restricting the role options to staff/client when the current user is not an
   admin).

---

## 5. Prerequisites

- PHP >= 8.2 with these extensions enabled:
  `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `curl`, `tokenizer`, `xml`, `bcmath`, `ctype`
- Composer
- Node.js + npm (only needed if you still want `npm run build`; Breeze bundled
  Vite but this project uses plain CSS, so it's not strictly required)
- MySQL 5.7+ / MariaDB (for local dev or shared hosting)

### If you use XAMPP on Windows
Make sure:
1. `C:\xampp\php\php.ini` exists and uncomments these lines:
   ```
   extension=curl
   extension=fileinfo
   extension=mbstring
   extension=mysqli
   extension=openssl
   extension=pdo_mysql
   ```
2. The MySQL / MariaDB service is started (via XAMPP Control Panel).

---

## 6. Install and run

```bash
# 1. Copy env and set your DB credentials
cp .env.example .env       # or keep the existing .env
php artisan key:generate   # if APP_KEY is empty

# 2. Create the database
#    In phpMyAdmin (http://localhost/phpmyadmin) or mysql CLI:
#    CREATE DATABASE unoclinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 3. Run migrations + seeders
php artisan migrate --seed

# 4. Start the dev server
php artisan serve
```

Open http://127.0.0.1:8000.

### Default accounts (from the seeder)
| Role   | Email                    | Password   |
| ------ | ------------------------ | ---------- |
| Admin  | admin@unoclinic.test     | `password123` |
| Staff  | staff@unoclinic.test     | `password123` |
| Client | client@unoclinic.test    | `password123` |

On login, users are forwarded to:
- `/admin/dashboard`  (admins)
- `/staff/dashboard`  (staff)
- `/client/dashboard` (clients)

---

## 7. Deploying to InfinityFree (shared hosting)

1. Run `composer install --no-dev --optimize-autoloader` locally.
2. Upload the project to your htdocs.
3. On InfinityFree, point the domain's document root to `public/`.
   (If you can't, move the contents of `public/` to the web root and edit
   `public/index.php` paths accordingly.)
4. Create a MySQL DB in the InfinityFree control panel and update `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=sqlXXX.infinityfree.com
   DB_PORT=3306
   DB_DATABASE=if0_xxxxxxx_unoclinic
   DB_USERNAME=if0_xxxxxxx
   DB_PASSWORD=********
   ```
5. Set `APP_ENV=production`, `APP_DEBUG=false`, and regenerate cached config:
   ```
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
6. Run `php artisan migrate --seed` via SSH (or via an import SQL dump).

---

## 8. Next steps (left as feature work)

- Implement real Patient / Visit / Certificate / Referral / Inventory models
  (the views and routes are scaffolded in `admin/*` and `staff/*`).
- Certificate approval workflow (`status` column + admin approval page).
- Admin UI to create staff/other admin users.
- Audit log for clinic actions.

---

## 9. Quick reference - project files I generated

- 3 middleware, 1 base module controller + 5 module controllers, 1 dashboard
  controller, 3 models, 3 migrations (roles, users-update, client_profiles),
  2 seeders, 1 global CSS, 1 master layout + 2 derived layouts, 1 partial,
  3 role dashboards, 15 admin module views, 15 staff module views,
  4 client module views, 6 auth views, 3 profile partials + 1 edit, welcome.
