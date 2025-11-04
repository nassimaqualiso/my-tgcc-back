<?php

namespace App\Http\Controllers;

use App\Enums\IsActiveEnum;
use App\Exports\AccountTypeExport;
use App\Http\Resources\AccountTypeResource;
use App\Imports\AccountTypesImport;
use App\Models\AccountType;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AccountTypeController extends Controller
{
    public function index()
    {
        $accountTypes = AccountType::query()
            ->sortByKey()
            ->filterBy()
            ->pagination();

        return AccountTypeResource::collection($accountTypes);
    }
    public function active()
    {
        $accountTypes = AccountType::query()
            ->sortByKey()
            ->withRelations()
            ->where('is_active', IsActiveEnum::ACTIVE->value)
            ->get();

        return AccountTypeResource::collection($accountTypes);
    }

    public function store(Request $request)
    {
        $this->validate($request, [
            'label' => 'required|string',
            'is_active' => 'required|in:active,inactive',
            'is_required' => 'required|in:oui,non',
        ]);

        try {
            $accountType = AccountType::create($request->only(['label', 'is_active', 'is_required']));

            return new AccountTypeResource($accountType);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }

    public function update(Request $request)
    {
        $this->validate($request, [
            'id' => 'required|exists:account_types,id',
            'label' => 'required|string',
            'is_active' => 'required|in:active,inactive',
            'is_required' => 'required|in:oui,non',

        ]);

        try {
            $accountType = AccountType::find($request->id);
            $accountType->update($request->only(['label', 'is_active', 'is_required']));

            return new AccountTypeResource($accountType);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }

    public function import(Request $request)
    {
        $this->validate($request, [
            'file' => 'required|file|mimes:xlsx,csv'
        ]);

        $accountTypeImport = new AccountTypesImport;

        try {
            Excel::import($accountTypeImport, $request->file('file'));

            if (!empty($accountTypeImport->rows_errors)) {
                $excludedKeys = ['file'];
                $headers = array_diff_key($request->except($excludedKeys), array_flip($excludedKeys));

                $translatedHeaders = [];
                foreach ($headers as $key => $value) {
                    $translatedHeaders[$key] = AccountType::headersExportExcelErrorsTrans[$key] ?? $key;
                }

                $translatedHeaders[] = 'Errors';



                $filteredErrors = array_map(function ($row) use ($headers) {
                    $filteredRow = [];
                    foreach ($headers as $header => $index) {
                        $filteredRow[$header] = $row[$index] ?? null;
                    }
                    $filteredRow['Errors'] = $row[count($row) - 1] ?? '';
                    return $filteredRow;
                }, $accountTypeImport->rows_errors);

                $export = new AccountTypeExport($filteredErrors, $translatedHeaders);
                return Excel::download($export, 'account-types-errors-' . count($accountTypeImport->rows_errors) . '.xlsx');
            } else {
                return response()->json('', 201);
            }
        } catch (\Throwable $th) {
            info('Error while importing Account Types', [
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
                'file' => $request->file('file'),
            ]);
            return response()->json(['error' => $th->getMessage()], 500);
        }
    }

    public function export(Request $request)
    {
        request()->is_for_excel = true;
        try {
            $data = AccountType::fieldColumn()
                ->when(empty($request->ids), function ($query) {
                    return $query->filterBy();
                })
                ->byIds($request->ids)
                ->sortByKey()
                ->get();
            if (!empty($data)) {
                $accountTypesResource = collect(AccountTypeResource::collection($data));
                $export = new AccountTypeExport($accountTypesResource->toArray(), AccountType::headersExportExcel);
                return Excel::download($export, 'account_types.xlsx');
            }
            return response()->json(['error' => 'No account type found for export'], 404);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function destroy(AccountType $accountType)
    {
        try {
            if ($accountType->accountTypeDets->count() > 0) {
                return response()->json(['message' => 'type de compte ne peut pas être supprimé s\'il est affecté à un type de compte DET.'], 403);
            }
            $accountType->delete();
            return response()->json('', 204);
        } catch (\Throwable $th) {
            return response()->json(['message' => $th->getMessage()], 500);
        }
    }
}
