<?php

namespace Database\Seeders;

use App\Enums\IsActiveEnum;
use App\Models\User;
use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $company = Company::create([
            'label' => 'Société Demo',
            'is_active' => 'active',
        ]);

        User::query()->delete();

        $user = User::create([
            'name' => 'super admin',
            'email' => 'super_admin@qualiso.com',
            'password' =>  Hash::make('admin'),
            'email_verified_at' => now()->format('Y-m-d H:i:s'),
            'password_changed_at' => now()->format('Y-m-d H:i:s'),
            'auth_status' => IsActiveEnum::ACTIVE->value,
            'selected_company_id'=>1,

        ]);
        $user->companies()->attach($company->id);
        $user->assignRole('super admin');

        Auth::attempt([
            'email' => 'super_admin@qualiso.com',
            'password' =>  'admin',
        ]);
    }
}
