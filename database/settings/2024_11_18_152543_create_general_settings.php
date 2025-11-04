<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('general.app_name', 'Bot App');
        $this->migrator->add('general.password_validity_duration_in_days', 30);
    }
};
