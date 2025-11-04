<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\CreatedUpdatedDeletedByTrait;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    use HasFactory, CreatedUpdatedDeletedByTrait, SoftDeletes;

    protected $fillable = ['file_name', 'file_path', 'attachment_type_id', 'modelable_id', 'modelable_type'];

    private $filterableExact = [
        'modelable_type' => 'modelable_type',
        'modelable_id' => 'modelable_id'
    ];
    private $filterableIn = [
        'modelable_ids' => 'modelable_id'
    ];

    public function attachmentType(): BelongsTo
    {
        return $this->belongsTo(AttachmentType::class);
    }

    public function modelable(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (Attachment $attachment) {
            $attachment->uploadFile();
        });

        static::deleting(function (Attachment $attachment) {
            $attachment->moveFile();
        });
    }

    private function uploadFile()
    {
        if (request()->file) {
            $model_name = "App\\Models\\" . request()->modelable_type;
            $model = new $model_name;
            $path_source = !in_array(request()->modelable_type, ['BalanceSheetHead', 'CpcModel', 'Company'])
                ? $model->find(request()->modelable_id)->generatePath() . '/' . request()->modelable_type . '/' . request()->modelable_id
                : '/' . request()->modelable_type . '/' . request()->modelable_id;
            $time = Carbon::now();
            $name = request()->label
                ? request()->label . ' ' . $time->toDateTimeString() . ' ' . request()->file('file')->getClientOriginalName()
                : $time->toDateTimeString() . ' ' . request()->file('file')->getClientOriginalName();
            $file_name = str_replace([' ', ':'], ['_', '-'], $name);
            request()->file->storeAs($path_source, $file_name, 'public');
            $this['modelable_type'] = "App\\Model\\" . request()->modelable_type;
            $this['file_name'] = $file_name;
            $this['file_path'] = $path_source  . '/' . $file_name;
        }
    }

    private function moveFile()
    {
        $model = explode('\\', $this['modelable_type']);
        $new_path = 'trash/' . end($model) . '/' . $this['modelable_id'] . '/' . $this['file_name'];
        Storage::move('public/' . $this['file_path'], 'public/' . $new_path);
        $this->update(["file_path" => $new_path]);
    }

    public function scopeWithAttachmentType($query)
    {
        return $query->leftJoin('attachment_types', 'attachment_types.id', '=', 'attachments.attachment_type_id');
    }

    public function scopeFieldColumns($query)
    {
        return $query->select(
            'attachments.*',
            'attachment_types.id as attachment_type_id',
            'attachment_types.name as attachment_type_name',
        );
    }

    public function scopeFilterBy(Builder $builder)
    {
        collect($this->filterableExact)->each(function ($item, $key) use ($builder) {
            $builder->when(!empty(request($key)), function ($query) use ($item, $key) {
                return $query->where($item, '=', request($key));
            });
        });
        collect($this->filterableIn)->each(function ($item, $key) use ($builder) {
            $builder->when(!empty(request($key)), function ($query) use ($item, $key) {
                return $query->whereIn($item, request($key));
            });
        });
    }

    public function scopeSortByKey($query)
    {
        $key = !empty(request()->sort_key) ? request()->sort_key : "created_at";
        $order = !empty(request()->order) ? request()->order : "desc";

        return $query->orderBy($key, $order);
    }

    public function scopePagination($query)
    {
        $per_page = !empty(request()->per_page) ? request()->per_page : "10";

        return $query->paginate($per_page);
    }
}
