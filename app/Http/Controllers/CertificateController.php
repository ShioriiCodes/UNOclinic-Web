<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Module\BaseModuleController;

class CertificateController extends BaseModuleController
{
    protected string $viewFolder = 'certificates';
    protected string $label = 'Certificate';
}
