<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRequest;
use App\Http\Requests\CompanyUpdateRequest;
use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Services\CompanyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

use Carbon\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompanyController extends Controller
{
    protected $CompanyService;

    public function __construct(CompanyService $CompanyService)
    {
        $this->CompanyService = $CompanyService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $Companies = $this->CompanyService->getCompanies($request, false);
        return CompanyResource::collection($Companies);
    }

    public function getOnlyActiveCompanies(): JsonResponse
    {
        $data = Company::fieldColumn()->companyActive()->get();
        return response()->json($data, 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CompanyRequest $request)
    {
        $Company = $this->CompanyService->storeCompany($request);
        return new CompanyResource($Company);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $Company = Company::findOrFail($id);
        return new CompanyResource($Company);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CompanyUpdateRequest $request, Company $Company)
    {
        try {
            $updatedCompany = $this->CompanyService->updateCompany($request, $Company);
            return new CompanyResource($updatedCompany);
        } catch (\Throwable $th) {
            return response()->json([
                'message' => $th->getMessage(),
            ], $th->getCode() ?: 400);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $Company = Company::where('id', $id)->whereDoesntHave('chartAccounts')->first();

        if (!$Company) {
            return response()->json([
                'message' => 'Impossible de supprimer la société car elle a des plan comptable associés.',
            ], 409);
        }

        $Company->delete();

        $userId = $this->CompanyService->userId();
        $cacheKey = 'companies_' .$userId;
        $companies = Cache::get($cacheKey);
        return response()->json('Company is deleted', 200);
    }

    public function export(Request $request): JsonResponse|BinaryFileResponse
    {
        return $this->CompanyService->exportCompanies($request);
    }
}
