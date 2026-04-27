<?php

namespace App\Http\Controllers;

use App\Http\Requests\SettingsUpdateRequest;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const KEYS = [
        'clinic_name',
        'campus_name',
        'clinic_address',
        'clinic_contact_number',
        'clinic_email',
        'clinic_logo',
        'authorized_signatory_name',
        'authorized_signatory_position',
        'authorized_signatory_license_no',
        'health_clearance_disclaimer',
        'clinic_footer_text',
        'expiry_warning_days',
        'default_reorder_level',
        'maintenance_note',
    ];

    public function index(Request $request): View
    {
        abort_unless(optional($request->user())->isAdmin(), 403, 'Admins only.');

        $settings = Setting::query()
            ->whereIn('setting_key', self::KEYS)
            ->pluck('setting_value', 'setting_key');

        return view('admin.settings.index', [
            'settings' => $settings,
        ]);
    }

    public function update(SettingsUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        foreach (self::KEYS as $key) {
            Setting::setValue($key, $data[$key] ?? null, $this->descriptionFor($key));
        }

        return back()->with('status', 'Settings saved successfully.');
    }

    private function descriptionFor(string $key): ?string
    {
        return match ($key) {
            'clinic_name'                     => 'Primary clinic display name',
            'campus_name'                     => 'Campus / branch name',
            'clinic_address'                  => 'Clinic address',
            'clinic_contact_number'           => 'Primary clinic contact number',
            'clinic_email'                    => 'Primary clinic email',
            'clinic_logo'                     => 'Logo path or URL',
            'authorized_signatory_name'       => 'Default signatory for certificates',
            'authorized_signatory_position'   => 'Default signatory title/position',
            'authorized_signatory_license_no' => 'Default signatory license number',
            'health_clearance_disclaimer'     => 'Default disclaimer for health clearances',
            'clinic_footer_text'              => 'Default footer text for documents',
            'expiry_warning_days'             => 'Days before expiry to trigger warning',
            'default_reorder_level'           => 'Fallback reorder level for inventory items',
            'maintenance_note'                => 'Optional system-wide maintenance note',
            default                           => null,
        };
    }
}

