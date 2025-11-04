<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Enums\IsActiveEnum;
use App\Enums\isRequiredEnum;



class CoreController extends Controller
{
    public function enums()
    {
        return response()->json([
            'isActive' => IsActiveEnum::toArray(),
            'isRequired' => isRequiredEnum::toArray(),
        ], 200);
    }
}
