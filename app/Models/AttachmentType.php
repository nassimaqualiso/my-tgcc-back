<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\CreatedUpdatedDeletedByTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttachmentType extends Model
{
    use HasFactory, CreatedUpdatedDeletedByTrait, SoftDeletes;

    protected $fillable = ['name', 'label'];

    private $filterableLike = [
        'name' => 'name',
        'label' => 'label'
    ];

    private $filterableRange = [
        'created_at' => 'created_at'
    ];

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }

    public function scopeFilterBy(Builder $builder)
    {
        collect($this->filterableLike)->each(function ($item, $key) use ($builder) {
            $builder->when(!empty(request($key)), function ($query) use ($item, $key) {
                return $query->where($item, 'like', '%' . request($key) . '%');
            });
        });
        collect($this->filterableRange)->each(function ($item, $key) use ($builder) {
            $builder->when(!empty(request($key)), function ($query) use ($item, $key) {
                $operator = Str::endsWith($key, 'start') ? '>=' : '<=';
                return $query->where($item, $operator, request($key));
            });
        });
    }

    public function scopeSortByKey($query)
    {
        $key = !empty(request()->sort_key) ? request()->sort_key : "name";
        $order = !empty(request()->order) ? request()->order : "asc";

        return $query->orderBy($key, $order);
    }

    public function scopePagination($query)
    {
        $per_page = !empty(request()->per_page) ? request()->per_page : "10";

        return $query->paginate($per_page);
    }
}
