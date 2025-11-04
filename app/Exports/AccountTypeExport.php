<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;



class AccountTypeExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    public $data, $headers, $alphabet;

    public function __construct($data, $headers = [])
    {
        $this->data = $data;
        $this->headers = $headers;
        $this->alphabet = range('A', 'Z');
    }

    public function array(): array
    {
        return $this->data;
    }

    public function headings(): array
    {
        return $this->headers;
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:' . $this->alphabet[count($this->headers) - 1] . (count($this->data) + 1))->getBorders()->getAllBorders()->setBorderStyle('thin');
        return [
            1    => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'ffffff']],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['argb' => "1778bd"],
                ],
            ],
        ];
    }
}
