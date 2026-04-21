<?php

use App\Http\Controllers\CertificateController;
use App\Http\Controllers\Client\ClientPatientController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\VisitController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

/*
 * Dynamic SEO sitemap. Generated from the public-facing routes only;
 * authenticated areas are excluded (they also appear in robots.txt as
 * Disallow).
 */
Route::get('/sitemap.xml', function () {
    $now = now()->toAtomString();
    $urls = [
        ['loc' => url('/'),         'priority' => '1.0', 'changefreq' => 'weekly'],
        ['loc' => url('/login'),    'priority' => '0.5', 'changefreq' => 'yearly'],
        ['loc' => url('/register'), 'priority' => '0.6', 'changefreq' => 'yearly'],
    ];

    $xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>{$u['loc']}</loc>\n";
        $xml .= "    <lastmod>{$now}</lastmod>\n";
        $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$u['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>' . "\n";

    return response($xml, 200)
        ->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

/*
 * The generic "dashboard" route that Breeze links to after login.
 * We keep the name "dashboard" so Breeze's redirects keep working,
 * but we forward the user to the dashboard matching their role.
 */
Route::get('/dashboard', [DashboardController::class, 'redirect'])
    ->middleware(['auth'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile',    [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile',  [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
 * -------------------------------------------------------------------
 *  ADMIN
 * -------------------------------------------------------------------
 */
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

        // Patient Records (full CRUD for admin)
        Route::get('/patients',                 [PatientController::class, 'index'])->name('patients.index');
        Route::get('/patients/create',          [PatientController::class, 'create'])->name('patients.create');
        Route::post('/patients',                [PatientController::class, 'store'])->name('patients.store');
        Route::get('/patients/{patient}',       [PatientController::class, 'show'])->name('patients.show');
        Route::get('/patients/{patient}/edit',  [PatientController::class, 'edit'])->name('patients.edit');
        Route::match(['put', 'patch'], '/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
        Route::delete('/patients/{patient}',    [PatientController::class, 'destroy'])->name('patients.destroy');

        Route::get('/visits',            [VisitController::class, 'index'])->name('visits.index');
        Route::get('/visits/create',     [VisitController::class, 'create'])->name('visits.create');
        Route::get('/visits/{id}',       [VisitController::class, 'show'])->name('visits.show');

        Route::get('/certificates',        [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/create', [CertificateController::class, 'create'])->name('certificates.create');
        Route::get('/certificates/{id}',   [CertificateController::class, 'show'])->name('certificates.show');

        Route::get('/referrals',         [ReferralController::class, 'index'])->name('referrals.index');
        Route::get('/referrals/create',  [ReferralController::class, 'create'])->name('referrals.create');
        Route::get('/referrals/{id}',    [ReferralController::class, 'show'])->name('referrals.show');

        Route::get('/inventory',         [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/create',  [InventoryController::class, 'create'])->name('inventory.create');
        Route::get('/inventory/{id}',    [InventoryController::class, 'show'])->name('inventory.show');
    });

/*
 * -------------------------------------------------------------------
 *  STAFF
 * -------------------------------------------------------------------
 */
Route::middleware(['auth', 'staff'])
    ->prefix('staff')
    ->name('staff.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'staff'])->name('dashboard');

        // Patient Records (staff: view, add, update - no destroy)
        Route::get('/patients',                 [PatientController::class, 'index'])->name('patients.index');
        Route::get('/patients/create',          [PatientController::class, 'create'])->name('patients.create');
        Route::post('/patients',                [PatientController::class, 'store'])->name('patients.store');
        Route::get('/patients/{patient}',       [PatientController::class, 'show'])->name('patients.show');
        Route::get('/patients/{patient}/edit',  [PatientController::class, 'edit'])->name('patients.edit');
        Route::match(['put', 'patch'], '/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');

        Route::get('/visits',            [VisitController::class, 'index'])->name('visits.index');
        Route::get('/visits/create',     [VisitController::class, 'create'])->name('visits.create');
        Route::get('/visits/{id}',       [VisitController::class, 'show'])->name('visits.show');

        Route::get('/certificates',        [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/create', [CertificateController::class, 'create'])->name('certificates.create');
        Route::get('/certificates/{id}',   [CertificateController::class, 'show'])->name('certificates.show');

        Route::get('/referrals',         [ReferralController::class, 'index'])->name('referrals.index');
        Route::get('/referrals/create',  [ReferralController::class, 'create'])->name('referrals.create');
        Route::get('/referrals/{id}',    [ReferralController::class, 'show'])->name('referrals.show');

        Route::get('/inventory',         [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/create',  [InventoryController::class, 'create'])->name('inventory.create');
        Route::get('/inventory/{id}',    [InventoryController::class, 'show'])->name('inventory.show');
    });

/*
 * -------------------------------------------------------------------
 *  CLIENT (sees only their own data)
 * -------------------------------------------------------------------
 */
Route::middleware(['auth', 'client'])
    ->prefix('client')
    ->name('client.')
    ->group(function () {
        Route::get('/dashboard',  [DashboardController::class, 'client'])->name('dashboard');

        // Client can only see their own patient record (singular resource).
        Route::get('/my-record', [ClientPatientController::class, 'show'])->name('my-record');

        Route::get('/visits',            [VisitController::class, 'index'])->name('visits.index');
        Route::get('/visits/{id}',       [VisitController::class, 'show'])->name('visits.show');

        Route::get('/certificates',      [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/{id}', [CertificateController::class, 'show'])->name('certificates.show');
    });

require __DIR__.'/auth.php';
