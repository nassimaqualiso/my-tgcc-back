<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\FromArray;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class CompaniesExport implements FromArray, WithHeadings, WithStyles, ShouldAutoSize
{
    protected $companies;
    protected $headers;
    protected $alphabet;

    public function __construct($companies, $headers = [])
    {
        $this->alphabet = range('A', 'Z');
        $this->companies = $companies;
        $this->headers = translateHeader($headers);
    }

    public function array(): array
    {
        return $this->companies;
    }

    public function headings(): array
    {
        return $this->headers;
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:' . $this->alphabet[count($this->headers) - 1] . (count($this->companies) + 1))->getBorders()->getAllBorders()->setBorderStyle('thin');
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
