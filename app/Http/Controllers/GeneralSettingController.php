<?php

namespace App\Http\Controllers;

use App\Settings\GeneralSettings;
use Illuminate\Http\Request;

class GeneralSettingController extends Controller
{
    public function index(GeneralSettings $settings)
    {
        return sendResponse([
            'password_validity_duration_in_days' => $settings->password_validity_duration_in_days,
        ], 'General Setting');
    }

    public function update(Request $request, GeneralSettings $settings)
    {
        $request->validate([
            'password_validity_duration_in_days' => 'required|integer|min:1',
        ]);

        $settings->password_validity_duration_in_days = $request->password_validity_duration_in_days;
        $settings->save();

        return sendResponse([
            'password_validity_duration_in_days' => $settings->password_validity_duration_in_days,
        ], 'General Setting Updated');
    }
}
