<?php

namespace App\Http\Controllers\Module;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * BaseModuleController
 *
 * Parent for each clinic module (Patients, Visits, Certificates, etc.).
 * It picks the correct blade view folder based on the URL prefix
 * (admin/staff/client), so the same controller can render role-specific
 * views without duplication.
 *
 * Subclasses define:
 *   - $viewFolder : string (e.g. 'patients')
 *   - $label      : string (e.g. 'Patient')
 */
abstract class BaseModuleController extends Controller
{
    protected string $viewFolder = '';
    protected string $label = 'Record';

    protected function area(Request $request): string
    {
        $segment = $request->segment(1);

        return in_array($segment, ['admin', 'staff', 'client'], true)
            ? $segment
            : 'staff';
    }

    protected function view(Request $request, string $action, array $data = [])
    {
        $area = $this->area($request);

        return view("{$area}.{$this->viewFolder}.{$action}", array_merge([
            'area'       => $area,
            'label'      => $this->label,
            'viewFolder' => $this->viewFolder,
        ], $data));
    }

    public function index(Request $request)
    {
        return $this->view($request, 'index');
    }

    public function create(Request $request)
    {
        return $this->view($request, 'create');
    }

    public function show(Request $request, int $id)
    {
        return $this->view($request, 'show', ['id' => $id]);
    }
}
