<?php

namespace App\Traits;

use Carbon\Carbon;
use App\Models\Reference;

trait HasReferenceTrait
{
    public static function bootHasReferenceTrait()
    {

        static::creating(function ($model) {

            $reference = Reference::where('model', $model->reference_key)->first();
            if (!$reference) {
                return;
            }

            $referenceFormat = $reference->value;

            $resetOption = $reference->reset;
            $referenceName = $model->reference_name ?? "reference";
            if (property_exists($model, 'dateFieldName')) {
                $dateFieldName  = $model->dateFieldName;
            } else {
                $dateFieldName  = "created_at";
            }

            $reference = $model->getReference($referenceFormat, $resetOption, $referenceName, $model->{$dateFieldName});


            $model->{$referenceName} = $reference;
        });
    }


    protected function getReference($referenceFormat, $resetOption, $referenceName, $creation_date = null)
    {
        $creation_date = empty($creation_date) ? Carbon::now() : Carbon::parse($creation_date);

        $variables = ['yyyy' => $creation_date->format('Y'), 'yy' => $creation_date->format('y'), 'mm' => $creation_date->format('m'), 'dd' => $creation_date->format('d')];
        $counters = ['000', '0000', '00000', '000000', '0000000', '00000000', '000000000', '0000000000'];

        $structSearch = $referenceFormat;

        $structSave = $referenceFormat;
        $nbrVariables = 1;
        $VariablesFind = [];
        $Variables = [];

        $split = explode("{", $referenceFormat);
        foreach ($split as $k => $v) {
            if (strpos($split[$k], "}") === false)
                unset($split[$k]);
            else
                $split[$k] = substr($split[$k], 0, strpos($split[$k], "}"));
        }
        $split = array_values($split);
        $pos = -1;

        foreach ($variables as $k => $v) {
            if ($resetOption == 'none') {
                if (strpos($structSearch, '{' . $k . '}') !== false) {
                    $structSearch = str_replace('{' . $k . '}', '([0-9]{' . strlen($k) . '})', $structSearch);
                    $nbrVariables++;
                    $VariablesFind[] = $k;
                }
            } else if ($resetOption == 'y' && ($k == 'mm' || $k == 'dd')) {
                if (strpos($structSearch, '{' . $k . '}') !== false) {
                    $structSearch = str_replace('{' . $k . '}', '([0-9]{' . strlen($k) . '})', $structSearch);
                    $nbrVariables++;
                    $VariablesFind[] = $k;
                }
            } else if ($resetOption == 'm' && ($k == 'dd')) {
                if (strpos($structSearch, '{' . $k . '}') !== false) {
                    $structSearch = str_replace('{' . $k . '}', '([0-9]{' . strlen($k) . '})', $structSearch);
                    $nbrVariables++;
                    $VariablesFind[] = $k;
                }
            } else {
                $structSearch = str_replace('{' . $k . '}', $v, $structSearch);
            }
            $structSave = str_replace('{' . $k . '}', $v, $structSave);
        }

        foreach ($split as $k => $v) {
            if (in_array($v, $VariablesFind))
                $Variables[] = $v;
            if (strpos($v, "0") !== false)
                $pos = count($Variables) + 1;
        }

        $counters = array_flip($counters);
        foreach ($counters as $k => $v) {
            $counters[$k] = '([0-9]{' . strlen($k) . '})';
        }

        $len = 0;
        foreach ($counters as $k => $v) {
            if (strpos($structSave, '{' . $k . '}') !== false) {
                $structSearch = str_replace('{' . $k . '}', '([0-9]{' . strlen($k) . '})' /*'(.)'*/, $structSearch);
                $len = strlen($k);
            }
        }

        $lastReference = static::withoutGlobalScopes()
            ->whereRaw("$referenceName REGEXP '^$structSearch$'")
            ->max($referenceName);

        if (preg_match("/^" . $structSearch . "$/", $lastReference)) {
            $x = preg_replace("/" . $structSearch . "/", "$" . $pos, $lastReference);
        } else {
            $x = 0;
        }

        $oldLen = strlen($x);
        $x++;
        $newLen = strlen($x);

        if ($oldLen != $newLen && $newLen > $len) {
            return -1;
        }

        $x = sprintf('%0' . $len . 'd', $x);

        foreach ($counters as $k => $v) {
            if (strpos($structSave, '{' . $k . '}') !== false) {
                $structSave = str_replace('{' . $k . '}', $x, $structSave);
            }
        }

        return $structSave;
    }
}
