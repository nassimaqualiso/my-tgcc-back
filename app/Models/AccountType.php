<?php

namespace App\Models;

use App\Traits\CapitalizesAttributes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\CreatedUpdatedDeletedByTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountType extends Model
{
    use HasFactory, CreatedUpdatedDeletedByTrait, SoftDeletes, CapitalizesAttributes;

    public $timestamps = false;

    protected $fillable = [
        'label',
        'is_active',
        'is_required',
        'is_active',
    ];

    protected $capitalizable = [
        'label',
    ];

    const headersExportExcelErrorsTrans = [
        'label' => 'Libellé',
        'is_active' => 'Status',
        'is_required' => 'Obligatoire',
    ];

    const headersExportExcel = [
        'Libellé',
        'Status',
        'Obligatoire',
    ];

    public function accountTypeDets(): HasMany
    {
        return $this->hasMany(AccountTypeDet::class);
    }


    public function scopeSortByKey($query)
    {
        $key = filled(request()->sort_key) ? request()->sort_key : "label";
        $order = filled(request()->order) ? request()->order : "asc";

        return $query->orderBy($key, $order);
    }

    public function scopeFilterBy(Builder $builder)
    {
        $builder
            ->when(filled(request('label')), function ($query) {
                return $query->where('label', 'like', '%' . request('label') . '%');
            })
            ->when(filled(request('is_active')), function ($query) {
                return $query->where('is_active', request('is_active'));
            })
            ->when(filled(request('is_required')), function ($query) {
                return $query->where('is_required', request('is_required'));
            });
    }

    public function scopeByIds(Builder $builder, $ids)
    {
        $builder->when(!empty($ids), function ($query) use ($ids) {
            return $query->whereIn('account_types.id',  $ids);
        });
    }

    public function scopeFieldColumn($query)
    {
        return $query->select(
            'account_types.id',
            'account_types.label',
            'account_types.is_active',
            'account_types.is_required',
        );
    }

    public function scopePagination($query)
    {
        $per_page = filled(request()->per_page) ? request()->per_page : "10";

        return $query->paginate($per_page);
    }
}
