<?php

namespace App\Support;

use App\Models\HealthCertificate;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CertificateFileStreamer
 *
 * Single-source-of-truth for turning a HealthCertificate into a
 * downloadable response.
 *
 * Security model: this class does NOT check ownership, role, or
 * download-permission. Those checks MUST live in the calling
 * controller — keeping them there makes the access policy readable
 * at the call-site and avoids accidental bypass.
 *
 * Behavior:
 *   1. If `file_path` points to an existing file on disk, stream it.
 *   2. Otherwise render the print-ready Blade view so the system
 *      still has a working download artefact before real PDF
 *      generation is wired up.
 *
 * Returning HTML for case 2 is deliberate — the browser "Save as PDF"
 * flow is the capstone's current stopgap for unsigned PDFs.
 */
class CertificateFileStreamer
{
    /**
     * @param  HealthCertificate  $certificate
     * @param  bool  $internal  true when called by admin (affects filename prefix only)
     * @return BinaryFileResponse|StreamedResponse|Response
     */
    public static function stream(HealthCertificate $certificate, bool $internal = false)
    {
        $certificate->loadMissing(['patient', 'visit.attendant', 'approver']);

        $filename = self::filename($certificate, $internal);

        // 1) Real file on disk — prefer the "private" disk if configured,
        // otherwise fall back to the default disk. Never expose the raw
        // path to the browser.
        $path = (string) $certificate->file_path;
        if ($path !== '') {
            foreach (['private', config('filesystems.default')] as $disk) {
                if (! $disk) { continue; }
                if (Storage::disk($disk)->exists($path)) {
                    return Storage::disk($disk)->download($path, $filename);
                }
            }
        }

        // 2) No file yet — render print-ready HTML as a downloadable
        // fallback. The view is the same one used for preview so the
        // visual output stays consistent.
        $html = view('certificates.printable', [
            'certificate'     => $certificate,
            'showDisclaimer'  => ! $internal,
        ])->render();

        return response($html, 200, [
            'Content-Type'        => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="' . $filename . '.html"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected static function filename(HealthCertificate $certificate, bool $internal): string
    {
        $patient = $certificate->patient;
        $name = $patient
            ? preg_replace('/[^A-Za-z0-9_-]+/', '_', $patient->last_name . '_' . $patient->first_name)
            : 'patient';

        $type = $certificate->certificate_type ?: 'certificate';
        $prefix = $internal ? 'admin_' : '';

        return sprintf('%s%s_%s_%d', $prefix, $type, $name, $certificate->id);
    }
}
