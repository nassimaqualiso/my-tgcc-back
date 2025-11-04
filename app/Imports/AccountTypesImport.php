<?php

namespace App\Imports;

use App\Enums\IsActiveEnum;
use App\Enums\isRequiredEnum;
use App\Models\AccountType;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Row;

class AccountTypesImport implements OnEachRow
{
    public $rows_errors;
    public $errors;

    public function __construct()
    {
        $this->rows_errors = array();
        $this->errors = array();
    }

    public function onRow(Row $row)
    {
        $rowIndex = $row->getIndex();
        $this->errors = array();
        if ($rowIndex > 1) {
            try {
                $row = $row->toArray(null, true);

                if (
                    $row[request('label')] == NULL
                    && $row[request('is_active')] == NULL
                    && $row[request('is_required')] == NULL
                ) {
                    return;
                }

                $mappedRow = [
                    'label' => $row[request('label')],
                    'is_active' => $row[request('is_active')],
                    'is_required' => $row[request('is_required')],
                ];

                $validator = $this->withValidation($mappedRow);

                if ($validator->fails()) {
                    $this->errors = $validator->errors()->all();
                } else {
                    DB::beginTransaction();
                    try {
                        $this->handleAccountTypeCreation($row);
                        DB::commit();
                    } catch (\Throwable $th) {
                        DB::rollBack();
                        $errors[] = "Erreur lors de la création type.";
                    }
                }
            } catch (\Throwable $th) {
                array_push($this->errors, "quelque-chose ne va pas");
                info('Error while importing Account Types', [
                    'error' => $th->getMessage(),
                    'trace' => $th->getTraceAsString()
                ]);
            }
        }
        if (!empty($this->errors)) {
            $errs = implode("\n", $this->errors);
            array_push($row, $errs);
            array_push($this->rows_errors, $row);
        }
    }

    public function withValidation($row)
    {
        return Validator::make($row, [
            'label' => 'required',
            'is_active' => 'required',
            'is_required' => 'required',
        ], [
            'label.required' => 'Libellé est obligatoire',
            'is_active.required' => 'Status est obligatoire',
            'is_required.required' => 'Obligatoire est obligatoire',
        ]);
    }

    public function handleAccountTypeCreation($row): void
    {
        if (!empty($row[request('is_active')])) {
            $validIsActive = [
                'oui' => IsActiveEnum::ACTIVE,
                'yes' => IsActiveEnum::ACTIVE,
                'non' => IsActiveEnum::INACTIVE,
                'no' => IsActiveEnum::INACTIVE,
                'active' => IsActiveEnum::ACTIVE,
                'désactive' => IsActiveEnum::INACTIVE,
                'inactive' => IsActiveEnum::INACTIVE,
            ];

            $isActiveValue = strtolower($row[request('is_active')]);

            if (isset($validIsActive[$isActiveValue])) {
                $row[request('is_active')] = $validIsActive[$isActiveValue]->value;
            } else {
                $this->errors[] = "Valeur de status invalide.";
            }
        }

        if (!empty($row[request('is_required')])) {
            $validIsRequired = [
                'oui' => isRequiredEnum::OUI,
                'yes' => isRequiredEnum::OUI,
                'non' => isRequiredEnum::NON,
                'no' => isRequiredEnum::NON
            ];

            $isRequiredValue = strtolower($row[request('is_required')]);
            if (isset($validIsRequired[$isRequiredValue])) {
                $row[request('is_required')] = $validIsRequired[$isRequiredValue]->value;
            } else {
                $this->errors[] = "Valeur de requis n'est pas valide.";
            }
        }

        if (empty($this->errors)) {
            $existAccountType = $this->checkAccountType($row[request('label')]);

            if ($existAccountType) {
                $this->updateAccountType($row, $existAccountType);
            } else {
                $this->createAccountType($row);
            }
        }
    }
    public function createAccountType(array $data): void
    {
        AccountType::create([
            'label' => $data[request('label')],
            'is_active' => $data[request('is_active')],
            'is_required' => $data[request('is_required')],
        ]);
    }

    public function updateAccountType(array $data, AccountType $accountType): void
    {
        $accountType->update([
            'label' => $data[request('label')],
            'is_active' => $data[request('is_active')],
            'is_required' => $data[request('is_required')]
        ]);
    }

    public function checkAccountType($label)
    {
        $libelle = trim($label);
        return AccountType::whereRaw('lower(label) = lower(?)', [$libelle])->first();
    }
}
