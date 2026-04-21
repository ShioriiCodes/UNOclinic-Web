<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Module\BaseModuleController;

class InventoryController extends BaseModuleController
{
    protected string $viewFolder = 'inventory';
    protected string $label = 'Inventory Item';
}
