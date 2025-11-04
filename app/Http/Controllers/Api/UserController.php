<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserInfoResource;
use App\Http\Resources\UserResource;
use App\Jobs\SendWelcomeUserNotificationJob;
use App\Models\Image;
use App\Models\User;
use App\Notifications\WelcomeUserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
// use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;
use App\Enums\IsActiveEnum;

class UserController extends Controller
{
    public function index()
    {
        $users = User::sortByKey()
            ->ignoreSuperAdmin()
            // ->onlyMyselfUnlessSuperAdmin()
            ->filterBy()
            ->withRelations()
            ->pagination();

        return UserResource::collection($users);
    }
    public function getAllUsers()
    {
        $users = User::where("auth_status", IsActiveEnum::ACTIVE->value)->whereHas('roles', function ($q) {
            $q->where('name', '!=', 'super admin');
        })->get();

        return response()->json($users, 200);
    }

    public function show(User $user)
    {
        return new UserResource($user);
    }

    public function store(UserRequest $request)
    {
        $user = new User;
        $password = $user->generateCompliantPassword();
        return $this->saveUserData($request, $user, $password);
    }

    public function update(UserRequest $request, User $user)
    {
        return $this->saveUserData($request, $user);
    }






    private function saveUserData($request, $user, $password = null)
    {
        try {
            DB::beginTransaction();

            $user->fill($request->safe()->except(['companies']));
            $user->save();

            $companiesIds = explode(',', $request->companies);
            $user->companies()->sync($companiesIds);


            $user->syncPermissions(json_decode($request->directPermissions, true));

            // Fix for roles being sent as an integer
            $roles = is_array($request->roles)
                ? $request->roles
                : [$request->roles];

            $roleNames = Role::whereIn('id', $roles)->pluck('name')->toArray();
            $user->syncRoles($roleNames);

            if ($request->hasFile('avatar')) {
                $path = $request->file('avatar')->store('users', 'public');
                if ($user->image) {
                    $path1 = parse_url($user->image->path, PHP_URL_PATH);
                    $filename = basename($path1);
                    Storage::delete('users/' . $filename);

                    $user->image->path = $path;
                    $user->image->save();
                } else {
                    $user->image()->save(Image::make(['path' => $path]));
                }
            }

            DB::commit();

            if (!is_null($password)) {
                SendWelcomeUserNotificationJob::dispatch($user, $password);
            }

            return new UserResource($user);
        } catch (\Exception $e) {
            DB::rollBack();
            return sendError($e->getMessage());
        }
    }

    public function getUserInfo()
    {
        return new UserInfoResource(auth()->user());
    }

    public function updatePasswordFirstTime(Request $request)
    {
        $request->validate([
            'password' => [
                'required',
                'string',
                'min:6',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                // 'regex:/[a-z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&]/',
                'confirmed'
            ],
            'password_confirmation' => 'required',
        ]);
        /**
         * @var User $user
         */
        $user = Auth::user();
        $user->password = Hash::make($request->password);
        $user->password_changed_at = now();
        $user->save();
        return sendResponse($user, 'Password is successfully changed!', 200);
    }

    public function updateUserProfile(Request $request, User $user)
    {
        $request->validate([
            'nom' => 'required|string|min:3',
            'prenom' => 'required|string|min:3',
            'phone' => 'required|string',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        try {
            DB::beginTransaction();

            $user->update([
                'nom' => $request->nom,
                'prenom' => $request->prenom,
                'phone' => $request->phone,
            ]);

            if ($request->hasFile('avatar')) {
                $path = $request->file('avatar')->store('users', 'public');
                if ($user->image) {
                    $path1 = parse_url($user->image->path, PHP_URL_PATH);
                    $filename = basename($path1);
                    Storage::delete('users/' . $filename);

                    $user->image->path = $path;
                    $user->image->save();
                } else {
                    $user->image()->save(Image::make(['path' => $path]));
                }
            }

            DB::commit();

            return response()->json(['message' => 'profile user updated successfully'], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            return response()->json(['message' => 'Failed to update user profile. Please try again later.', 'error' => $th], 500);
        }
    }

    public function getUserAvatar(Image $image)
    {
        return Storage::download('public/' . $image->path);
    }

    public function setUserLang(Request $request)
    {
        /**
         * @var User $user
         */
        $user = Auth::user();
        $user->lang = $request->lang ?? 'fr';
        $user->save();
        return sendResponse($user->lang, 'Lang updated');
    }
    public function setConnectedSociete(Request $request)
    {
        $user = User::where('id', $request->get('id'))->first();
        if (!empty($user)) {
            $user->selected_company_id = $request->get('selected_company_id');
            $user->save();
            return sendResponse($user, 'Email ice existence!');
        }
        return sendError('User not existe!');
    }

    public function destroy($id): JsonResponse
    {
        $user = User::where('id', $id)->whereDoesntHave('companies')->first();

        if (!$user) {
            return response()->json([
                'message' => 'L\'utilisateur ne peut pas être supprimé, il est associé à des sociétés.'
            ], 403);
        }

        $user->deleteOrFail();

        return response()->json([
            'message' => 'User deleted successfully.'
        ], 200);
    }
}
