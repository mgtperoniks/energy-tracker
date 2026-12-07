<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ThermocoupleReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $rows;
    protected int $rowNumber = 0;

    public function __construct($rows)
    {
        $this->rows = $rows;
    }

    public function collection()
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return ['No', 'Date', 'Time', 'Temperature (°C)', 'Gun Number', 'Measurement No.', 'No Tuang', 'No Dapur', 'Shift', 'Keterangan'];
    }

    public function map($row): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $row->measured_at ? $row->measured_at->format('Y-m-d') : '-',
            $row->measured_at ? $row->measured_at->format('H:i:s') : '-',
            (int) $row->temperature_raw,
            $row->gun_number !== null ? (int) $row->gun_number : '-',
            (int) $row->measurement_number,
            $row->pour_number !== null ? 'Tuang ' . $row->pour_number : '—',
            $row->furnace_number !== null ? 'Dapur ' . $row->furnace_number : '—',
            $row->shift_number !== null ? 'Shift ' . $row->shift_number : '—',
            $row->description ?: '—',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
