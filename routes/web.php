<?php

use App\Http\Controllers\CertificateController;
use App\Http\Controllers\Client\ClientCertificateController;
use App\Http\Controllers\Client\ClientPatientController;
use App\Http\Controllers\Client\ClientProfileController;
use App\Http\Controllers\Client\ClientReferralController;
use App\Http\Controllers\Client\ClientServiceRequestController;
use App\Http\Controllers\Client\ClientVisitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryItemController;
use App\Http\Controllers\InventoryStockController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientHealthMonitoringController;
use App\Http\Controllers\PatientSectionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UserManagementController;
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
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');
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
        Route::get('/patients/{patient}/print-student-health-record', [PatientController::class, 'printStudentHealthRecord'])->name('patients.print-student-health-record');
        Route::get('/patients/{patient}/edit',  [PatientController::class, 'edit'])->name('patients.edit');
        Route::match(['put', 'patch'], '/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
        Route::delete('/patients/{patient}',    [PatientController::class, 'destroy'])->name('patients.destroy');

        /* Student Health Record — repeating sub-records (append + delete). */
        Route::post  ('/patients/{patient}/parents',                  [PatientSectionController::class, 'storeParent'])->name('patients.parents.store');
        Route::delete('/patients/{patient}/parents/{parent}',         [PatientSectionController::class, 'destroyParent'])->name('patients.parents.destroy');
        Route::post  ('/patients/{patient}/guardians',                [PatientSectionController::class, 'storeGuardian'])->name('patients.guardians.store');
        Route::delete('/patients/{patient}/guardians/{guardian}',     [PatientSectionController::class, 'destroyGuardian'])->name('patients.guardians.destroy');
        Route::post  ('/patients/{patient}/medical-history',          [PatientSectionController::class, 'storeMedicalHistory'])->name('patients.history.store');
        Route::delete('/patients/{patient}/medical-history/{history}',[PatientSectionController::class, 'destroyMedicalHistory'])->name('patients.history.destroy');
        Route::post  ('/patients/{patient}/allergies',                [PatientSectionController::class, 'storeAllergy'])->name('patients.allergies.store');
        Route::delete('/patients/{patient}/allergies/{allergy}',      [PatientSectionController::class, 'destroyAllergy'])->name('patients.allergies.destroy');
        Route::post  ('/patients/{patient}/medications',              [PatientSectionController::class, 'storeMedication'])->name('patients.medications.store');
        Route::delete('/patients/{patient}/medications/{medication}', [PatientSectionController::class, 'destroyMedication'])->name('patients.medications.destroy');
        Route::post  ('/patients/{patient}/hospitalizations',                   [PatientSectionController::class, 'storeHospitalization'])->name('patients.hospitalizations.store');
        Route::delete('/patients/{patient}/hospitalizations/{hospitalization}', [PatientSectionController::class, 'destroyHospitalization'])->name('patients.hospitalizations.destroy');

        /* Periodic Health Monitoring (Section I) — full CRUD, admin-only destroy. */
        Route::get   ('/patients/{patient}/monitorings/create',              [PatientHealthMonitoringController::class, 'create'])->name('patients.monitorings.create');
        Route::post  ('/patients/{patient}/monitorings',                     [PatientHealthMonitoringController::class, 'store'])->name('patients.monitorings.store');
        Route::get   ('/patients/{patient}/monitorings/{monitoring}/edit',   [PatientHealthMonitoringController::class, 'edit'])->name('patients.monitorings.edit');
        Route::match (['put', 'patch'], '/patients/{patient}/monitorings/{monitoring}', [PatientHealthMonitoringController::class, 'update'])->name('patients.monitorings.update');
        Route::delete('/patients/{patient}/monitorings/{monitoring}',        [PatientHealthMonitoringController::class, 'destroy'])->name('patients.monitorings.destroy');

        // Clinic Visits (full CRUD for admin)
        Route::get('/visits',                  [VisitController::class, 'index'])->name('visits.index');
        Route::get('/visits/create',           [VisitController::class, 'create'])->name('visits.create');
        Route::post('/visits',                 [VisitController::class, 'store'])->name('visits.store');
        Route::get('/visits/{visit}',          [VisitController::class, 'show'])->name('visits.show');
        Route::get('/visits/{visit}/print-client-form', [VisitController::class, 'printClientForm'])->name('visits.print-client-form');
        Route::get('/visits/{visit}/edit',     [VisitController::class, 'edit'])->name('visits.edit');
        Route::match(['put', 'patch'], '/visits/{visit}', [VisitController::class, 'update'])->name('visits.update');

        // Health Certificates — admin has full CRUD + approve/reject/release.
        Route::get('/certificates',                 [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/create',          [CertificateController::class, 'create'])->name('certificates.create');
        Route::post('/certificates',                [CertificateController::class, 'store'])->name('certificates.store');
        Route::get('/certificates/{certificate}',   [CertificateController::class, 'show'])->name('certificates.show');
        Route::get('/certificates/{certificate}/print-health-clearance', [CertificateController::class, 'printHealthClearance'])->name('certificates.print-health-clearance');
        Route::get('/certificates/{certificate}/print-referral-medical-certificate', [CertificateController::class, 'printReferralMedicalCertificate'])->name('certificates.print-referral-medical-certificate');
        Route::get('/certificates/{certificate}/edit', [CertificateController::class, 'edit'])->name('certificates.edit');
        Route::match(['put', 'patch'], '/certificates/{certificate}', [CertificateController::class, 'update'])->name('certificates.update');
        Route::post('/certificates/{certificate}/approve', [CertificateController::class, 'approve'])->name('certificates.approve');
        Route::post('/certificates/{certificate}/reject',  [CertificateController::class, 'reject'])->name('certificates.reject');
        Route::post('/certificates/{certificate}/release', [CertificateController::class, 'release'])->name('certificates.release');

        // Download-control (admin only): gate clients in/out of the file.
        Route::post('/certificates/{certificate}/enable-download',  [CertificateController::class, 'enableDownload'])->name('certificates.enable-download');
        Route::post('/certificates/{certificate}/disable-download', [CertificateController::class, 'disableDownload'])->name('certificates.disable-download');
        Route::get ('/certificates/{certificate}/download',         [CertificateController::class, 'adminDownload'])->name('certificates.download');

        // Referrals (full CRUD for admin + workflow transitions)
        Route::get('/referrals',                 [ReferralController::class, 'index'])->name('referrals.index');
        Route::get('/referrals/create',          [ReferralController::class, 'create'])->name('referrals.create');
        Route::post('/referrals',                [ReferralController::class, 'store'])->name('referrals.store');
        Route::get('/referrals/{referral}',      [ReferralController::class, 'show'])->name('referrals.show');
        Route::get('/referrals/{referral}/print-medical', [ReferralController::class, 'printReferralMedical'])->name('referrals.print-medical');
        Route::get('/referrals/{referral}/edit', [ReferralController::class, 'edit'])->name('referrals.edit');
        Route::match(['put', 'patch'], '/referrals/{referral}', [ReferralController::class, 'update'])->name('referrals.update');
        Route::post('/referrals/{referral}/complete',  [ReferralController::class, 'markCompleted'])->name('referrals.complete');
        Route::post('/referrals/{referral}/follow-up', [ReferralController::class, 'markForFollowUp'])->name('referrals.follow-up');

        // Service Requests — admin inbox + processing + conversion.
        Route::get ('/requests',                                [ServiceRequestController::class, 'index'])->name('requests.index');
        Route::get ('/requests/{serviceRequest}',               [ServiceRequestController::class, 'show'])->name('requests.show');
        Route::get ('/requests/{serviceRequest}/edit',          [ServiceRequestController::class, 'edit'])->name('requests.edit');
        Route::match(['put', 'patch'], '/requests/{serviceRequest}', [ServiceRequestController::class, 'update'])->name('requests.update');
        Route::post('/requests/{serviceRequest}/approve',       [ServiceRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{serviceRequest}/reject',        [ServiceRequestController::class, 'reject'])->name('requests.reject');
        Route::post('/requests/{serviceRequest}/in-progress',   [ServiceRequestController::class, 'markInProgress'])->name('requests.in-progress');
        Route::post('/requests/{serviceRequest}/complete',      [ServiceRequestController::class, 'markCompleted'])->name('requests.complete');
        Route::post('/requests/{serviceRequest}/convert-visit', [ServiceRequestController::class, 'convertToVisit'])->name('requests.convert-visit');
        Route::post('/requests/{serviceRequest}/convert-certificate', [ServiceRequestController::class, 'convertToCertificate'])->name('requests.convert-certificate');

        /*
         * Inventory Module (admin) — dashboard, alerts, batches, ledger,
         * item CRUD, and the three stock-movement flows (receive /
         * dispense / adjust). Admin may also destroy items that have
         * never had stock recorded against them.
         */
        Route::get('/inventory',              [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/alerts',       [InventoryController::class, 'alerts'])->name('inventory.alerts');
        Route::get('/inventory/batches',      [InventoryController::class, 'batches'])->name('inventory.batches');
        Route::get('/inventory/transactions', [InventoryController::class, 'transactions'])->name('inventory.transactions');

        Route::get   ('/inventory/items',              [InventoryItemController::class, 'index'])->name('inventory.items.index');
        Route::get   ('/inventory/items/create',       [InventoryItemController::class, 'create'])->name('inventory.items.create');
        Route::post  ('/inventory/items',              [InventoryItemController::class, 'store'])->name('inventory.items.store');
        Route::get   ('/inventory/items/{item}',       [InventoryItemController::class, 'show'])->name('inventory.items.show');
        Route::get   ('/inventory/items/{item}/edit',  [InventoryItemController::class, 'edit'])->name('inventory.items.edit');
        Route::match (['put', 'patch'], '/inventory/items/{item}', [InventoryItemController::class, 'update'])->name('inventory.items.update');
        Route::delete('/inventory/items/{item}',       [InventoryItemController::class, 'destroy'])->name('inventory.items.destroy');

        Route::get ('/inventory/items/{item}/receive', [InventoryStockController::class, 'receiveForm'])->name('inventory.items.receive');
        Route::post('/inventory/items/{item}/receive', [InventoryStockController::class, 'receive'])->name('inventory.items.receive.store');
        Route::post('/inventory/items/{item}/dispense',[InventoryStockController::class, 'dispense'])->name('inventory.items.dispense');
        Route::post('/inventory/items/{item}/adjust',  [InventoryStockController::class, 'adjust'])->name('inventory.items.adjust');

        /*
         * User Management / Staff Creation (admin only).
         *
         * Staff and clients have no route exposure here — the sidebar
         * likewise only renders the link for admins. Toggle-status and
         * link-patient are POST-only to prevent accidental state
         * mutations via GET.
         */
        Route::get ('/users',                     [UserManagementController::class, 'index'])->name('users.index');
        Route::get ('/users/create',              [UserManagementController::class, 'create'])->name('users.create');
        Route::get ('/users/create-staff',        [UserManagementController::class, 'createStaff'])->name('users.create-staff');
        Route::post('/users',                     [UserManagementController::class, 'store'])->name('users.store');
        Route::get ('/users/{user}',              [UserManagementController::class, 'show'])->name('users.show');
        Route::get ('/users/{user}/edit',         [UserManagementController::class, 'edit'])->name('users.edit');
        Route::match(['put', 'patch'], '/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle-status',[UserManagementController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('/users/{user}/link-patient', [UserManagementController::class, 'linkPatient'])->name('users.link-patient');
        Route::post('/users/{user}/send-reset-link', [UserManagementController::class, 'sendResetLink'])->name('users.send-reset-link');
        Route::get ('/settings', [SettingsController::class, 'index'])->name('settings');
        Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');

        // Reports (admin read-only overview)
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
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
        Route::get('/patients/{patient}/print-student-health-record', [PatientController::class, 'printStudentHealthRecord'])->name('patients.print-student-health-record');
        Route::get('/patients/{patient}/edit',  [PatientController::class, 'edit'])->name('patients.edit');
        Route::match(['put', 'patch'], '/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');

        /* Student Health Record — repeating sub-records (append + delete). */
        Route::post  ('/patients/{patient}/parents',                  [PatientSectionController::class, 'storeParent'])->name('patients.parents.store');
        Route::delete('/patients/{patient}/parents/{parent}',         [PatientSectionController::class, 'destroyParent'])->name('patients.parents.destroy');
        Route::post  ('/patients/{patient}/guardians',                [PatientSectionController::class, 'storeGuardian'])->name('patients.guardians.store');
        Route::delete('/patients/{patient}/guardians/{guardian}',     [PatientSectionController::class, 'destroyGuardian'])->name('patients.guardians.destroy');
        Route::post  ('/patients/{patient}/medical-history',          [PatientSectionController::class, 'storeMedicalHistory'])->name('patients.history.store');
        Route::delete('/patients/{patient}/medical-history/{history}',[PatientSectionController::class, 'destroyMedicalHistory'])->name('patients.history.destroy');
        Route::post  ('/patients/{patient}/allergies',                [PatientSectionController::class, 'storeAllergy'])->name('patients.allergies.store');
        Route::delete('/patients/{patient}/allergies/{allergy}',      [PatientSectionController::class, 'destroyAllergy'])->name('patients.allergies.destroy');
        Route::post  ('/patients/{patient}/medications',              [PatientSectionController::class, 'storeMedication'])->name('patients.medications.store');
        Route::delete('/patients/{patient}/medications/{medication}', [PatientSectionController::class, 'destroyMedication'])->name('patients.medications.destroy');
        Route::post  ('/patients/{patient}/hospitalizations',                   [PatientSectionController::class, 'storeHospitalization'])->name('patients.hospitalizations.store');
        Route::delete('/patients/{patient}/hospitalizations/{hospitalization}', [PatientSectionController::class, 'destroyHospitalization'])->name('patients.hospitalizations.destroy');

        /* Periodic Health Monitoring — staff may create/edit but not delete. */
        Route::get   ('/patients/{patient}/monitorings/create',              [PatientHealthMonitoringController::class, 'create'])->name('patients.monitorings.create');
        Route::post  ('/patients/{patient}/monitorings',                     [PatientHealthMonitoringController::class, 'store'])->name('patients.monitorings.store');
        Route::get   ('/patients/{patient}/monitorings/{monitoring}/edit',   [PatientHealthMonitoringController::class, 'edit'])->name('patients.monitorings.edit');
        Route::match (['put', 'patch'], '/patients/{patient}/monitorings/{monitoring}', [PatientHealthMonitoringController::class, 'update'])->name('patients.monitorings.update');

        // Clinic Visits (staff: view, add, update - no destroy)
        Route::get('/visits',                  [VisitController::class, 'index'])->name('visits.index');
        Route::get('/visits/create',           [VisitController::class, 'create'])->name('visits.create');
        Route::post('/visits',                 [VisitController::class, 'store'])->name('visits.store');
        Route::get('/visits/{visit}',          [VisitController::class, 'show'])->name('visits.show');
        Route::get('/visits/{visit}/print-client-form', [VisitController::class, 'printClientForm'])->name('visits.print-client-form');
        Route::get('/visits/{visit}/edit',     [VisitController::class, 'edit'])->name('visits.edit');
        Route::match(['put', 'patch'], '/visits/{visit}', [VisitController::class, 'update'])->name('visits.update');

        // Health Certificates — staff can author/edit; approve/release is admin-only.
        Route::get('/certificates',                 [CertificateController::class, 'index'])->name('certificates.index');
        Route::get('/certificates/create',          [CertificateController::class, 'create'])->name('certificates.create');
        Route::post('/certificates',                [CertificateController::class, 'store'])->name('certificates.store');
        Route::get('/certificates/{certificate}',   [CertificateController::class, 'show'])->name('certificates.show');
        Route::get('/certificates/{certificate}/print-health-clearance', [CertificateController::class, 'printHealthClearance'])->name('certificates.print-health-clearance');
        Route::get('/certificates/{certificate}/print-referral-medical-certificate', [CertificateController::class, 'printReferralMedicalCertificate'])->name('certificates.print-referral-medical-certificate');
        Route::get('/certificates/{certificate}/edit', [CertificateController::class, 'edit'])->name('certificates.edit');
        Route::match(['put', 'patch'], '/certificates/{certificate}', [CertificateController::class, 'update'])->name('certificates.update');

        // Referrals (staff: view, add, update + workflow transitions — no destroy)
        Route::get('/referrals',                 [ReferralController::class, 'index'])->name('referrals.index');
        Route::get('/referrals/create',          [ReferralController::class, 'create'])->name('referrals.create');
        Route::post('/referrals',                [ReferralController::class, 'store'])->name('referrals.store');
        Route::get('/referrals/{referral}',      [ReferralController::class, 'show'])->name('referrals.show');
        Route::get('/referrals/{referral}/print-medical', [ReferralController::class, 'printReferralMedical'])->name('referrals.print-medical');
        Route::get('/referrals/{referral}/edit', [ReferralController::class, 'edit'])->name('referrals.edit');
        Route::match(['put', 'patch'], '/referrals/{referral}', [ReferralController::class, 'update'])->name('referrals.update');
        Route::post('/referrals/{referral}/complete',  [ReferralController::class, 'markCompleted'])->name('referrals.complete');
        Route::post('/referrals/{referral}/follow-up', [ReferralController::class, 'markForFollowUp'])->name('referrals.follow-up');

        // Service Requests — staff inbox + processing + conversion.
        Route::get ('/requests',                                [ServiceRequestController::class, 'index'])->name('requests.index');
        Route::get ('/requests/{serviceRequest}',               [ServiceRequestController::class, 'show'])->name('requests.show');
        Route::get ('/requests/{serviceRequest}/edit',          [ServiceRequestController::class, 'edit'])->name('requests.edit');
        Route::match(['put', 'patch'], '/requests/{serviceRequest}', [ServiceRequestController::class, 'update'])->name('requests.update');
        Route::post('/requests/{serviceRequest}/approve',       [ServiceRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{serviceRequest}/reject',        [ServiceRequestController::class, 'reject'])->name('requests.reject');
        Route::post('/requests/{serviceRequest}/in-progress',   [ServiceRequestController::class, 'markInProgress'])->name('requests.in-progress');
        Route::post('/requests/{serviceRequest}/complete',      [ServiceRequestController::class, 'markCompleted'])->name('requests.complete');
        Route::post('/requests/{serviceRequest}/convert-visit', [ServiceRequestController::class, 'convertToVisit'])->name('requests.convert-visit');
        Route::post('/requests/{serviceRequest}/convert-certificate', [ServiceRequestController::class, 'convertToCertificate'])->name('requests.convert-certificate');

        /*
         * Inventory Module (staff) — same layout as admin minus item
         * destroy. Staff can receive / dispense / adjust stock by policy.
         */
        Route::get('/inventory',              [InventoryController::class, 'index'])->name('inventory.index');
        Route::get('/inventory/alerts',       [InventoryController::class, 'alerts'])->name('inventory.alerts');
        Route::get('/inventory/batches',      [InventoryController::class, 'batches'])->name('inventory.batches');
        Route::get('/inventory/transactions', [InventoryController::class, 'transactions'])->name('inventory.transactions');

        Route::get  ('/inventory/items',              [InventoryItemController::class, 'index'])->name('inventory.items.index');
        Route::get  ('/inventory/items/create',       [InventoryItemController::class, 'create'])->name('inventory.items.create');
        Route::post ('/inventory/items',              [InventoryItemController::class, 'store'])->name('inventory.items.store');
        Route::get  ('/inventory/items/{item}',       [InventoryItemController::class, 'show'])->name('inventory.items.show');
        Route::get  ('/inventory/items/{item}/edit',  [InventoryItemController::class, 'edit'])->name('inventory.items.edit');
        Route::match(['put', 'patch'], '/inventory/items/{item}', [InventoryItemController::class, 'update'])->name('inventory.items.update');

        Route::get ('/inventory/items/{item}/receive', [InventoryStockController::class, 'receiveForm'])->name('inventory.items.receive');
        Route::post('/inventory/items/{item}/receive', [InventoryStockController::class, 'receive'])->name('inventory.items.receive.store');
        Route::post('/inventory/items/{item}/dispense',[InventoryStockController::class, 'dispense'])->name('inventory.items.dispense');
        Route::post('/inventory/items/{item}/adjust',  [InventoryStockController::class, 'adjust'])->name('inventory.items.adjust');

        // Reports (staff read-only operational snapshot)
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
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

        // Client profile summary (self-only).
        Route::get('/profile', [ClientProfileController::class, 'show'])->name('profile');

        // Client can only see their own patient record (singular resource).
        Route::get('/my-record',     [ClientPatientController::class, 'show'])->name('my-record');
        Route::get('/health-record', [ClientPatientController::class, 'show'])->name('health-record');

        // Client can only see their own visits. URL uses /my-visits per spec,
        // route name stays client.visits.* for dashboard/sidebar compatibility.
        Route::get('/my-visits/create',   [ClientVisitController::class, 'create'])->name('visits.create');
        Route::post('/my-visits',         [ClientVisitController::class, 'store'])->name('visits.store');
        Route::get('/my-visits',          [ClientVisitController::class, 'index'])->name('visits.index');
        Route::get('/my-visits/{visit}',  [ClientVisitController::class, 'show'])->name('visits.show');

        // Client can only see their own certificates. Path matches the
        // "/my-*" convention used by visits; route name kept as
        // client.certificates.* so existing sidebar/dashboard links work.
        Route::get('/my-certificates',                          [ClientCertificateController::class, 'index'])->name('certificates.index');
        Route::get('/my-certificates/{certificate}',            [ClientCertificateController::class, 'show'])->name('certificates.show');
        // Gated file download — access rules enforced in the controller.
        Route::get('/my-certificates/{certificate}/download',   [ClientCertificateController::class, 'download'])->name('certificates.download');

        // Client can only see their own referrals.
        Route::get('/my-referrals',              [ClientReferralController::class, 'index'])->name('referrals.index');
        Route::get('/my-referrals/{referral}',   [ClientReferralController::class, 'show'])->name('referrals.show');

        // Service Requests — clients submit requests + track status.
        // Route names (client.requests.*) match the sidebar placeholder.
        Route::get ('/requests',                          [ClientServiceRequestController::class, 'index'])->name('requests.index');
        Route::get ('/my-requests',                       [ClientServiceRequestController::class, 'index'])->name('my-requests');
        Route::get ('/requests/create',                   [ClientServiceRequestController::class, 'create'])->name('requests.create');
        Route::get ('/request-services',                  [ClientServiceRequestController::class, 'create'])->name('request-services');
        Route::post('/requests',                          [ClientServiceRequestController::class, 'store'])->name('requests.store');
        Route::get ('/requests/{serviceRequest}',         [ClientServiceRequestController::class, 'show'])->name('requests.show');
    });

require __DIR__.'/auth.php';
