<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Module\BaseModuleController;

class VisitController extends BaseModuleController
{
    protected string $viewFolder = 'visits';
    protected string $label = 'Visit';
}
