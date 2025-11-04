<?php

namespace App\Http\Controllers\Auth;

use Exception;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserInfoResource;
use App\Notifications\TwoFactoreCodeNotification;
use App\Settings\GeneralSettings;
use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;

class LoginController extends Controller
{
    /**
     * User login API method
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function login(LoginRequest $request)
    {
        if (!$request->validated())
            return sendError('Validation Error.', [], 422);

        $credentials = request(['email', 'password']);

        if (!Auth::attempt($credentials))
        return response()->json([
            'message' => 'Unauthorized'
        ], 401);

        // $passwordValidity = 1;
        $passwordValidity = app(GeneralSettings::class)->password_validity_duration_in_days ?? 0;

        $user = User::where('email', $request->email)->first();
        if (!$user || $user->auth_status !== 'active') {
            return response()->json([
           'message' => 'Votre compte est désactivé. Veuillez contacter le support.',            ], 403);
        }
        if (is_null($user->password_changed_at)) {
            $resetPasswordToken = Password::getRepository()->create($user);
            return response()->json([
                'message' => 'il s\'agit de votre première authentification, changez votre mot de passe.',
                'user_data' => (new UserInfoResource($user))->toArray(request()),
                'change_password_first_time' => true,
                'reset_password_token' => $resetPasswordToken
            ]);
        }

        if ($passwordValidity > 0 && $user->password_changed_at) {
            $passwordChangedAt = Carbon::parse($user->password_changed_at);
            $passwordExpiryDate = $passwordChangedAt->addDays($passwordValidity);

            if ($passwordExpiryDate->isPast()) {
                $resetPasswordToken = Password::getRepository()->create($user);
                return response()->json([
                    'message' => 'Votre mot de passe a expiré. Veuillez le réinitialiser.',
                    'user_data' => (new UserInfoResource($user))->toArray(request()),
                    'password_validity_expired' => true,
                    'reset_password_token' => $resetPasswordToken
                ]);
            }
        }

        if($user->companies()->count() == 1){
            $user->selected_company_id = $user->companies()->first()?->id;
            $user->save();
        }

        // check if user has reinforced auth enabled, if yes generate 2FA code
        if ($user && $user->reinforced_auth) {
            $user->generateTwoFactorCode();
            $user->notify(new TwoFactoreCodeNotification());
            return response()->json([
                'two_factor_auth' => true,
                'message' => 'Two factor authentication code has been sent to your email.',
                'user_data' => (new UserInfoResource($user))->toArray(request())
            ]);
        }



        if (!Auth::attempt($credentials))
            return response()->json([
                'message' => 'Unauthorized'
            ], 401);

        $user = $request->user();
        $request->user()->tokens()->delete(); // Revoke existing access tokens
        $tokenResult = $user->createToken('Personal Access Token');

        // $token = $tokenResult->token;
        // if ($request->remember_me)
        //     $token->expires_at = Carbon::now()->addWeeks(1);
        // $token->save();

        //TODO
        // $maxAuthDuration = (float) (config('app.max_auth_duration') ?? optional($user)->max_auth_duration);

        // if (isset($maxAuthDuration) && !empty($maxAuthDuration)) {
        //     $accessToken = $tokenResult->token;
        //     $accessToken->expires_at = Carbon::now()->addMinutes($maxAuthDuration);
        //     $accessToken->save();
        // }


        return response()->json([
            'access_token' => $tokenResult->accessToken,
            'token_type' => 'Bearer',
            'expires_at' => Carbon::parse($tokenResult->token->expires_at)->toDateTimeString(),
            'user_data' => (new UserInfoResource($user))->toArray(request())
        ]);
    }

    public function verifyTwoFactorAuth(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|email',
            'code' => 'required'
        ]);
        /**
         * @var User $user
         */
        $user = User::where('email', $request->email)->first();
        if (!$user || !$user->two_factor_code || $user->two_factor_code != $request->code)
            return response()->json([
                'message' => 'Invalid two factor authentication code.'
            ], 422);

        $user->resetTwoFactorCode();

        $tokenResult = $user->createToken('Personal Access Token');

        return response()->json([
            'access_token' => $tokenResult->accessToken,
            'token_type' => 'Bearer',
            'expires_at' => Carbon::parse($tokenResult->token->expires_at)->toDateTimeString(),
            'user_data' => (new UserInfoResource($user))->toArray(request())
        ]);
    }

    public function resendTwoFacotorAuthCode(Request $request)
    {
        $this->validate($request, [
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user)
            return response()->json([
                'message' => 'User not found.'
            ], 404);

        $user->generateTwoFactorCode();
        $user->notify(new TwoFactoreCodeNotification());

        return response()->json([
            'message' => 'Two factor authentication code has been sent to your email.'
        ]);
    }

    /**
     * User registration API method
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // 'name' => 'required',
            'first_name' => 'required',
            'last_name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8'
        ]);

        if ($validator->fails())
            return sendError('Validation Error.', $validator->errors(), 422);

        try {
            $user = User::create([
                'name' => $request->first_name . ' ' . $request->last_name,
                'email' => $request->email,
                'password' => bcrypt($request->password)
            ]);

            $success['name'] = $user->name;
            $message = 'Nice! A new user has been successfully created.';
            $success['token'] = $user->createToken('api_token')->accessToken;
        } catch (Exception $e) {
            $success['token'] = [];
            // $message = 'Oops! Unable to create a new user.';
            $message = $e->getMessage();
        }

        return sendResponse($success, $message);
    }

    public function logout(Request $request)
    {
        $token = $request->user()->token();
        $token->revoke();
        return response()->json(['message' => 'You have been successfully logged out!'], 200);
    }
}
