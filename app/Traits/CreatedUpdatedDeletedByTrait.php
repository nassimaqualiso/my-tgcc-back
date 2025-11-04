<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// use Illuminate\Support\Facades\Schema;

trait CreatedUpdatedDeletedByTrait
{
    public static function bootCreatedUpdatedDeletedByTrait()
    {
        static::creating(function ($model) {
            // if (Schema::hasColumn($model->getTable(), 'created_by'))
            $model->created_by = auth()->user()->id ?? null;

            // if (Schema::hasColumn($model->getTable(), 'updated_by'))
            $model->updated_by = auth()->user()->id ?? null;
        });

        static::updating(function ($model) {
            // if (Schema::hasColumn($model->getTable(), 'updated_by'))
            $model->updated_by = auth()->user()->id ?? null;
        });

        static::deleting(function ($model) {
            // if (Schema::hasColumn($model->getTable(), 'deleted_by'))
            $model->deleted_by = auth()->user()->id ?? null;
            $model->save();
        });
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
