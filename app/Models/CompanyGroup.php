<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\CreatedUpdatedDeletedByTrait;

class CompanyGroup extends Model
{
    use HasFactory, CreatedUpdatedDeletedByTrait, SoftDeletes;

    protected $fillable = [
        'label',
        'is_active',
    ];
    protected $filterableLike = [
        'label' => 'company_groups.label',
    ];
    protected $filterableTextExact = [
        'is_active' => 'company_groups.is_active',
    ];

    public function companies(): HasMany
    {
        return $this->hasMany(Company::class);
    }

        public function company(): BelongsToMany
        {
            return $this->belongsToMany(Company::class, 'company_group_company');
        }


    public function scopeFieldColumn($query)
    {
        return $query->select(
            'company_groups.id',
            'company_groups.label',
            'company_groups.is_active',
        );
    }

    public function scopePagination($query)
    {
        $per_page = !empty(request()->per_page) ? request()->per_page : "10";

        return $query->paginate($per_page);
    }

    public function scopeFilterBy(Builder $builder)
    {
        collect($this->filterableLike)->each(function ($item, $key) use ($builder) {
            $builder->when(!empty(request($key)), function ($query) use ($item, $key) {
                return $query->where($item, 'like', '%' . request($key) . '%');
            });
        });
        collect($this->filterableTextExact)->each(function ($item, $key) use ($builder) {
            $builder->when(!empty(request($key)), function ($query) use ($item, $key) {
                return $query->where($item, '=', request($key));
            });
        });
    }

    public function scopeSortByKey($query)
    {
        $key = !empty(request()->sort_key) ? request()->sort_key : "company_groups.created_at";
        $order = !empty(request()->order) ? request()->order : "desc";

        return $query->orderBy($key, $order);
    }
    public function scopeWithRelations($query)
    {
        return $query->with(['company']);
    }

    public function scopeByIds(Builder $builder, $ids)
    {
        $builder->when(!empty($ids), function ($query) use ($ids) {
            return $query->whereIn('company_groups.id',  $ids);
        });
    }

    const headersExportExcel = [
        'Libellé',
        'Status',
    ];

    const headersExportExcelErrorsTrans = [
        'label' => 'Libellé',
        'is_active' => 'Status',
    ];
}
