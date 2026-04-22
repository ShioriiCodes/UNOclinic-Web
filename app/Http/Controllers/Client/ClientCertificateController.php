<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\HealthCertificate;
use App\Support\CertificateFileStreamer;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ClientCertificateController
 *
 * Read-only client self-view for Health Certificates. Clients can ONLY
 * see certificates tied to the patient record linked to their user
 * account. Download is never automatic — it requires an explicit admin
 * authorization (`is_downloadable = true` on a `released` certificate).
 *
 * All access rules are enforced in this controller, not in Blade. Hiding
 * a button is UX only; this layer is the real gate.
 */
class ClientCertificateController extends Controller
{
    public function index(Request $request): View
    {
        $user    = $request->user();
        $patient = $user?->patient()?->first();
        $filters = $request->only(['status', 'type']);

        $certificates = $patient
            ? HealthCertificate::query()
                ->with(['approver:id,name', 'visit:id,visit_date'])
                ->where('patient_id', $patient->id)
                ->ofStatus($filters['status'] ?? null)
                ->ofType($filters['type'] ?? null)
                ->latest('id')
                ->paginate(10)
                ->withQueryString()
            : null;

        return view('client.certificates.index', [
            'patient'      => $patient,
            'certificates' => $certificates,
            'filters'      => $filters,
        ]);
    }

    public function show(Request $request, HealthCertificate $certificate): View
    {
        $this->ensureOwnedByClient($request, $certificate);

        $certificate->loadMissing([
            'patient',
            'visit.attendant',
            'approver',
            'downloadEnabledBy',
        ]);

        return view('client.certificates.show', [
            'certificate' => $certificate,
        ]);
    }

    /**
     * Client download — the only client-facing way to obtain the file.
     *
     * Server-side gate, in order:
     *   1. Logged-in user must own the certificate (patient linkage).
     *   2. Certificate status must be 'released'.
     *   3. `is_downloadable` must be true.
     * Any failure returns 403 — never leak which check failed, to avoid
     * hinting that "the file exists but you don't have it yet".
     *
     * The stored file_path is never exposed to the browser; we stream
     * through CertificateFileStreamer which keeps internal paths private.
     */
    public function download(Request $request, HealthCertificate $certificate)
    {
        $this->ensureOwnedByClient($request, $certificate);

        abort_unless(
            $certificate->status === HealthCertificate::STATUS_RELEASED
                && $certificate->is_downloadable === true,
            403,
            'This certificate is not available for download.'
        );

        return CertificateFileStreamer::stream($certificate, internal: false);
    }

    /* ------------------------------------------------------------------
     |  Guards
     | ------------------------------------------------------------------ */

    /**
     * 404 instead of 403 when the certificate is not the client's:
     * we don't want to confirm existence to a non-owner.
     */
    protected function ensureOwnedByClient(Request $request, HealthCertificate $certificate): void
    {
        $user    = $request->user();
        $patient = $user?->patient()?->first();

        abort_unless(
            $patient && (int) $certificate->patient_id === (int) $patient->id,
            404
        );
    }
}
