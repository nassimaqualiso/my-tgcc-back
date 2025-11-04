<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Reference;
use Exception;
use Illuminate\Http\Request;


class ReferenceController extends Controller
{
    public function index()
    {
        return sendResponse(Reference::all());
    }

    public function configReferences(Request $request)
    {
        try {
            foreach ($request->references as $ref) {
                $reference = Reference::findOrFail($ref['id']);
                $reference->update($ref);
            }
        } catch (Exception $e) {
            return $e;
        }

        return sendResponse(Reference::all(), 'references updated Successfully');
    }
}
