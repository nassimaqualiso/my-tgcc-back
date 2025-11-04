<?php

namespace App\Http\Controllers\Auth;

use Exception;
use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserInfoResource;
use Carbon\Carbon;
// use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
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
        // dump($request);
        if (!$request->validated())
            return sendError('Validation Error.', [], 422);

        $credentials = request(['email', 'password']);

        if (!Auth::attempt($credentials))
            return response()->json([
                'message' => 'Unauthorized'
            ], 401);

        $user = $request->user();
        // $request->user()->tokens()->delete(); // Revoke existing access tokens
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
