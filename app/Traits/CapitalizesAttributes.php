<?php

namespace App\Traits;

trait CapitalizesAttributes
{
    public static function bootCapitalizesAttributes()
    {
        static::saving(function ($model) {
            foreach ($model->capitalizable as $field) {
                $model->{$field} = ucfirst($model->{$field});
            }
        });
    }
}
