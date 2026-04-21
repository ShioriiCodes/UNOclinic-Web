<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Module\BaseModuleController;

class ReferralController extends BaseModuleController
{
    protected string $viewFolder = 'referrals';
    protected string $label = 'Referral';
}
