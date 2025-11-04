<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class GeneralSettings extends Settings
{

    public string $app_name;
    public int $password_validity_duration_in_days;

    public static function group(): string
    {
        return 'general';
    }
}
