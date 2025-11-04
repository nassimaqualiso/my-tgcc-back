<?php

namespace App\Services;

use App\Enums\Actif;
use App\Enums\IsActiveEnum;
use App\Enums\StatutValiditeAt;
use App\Exports\CompaniesExport;
use App\Http\Resources\CompanyResource;
use Carbon\Carbon;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompanyService
{

    public function userId(){
        $isSuperAdminUser = Auth::user()->hasRole('super admin');
        $Id = null;
        if (!$isSuperAdminUser)
            $Id = Auth::user()->id;
        return $Id ?? "super_admin";
    }

    public function getCompanies(Request $request, $isExport = false)
    {
        $userId = $this->userId();
        $isSuperAdminUser = Auth::user()->hasRole('super admin');

        $filters = $request->only(['label' ,'is_active']);
        $sortKey = $request->get('sort_key', 'companies.created_at');
        $order = strtolower($request->get('order', 'desc'));

        if (!in_array($order, ['asc', 'desc'])) {
            $order = 'desc';
        }
        $cacheKey = 'companies_' .$userId;
        $companies = Cache::get($cacheKey);

        if(!$companies || !empty($filters) || !empty($sortKey) || $request->per_page){
            $query = Company::select('companies.*')
                // ->when(!$isSuperAdminUser, function ($query) use ($userId) {
                //     $query->whereHas('users', function ($Subquery) use ($userId) {
                //         $Subquery->where('user_id', $userId);
                //     });
                // })
                // ->filterBy()
                ->when(empty($request->ids), function ($query) {
                    return $query->filterBy();
                })
                ->byIds($request->ids);

            // $this->applyFilters($query, $filters);
            $this->applySorting($query, $sortKey, $order);
            // $companies = $query->pagination();
            $companies = $isExport ? $query->get() : $query->pagination();
            Cache::put($cacheKey, $companies, now()->addMinutes(10));
        }

        return $companies;
    }

    protected function applyFilters($query, $filters)
    {
        foreach ($filters as $key => $value) {
            if (!empty($value)) {
                if (in_array($key, ['label', 'ice', 'if'])) {
                    $query->where($key, 'like', '%' . $value . '%');
                } else {
                    $query->where($key, $value);
                }
            }
        }
    }

    protected function applySorting($query, $sortKey, $order)
    {
        $sortMapping = [
            'label' => 'label',
            'is_active' => 'is_active'
        ];

        $sortColumn = $sortMapping[$sortKey] ?? 'created_at';
        $query->orderBy($sortColumn, $order);
    }

    public function storeCompany(Request $request)
    {
        // $this->validateCompany($request);
        return $this->insertNewCompany($request);
    }

    protected function insertNewCompany($request)
    {
        $userId = $this->userId();
        $company = new Company();
        $company->fill($request->except(['users', 'usersIds']));
        $company->save();

        $userIds = json_decode($request->usersIds);
        $company->users()->sync($userIds);

        $cacheKey = 'companies_' .$userId;
        Cache::forget($cacheKey);
        return $company;
    }

    public function updateCompany($request, $company){
        $userId = $this->userId();

        $requestData = $request->except(['users', 'usersIds']);
        $updateData = array_map(function ($value) {
            return $value === 'null' ? null : $value;
        }, $requestData);

        if (
            isset($updateData['is_active']) &&
            $company->is_active === IsActiveEnum::ACTIVE->value &&
            $updateData['is_active'] === IsActiveEnum::INACTIVE->value
        ) {
            $hasRelatedChartAccount = $company->chartAccounts()->exists();

            if ($hasRelatedChartAccount) {
                throw new \Exception('Impossible de désactiver une Société associée à un plan comptable.', 400);
            }

            $hasRelatedExercice = $company->exercices()->exists();
            if ($hasRelatedExercice) {
                throw new \Exception('Impossible de désactiver une Société associée à un exercice.', 400);
            }

            $hasRelatedImportFileExample = $company->importFileExamples()->exists();
            if ($hasRelatedImportFileExample) {
                throw new \Exception('Impossible de désactiver une Société associée à un modèle d\'import.', 400);
            }

            $hasRelatedGroups = $company->groups()->exists();
            if($hasRelatedGroups) {
                throw new \Exception('Impossible de désactiver une Société associée à un groupe.', 400);
            }
        }

        $company->update($updateData);

        $userIds = json_decode($request->usersIds);
        $company->users()->sync($userIds);

        $cacheKey = 'companies_' .$userId;
        Cache::forget($cacheKey);
        return $company;
    }

    public function exportCompanies($request): JsonResponse|BinaryFileResponse
    {
        request()->is_for_excel = true;

        $companies = $this->getCompanies($request, true);

        if (!empty($companies)) {
            $companiesResource = collect(CompanyResource::collection($companies));
            $export = new CompaniesExport($companiesResource->toArray(), Company::headersExportExcel);
            return Excel::download($export, 'companies.xlsx');
        }

        return response()->json(['error' => 'No companies found for export'], 404);
    }
}
