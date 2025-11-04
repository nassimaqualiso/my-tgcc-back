<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AttachmentTypeRequest;
use App\Http\Resources\AttachmentTypeResource;
use App\Models\AttachmentType;
use Illuminate\Http\Request;

class AttachmentTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $attachmentTypes = AttachmentType::query()->filterBy()->sortByKey()->pagination();
        return AttachmentTypeResource::collection($attachmentTypes);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(AttachmentTypeRequest $request)
    {
        $attachmentType = AttachmentType::create($request->all());
        return new AttachmentTypeResource($attachmentType);
    }

    /**
     * Display the specified resource.
     */
    public function show(AttachmentType $attachmentType)
    {
        return new AttachmentTypeResource($attachmentType);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, AttachmentType $attachmentType)
    {
        $attachmentType->update($request->all());
        return new AttachmentTypeResource($attachmentType);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(AttachmentType $attachmentType)
    {
        $attachmentType->delete();
        return response()->json('is deleted', 200);
    }
}
