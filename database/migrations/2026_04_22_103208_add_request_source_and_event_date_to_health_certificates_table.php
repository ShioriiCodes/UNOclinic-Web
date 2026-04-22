<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds two nullable fields on health_certificates so the "IT Referral
 * for Medical Certificate" paper form can be expressed as a regular
 * certificate request, without a separate table:
 *
 *   - request_source      : where the request came from.
 *                           e.g. 'walk_in', 'referral_for_medical_certificate'
 *   - related_event_date  : the event/activity the certificate is for
 *                           ("that will be held on ______" on the paper form).
 *
 * visit_id already exists from the IT Health Clearance alter migration,
 * so vitals/consultation linkage is unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('health_certificates', function (Blueprint $table) {
            if (! Schema::hasColumn('health_certificates', 'request_source')) {
                $table->string('request_source', 64)
                    ->nullable()
                    ->after('purpose');
                $table->index('request_source');
            }

            if (! Schema::hasColumn('health_certificates', 'related_event_date')) {
                $table->date('related_event_date')
                    ->nullable()
                    ->after('request_source');
            }
        });
    }

    public function down(): void
    {
        Schema::table('health_certificates', function (Blueprint $table) {
            if (Schema::hasColumn('health_certificates', 'related_event_date')) {
                $table->dropColumn('related_event_date');
            }

            if (Schema::hasColumn('health_certificates', 'request_source')) {
                try {
                    $table->dropIndex(['request_source']);
                } catch (\Throwable $e) {
                    // index name may differ on existing installs — safe to ignore
                }
                $table->dropColumn('request_source');
            }
        });
    }
};
