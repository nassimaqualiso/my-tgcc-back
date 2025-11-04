<?php

namespace App\Services;

use App\Models\CompanyGroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\CompanyGroupsExport;
use App\Http\Resources\CompanyGroupResource;
use App\Imports\CompanyGroupsImport;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CompanyGroupService
{
    public function exportCompanyGroups($request): JsonResponse|BinaryFileResponse
    {
        request()->is_for_excel = true;

        $companyGroups = CompanyGroup::fieldColumn()
            ->when(empty($request->ids), function ($query) {
                return $query->filterBy();
            })
            ->byIds($request->ids)
            ->sortByKey()
            ->get();

        if (!empty($companyGroups)) {
            $companyGroupsResource = collect(CompanyGroupResource::collection($companyGroups));
            $export = new CompanyGroupsExport($companyGroupsResource->toArray(), CompanyGroup::headersExportExcel);
            return Excel::download($export, 'CompanyGroups.xlsx');
        }

        return response()->json(['error' => 'No company group found for export'], 404);
    }

    public function importCompanyGroups($request): JsonResponse|BinaryFileResponse
    {
        $companyGroupsImport = new CompanyGroupsImport;

        try {
            Excel::import($companyGroupsImport, $request->file('file'));

            if (!empty($companyGroupsImport->rows_errors)) {
                $excludedKeys = ['file'];
                $headers = array_diff_key($request->except($excludedKeys), array_flip($excludedKeys));

                $translatedHeaders = [];
                foreach ($headers as $key => $value) {
                    $translatedHeaders[$key] = CompanyGroup::headersExportExcelErrorsTrans[$key] ?? $key;
                }

                $translatedHeaders[] = 'Errors';

                $filteredErrors = array_map(function ($row) use ($headers) {
                    $filteredRow = [];
                    foreach ($headers as $header => $index) {
                        $filteredRow[$header] = $row[$index] ?? null;
                    }
                    $filteredRow['Errors'] = $row[count($row) - 1] ?? '';
                    return $filteredRow;
                }, $companyGroupsImport->rows_errors);

                $export = new CompanyGroupsExport($filteredErrors, $translatedHeaders);
                return Excel::download($export, 'company-groups-errors-' . count($companyGroupsImport->rows_errors) . '.xlsx');
            } else {
                return response()->json('', 201);
            }
        } catch (\Throwable $th) {
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }
}
