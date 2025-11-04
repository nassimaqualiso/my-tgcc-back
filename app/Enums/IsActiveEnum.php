<?php

namespace App\Enums;

use App\Traits\EnumKeyValueTrait;

enum IsActiveEnum: string
{
    use EnumKeyValueTrait;

    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
}
