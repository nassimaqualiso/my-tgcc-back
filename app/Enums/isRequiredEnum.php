<?php

namespace App\Enums;

use App\Traits\EnumKeyValueTrait;

enum isRequiredEnum: string
{
    use EnumKeyValueTrait;

    case OUI = 'oui';
    case NON = 'non';
}
