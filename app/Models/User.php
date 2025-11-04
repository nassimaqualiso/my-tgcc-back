<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Notifications\ResetPasswordNotification;
use App\Traits\CreatedUpdatedDeletedByTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, CreatedUpdatedDeletedByTrait, SoftDeletes;

    protected $guard_name = 'api';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'pin_code',
        'registration_number',
        'auth_status',
        'lang',
        'password',
        'reinforced_auth',
        'max_auth_duration',
        'password_changed_at',
        'selected_company_id',
        'two_factor_code',
        'two_factor_expires_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'two_factor_expires_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function image()
    {
        return $this->morphOne(Image::class, 'imageable');
    }


    public function scopeWithRelations($query)
    {
        return $query->with(['roles', 'image']);
    }

    public function scopeIgnoreSuperAdmin($query)
    {
        if (request()->user()->hasAnyRole(['super admin'])) return $query;

        return $query->whereHas('roles', function ($q) {
            $q->whereNot('name', 'super admin');
        });
    }
    public function scopeonlyMyselfUnlessSuperAdmin($query)
    {
        return $query->when(request()->user()->hasAnyRole(['super admin']), function ($q) {
            return $q;
        }, function ($q) {
            return $q->where('id', request()->user()->id);
        });
    }

    public function scopeSortByKey($query)
    {
        $key = !empty(request()->sort_key) ? request()->sort_key : "name";
        $order = !empty(request()->order) ? request()->order : "asc";

        return $query->orderBy($key, $order);
    }

    public function scopeFilterBy(Builder $builder)
    {
        $builder
            ->when(!empty(request('name')), function ($query) {
                return $query->where('name', 'like', '%' . request('name') . '%');
            })
            ->when(!empty(request('email')), function ($query) {
                return $query->where('email', 'like', '%' . request('email') . '%');
            })
            ->when(!empty(request('auth_status')), function ($query) {
                return $query->where('auth_status', request('auth_status'));
            })
            ->when(!empty(request('roles')), function ($query) {
                return $query->whereHas('roles', function ($roleQuery) {
                    $roleQuery->where('id', request('roles'));
                });
            })
            ->when(!empty(request('created_at')), function ($query) {
                $dates = explode('to', request('created_at'));
                $start = trim($dates[0] ?? null);
                $end = trim($dates[1] ?? null);
                return $query
                    ->where('created_at', '>=', $start)
                    ->when($end, function ($q) use ($end) {
                        $q->where('created_at', '<=', $end);
                    });
            });
    }

    public function scopePagination($query)
    {
        $per_page = !empty(request()->per_page) ? request()->per_page : "10";

        return $query->paginate($per_page);
    }
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'users_companies')->withTimestamps();
    }
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'selected_company_id');
    }

    public function scopeReinforcedAuth($query)
    {
        return $query->where('reinforced_auth', true);
    }

    public function generateTwoFactorCode()
    {
        $this->timestamps = false;
        $this->two_factor_code = rand(100000, 999999);
        $this->two_factor_expires_at = now()->addMinutes(10);
        $this->save();
    }

    public function resetTwoFactorCode()
    {
        $this->timestamps = false;
        $this->two_factor_code = null;
        $this->two_factor_expires_at = null;
        $this->save();
    }

    public function generateCompliantPassword()
    {
        $uppsercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $lowercase = 'abcdefghijklmnopqrstuvwxyz';
        $number = '0123456789';
        $special = '!@#$%^&*()_+{}:"<>?\|[];\',./`~';
        $all = $uppsercase . $lowercase . $number . $special;
        $password = '';
        $password .= $uppsercase[rand(0, strlen($uppsercase) - 1)];
        $password .= $lowercase[rand(0, strlen($lowercase) - 1)];
        $password .= $number[rand(0, strlen($number) - 1)];
        $password .= $special[rand(0, strlen($special) - 1)];

        for ($i = 0; $i < 4; $i++) {
            $password .= $all[rand(0, strlen($all) - 1)];
        }

        $password = str_shuffle($password);

        $this->password = Hash::make($password);

        return $password;
    }

    public function sendPasswordResetNotification($token)
    {
        $url = env('APP_FRONT_URL', 'http://localhost:5173') . '/change-password?token=' . $token . '&email=' . $this->email . "&type=Password_forgotten";

        $this->notify(new ResetPasswordNotification($url));
    }
}
