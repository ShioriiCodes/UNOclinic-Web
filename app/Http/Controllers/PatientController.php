<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Module\BaseModuleController;

class PatientController extends BaseModuleController
{
    protected string $viewFolder = 'patients';
    protected string $label = 'Patient';
}
