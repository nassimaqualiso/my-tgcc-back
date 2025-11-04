<?php

namespace App\Http\Controllers\Api;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Http\Requests\ImportCompanyGroupRequest;
use App\Http\Resources\CompanyGroupResource;
use App\Http\Requests\CompanyGroupRequest;
use App\Services\CompanyGroupService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use App\Models\CompanyGroup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CompanyGroupController extends Controller
{
    public function __construct(protected CompanyGroupService $companyGroupService)
    {
    }

    public function index() {
        $data = CompanyGroup::fieldColumn()
        ->with('company:id,label')
        ->filterBy()->sortByKey()->pagination();
        return CompanyGroupResource::collection($data);
    }

    public function store(CompanyGroupRequest $request): CompanyGroupResource
    {

        $companyGroup = CompanyGroup::create($request->only([
            'label',
            'is_active',

        ]));
        $companyIds = $request->input('company', []);
        if ($request->has('company')) {
            $companyGroup->company()->attach($companyIds);
        }

        return new CompanyGroupResource($companyGroup);
    }

    public function show(CompanyGroup $companyGroup): CompanyGroupResource
    {
        return new CompanyGroupResource($companyGroup);
    }

    public function update(Request $request, CompanyGroup $companyGroup): CompanyGroupResource{

    $companyGroup->update($request->only([
        'label',
        'is_active',
    ]));

    $companyIds = $request->input('company', []);

    if (is_string($companyIds)) {
        $companyIds = explode(',', $companyIds);
    }

    $companyIds = array_map('intval', $companyIds);

    if (!empty($companyIds) && is_array($companyIds)) {
        $companyGroup->company()->sync($companyIds);
    } else {
        Log::error('Invalid company data received', ['company' => $companyIds]);
    }

    return new CompanyGroupResource($companyGroup);
}


    public function destroy($id): JsonResponse
    {
        $companyGroup = CompanyGroup::where('id', $id)->whereDoesntHave('companies')->first();

        if (!$companyGroup) {
            return response()->json([
                'message' => 'Impossible de supprimer le groupe société car il est associé a des sociétés.',
            ], 409);
        }

        $companyGroup->delete();
        return response()->json('is deleted', 200);
    }

    public function export(Request $request): JsonResponse|BinaryFileResponse
    {
        return $this->companyGroupService->exportCompanyGroups($request);
    }

    public function import(ImportCompanyGroupRequest $request): JsonResponse|BinaryFileResponse
    {
        return $this->companyGroupService->importCompanyGroups($request);
    }
}
