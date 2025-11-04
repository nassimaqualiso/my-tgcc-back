<?php

namespace App\Models;

use App\Enums\IsActiveEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Traits\CreatedUpdatedDeletedByTrait;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Company extends Model
{
    use HasFactory, CreatedUpdatedDeletedByTrait, SoftDeletes;

    protected $fillable = [
        'label',
        'abv',
        'company_group_id',
        'is_active',
        'ice',
        'rc',
        'city_rc',
        'patente',
        'cnss',
        'idf',
        'capital',
        'adresse',
        'city'
    ];
    protected $filterableLike = [
        'label' => 'companies.label'
    ];
    protected $filterableTextExact = [
        'is_active' => 'companies.is_active',
    ];

    public function companyGroup(): BelongsTo
    {
        return $this->belongsTo(CompanyGroup::class);
    }
    public function companiesGroups(): BelongsToMany
    {
        return $this->belongsToMany(CompanyGroup::class, 'company_group_company');
    }

    public function chartAccounts(): BelongsToMany
    {
        return $this->belongsToMany(ChartAccount::class, 'chart_accounts_companies');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'users_companies')->withTimestamps();
    }

    public function exercices()
    {
        return $this->hasMany(Exercice::class, 'company_id', 'id');
    }

    public function importFileExamples()
    {
        return $this->hasMany(ImportFileExample::class, 'company_id', 'id');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class, 'company_id', 'id');
    }
    public function axisTypes()
    {
        return $this->hasMany(AxisType::class, 'company_id', 'id');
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

    public function scopeByIds(Builder $builder, $ids)
    {
        $builder->when(!empty($ids), function ($query) use ($ids) {
            return $query->whereIn('companies.id',  $ids);
        });
    }

    public function scopeFieldColumn($query)
    {
        return $query->select(
            'companies.id',
            'companies.label',
        );
    }

    public function scopeCompanyActive(Builder $builder)
    {
        $builder->where('is_active', IsActiveEnum::ACTIVE->value);
    }

    const headersExportExcel = [
        'Libellé',
        'Status',
        'Utilisateurs'
    ];
}
