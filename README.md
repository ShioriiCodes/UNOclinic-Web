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

### `patients`
| id | user_id (FK -> users, unique, nullable) | patient_type (student/faculty/personnel) | first_name | middle_name | last_name | suffix | sex | birth_date | civil_status | contact_number | email | address | department_or_course | student_or_employee_id (unique, nullable) | emergency_contact_name | emergency_contact_number | blood_type | allergies | medical_history | profile_photo | created_by | updated_by | timestamps |

Relationships:
- `User belongsTo Role`
- `User hasOne ClientProfile`
- `User hasOne Patient` (a client user is linked to at most one patient record)
- `Patient belongsTo User` (nullable), plus `creator` / `updater` audit relations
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

### 6.1 Database setup (XAMPP, local dev)

```bash
# 1. Start Apache AND MySQL in the XAMPP Control Panel.

# 2. Create the `unoclinic` database.
#    Option A - phpMyAdmin (http://localhost/phpmyadmin):
#      Click "New" in the left sidebar, type "unoclinic",
#      pick "utf8mb4_unicode_ci", click Create.
#    Option B - SQL:
#      CREATE DATABASE unoclinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 3. Configure .env (these are the defaults for XAMPP).
#    Only edit if your MySQL runs on a non-standard port.
#      APP_URL=http://127.0.0.1:8000
#      DB_CONNECTION=mysql
#      DB_HOST=127.0.0.1
#      DB_PORT=3306
#      DB_DATABASE=unoclinic
#      DB_USERNAME=root
#      DB_PASSWORD=

# 4. Install PHP dependencies + app key (first-time only).
composer install
php artisan key:generate      # skip if APP_KEY is already set

# 5. Force Laravel to pick up .env changes.
php artisan config:clear
php artisan cache:clear

# 6. Run migrations and demo seed data.
php artisan migrate --seed

# 7. Start the dev server.
php artisan serve
```

Open http://127.0.0.1:8000.

### 6.2 Default accounts (from the seeder)
| Role   | Email                    | Password      |
| ------ | ------------------------ | ------------- |
| Admin  | admin@unoclinic.test     | `password123` |
| Staff  | staff@unoclinic.test     | `password123` |
| Client | client@unoclinic.test    | `password123` |

On login, users are forwarded to:
- `/admin/dashboard`  (admins)
- `/staff/dashboard`  (staff)
- `/client/dashboard` (clients) — has a linked demo patient record at `/client/my-record`

### 6.3 Verifying the database connection

```bash
# This lists every migration and its Ran/Pending status.
# Running it successfully is proof that the DB connection works.
php artisan migrate:status
```

> **Note on `php artisan db:show`:** XAMPP ships MariaDB (currently 10.4.x),
> not the real MySQL server. `db:show` tries to read `performance_schema.session_status`,
> which MariaDB does not expose, and errors out. This is a **cosmetic diagnostic
> bug only** — it does not mean the connection is broken. Use `migrate:status`
> (above) or Tinker (`php artisan tinker` → `DB::selectOne('select version() as v')`)
> to confirm. The app itself uses standard SQL that works on MariaDB and MySQL
> identically.

### 6.4 `config:clear` vs `config:cache`

| Command                       | When to use it |
|-------------------------------|----------------|
| `php artisan config:clear`    | After editing `.env` in **development**. Drops any cached config so new values are read live. |
| `php artisan cache:clear`     | After changing seeded data, switching DB, or when debugging stale state. |
| `php artisan config:cache`    | On **production / shared hosting** only, after you've uploaded the final `.env`. Compiles one fast file. Re-run after any later `.env` change. |

### 6.5 Troubleshooting (XAMPP-specific)

| Symptom | What to check |
|--------|----------------|
| `SQLSTATE[HY000] [2002] No connection could be made` | The MySQL service is **not running** in the XAMPP Control Panel. Start it. |
| `could not find driver` | `pdo_mysql` is not enabled in `C:\xampp\php\php.ini`. Uncomment `extension=pdo_mysql` and restart Apache. |
| `Access denied for user 'root'@'localhost'` | XAMPP default is empty password. Set `DB_PASSWORD=` (blank) in `.env`. If you changed the root password in phpMyAdmin, put that value here. |
| `Unknown database 'unoclinic'` | Database not created yet — see step 2 above. |
| Port 3306 is already in use | Another service (MySQL Server, WSL, Docker) is grabbing it. Either stop that service, or change XAMPP's MySQL port to e.g. `3307` and set `DB_PORT=3307` in `.env`. |
| `.env` edits not taking effect | Old config is cached. Run `php artisan config:clear`. |
| `Base table or view not found` on `db:show` | Harmless — see note in §6.3. |
| `Table 'migrations' doesn't exist in engine` (rare) | Orphaned InnoDB metadata. Stop MariaDB, delete `C:\xampp\mysql\data\unoclinic\` manually, restart, recreate the DB, `php artisan migrate --seed`. |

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

## 7.1 Password reset via Brevo SMTP

UNOclinic uses Laravel's built-in forgot/reset password flow for **all roles**
(admin, staff, client) through the same auth routes and `users` table.

Configure SMTP in `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=YOUR_BREVO_SMTP_LOGIN
MAIL_PASSWORD=YOUR_BREVO_SMTP_PASSWORD
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=YOUR_VERIFIED_BREVO_SENDER_EMAIL
MAIL_FROM_NAME="${APP_NAME}"
```

After editing `.env`, run:

```bash
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

For full setup + testing steps, see `docs/PASSWORD_RESET_BREVO.md`.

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
