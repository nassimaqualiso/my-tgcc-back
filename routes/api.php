<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AccountTypeController;
use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\AttachmentTypeController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\CompanyGroupController;
use App\Http\Controllers\Api\CoreController;
use App\Http\Controllers\Api\ReferenceController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\GeneralSettingController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
 */

Route::post('login', [LoginController::class, 'login'])->name('login');
Route::post('verify-two-factor-auth', [LoginController::class, 'verifyTwoFactorAuth'])->name('verifyTwoFactorAuth');
Route::post('resend-two-factor-auth', [LoginController::class, 'resendTwoFacotorAuthCode'])->name('resendTwoFacotorAuthCode');

Route::prefix('auth')
    ->controller(ResetPasswordController::class)
    ->group(function () {
        Route::post('send_password_reset_link', 'sendPasswordResetLink')->name('auth.sendPasswordResetLink');
        Route::post('reset_password', 'resetPassword')->name('auth.resetPassword');
    });
Route::middleware([
    'auth:api',
    // SleepApis::class // if you want to sleep all Apis
])->group(
    function () {
        Route::prefix('users')
            ->controller(UserController::class)
            ->group(function () {
                Route::get('getAllUsers', 'getAllUsers')->name('users.getAllUsers');
                Route::post('setConnectedSociete', 'setConnectedSociete')->name('users.setConnectedSociete');
                Route::get('get_user_info', 'getUserInfo')->name('users.getUserInfo');
                Route::post('set_user_lang', 'setUserLang')->name('users.setUserLang');
                Route::post('update_password_first_time', 'updatePasswordFirstTime')->name('users.updatePasswordFirstTime');
                Route::post('updateUserProfile/{user}', 'updateUserProfile')->name('users.updateUserProfile');
                Route::get('get_user_avatar/{image}', 'getUserAvatar');
            });
        Route::apiResource('users', UserController::class);


        Route::apiResource('attachment-types', AttachmentTypeController::class);
        Route::apiResource('attachment', AttachmentController::class);
        Route::get('download-attachment/{attachment}', [AttachmentController::class, 'download']);

        //Role Permissions
        Route::prefix('roles')
            ->controller(RoleController::class)
            ->group(function () {
                Route::post('{role}/duplicate', 'duplicateRole')->name('roles.duplicateRole');
                Route::get('permissions', 'getAllPermissions')->name('roles.getAllPermissions');
            });
        Route::apiResource('roles', RoleController::class)->except(['destroy']);

        //References
        Route::prefix('references')
            ->controller(ReferenceController::class)
            ->group(function () {
                Route::post('config-references', 'configReferences')->name('references.config-references');
                Route::get('', 'index')->name('references.index');
            });
        // Route::apiResource('user_groups', UserGroupController::class);
        Route::prefix('core')
            ->controller(CoreController::class)
            ->group(function () {
                Route::get('enums', 'enums');
            });

        //companies
        Route::get('companies/getOnlyActiveCompanies', [CompanyController::class, 'getOnlyActiveCompanies'])->name('companies.getOnlyActiveCompanies');
        Route::get('companies/export', [CompanyController::class, 'export'])->name('companies.export');
        Route::apiResource('companies', CompanyController::class);


        Route::post('accountTypes/import', [AccountTypeController::class, 'import'])->name('accountTypes.import');
        Route::get('accountTypes/export', [AccountTypeController::class, 'export'])->name('accountTypes.export');
        Route::get('accountTypes/active', [AccountTypeController::class, 'active'])->name('accountTypes.active');
        Route::apiResource('accountTypes', AccountTypeController::class);





        //Company Group
        Route::post('company_groups/import', [CompanyGroupController::class, 'import'])->name('company_groups.import');
        Route::get('company_groups/export', [CompanyGroupController::class, 'export'])->name('company_groups.export');
        Route::apiResource('company_groups', CompanyGroupController::class);


        // General settings
        Route::get('settings/general', [GeneralSettingController::class, 'index']);
        Route::put('settings/general', [GeneralSettingController::class, 'update']);
    }
);

/**
 * Catch-all route for handling requests that do not match any defined routes.
 *
 * This route closure is used to respond with a JSON message
 * indicating that the requested
 * resource was not found (404 Not Found).
 *
 * @return \Illuminate\Http\JsonResponse
 */
Route::match(['get', 'post', 'put', 'patch', 'delete'], '{any}', function () {
    return response()->json(['message' => 'Route not Found!'], 404);
})->where('any', '.*');
