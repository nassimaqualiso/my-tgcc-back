<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttachmentRequest;
use App\Http\Resources\AttachmentResource;
use App\Models\Attachment;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $attachmentTypes = Attachment::query()
            ->fieldColumns()
            ->withAttachmentType()
            ->filterBy()
            ->sortByKey()
            ->pagination();
        return AttachmentResource::collection($attachmentTypes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttachmentRequest $request)
    {
        $attachmentType = Attachment::create($request->all());
        return new AttachmentResource($attachmentType);
    }

    /**
     * Display the specified resource.
     */
    public function show(Attachment $attachment)
    {
        return new AttachmentResource($attachment);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(AttachmentRequest $request, Attachment $attachment)
    {
        $attachment->update($request->all());
        return new AttachmentResource($attachment);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Attachment $attachment)
    {
        $attachment->delete();
        return response()->json('is deleted', 200);
    }

    public function download(Attachment $attachment)
    {
        return Storage::download('public/' . $attachment->file_path, $attachment->file_name);
    }
}
