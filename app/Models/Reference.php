<?php

namespace App\Models;

use App\Traits\CreatedUpdatedDeletedByTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reference extends Model
{
    use HasFactory, CreatedUpdatedDeletedByTrait;

    protected $fillable = [
        'model',
        'value',
        'reset',
        'isActive'
    ];
}
