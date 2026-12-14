<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FlowmeterReportExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles, WithEvents
{
    protected $rows;
    protected string $reportFormat;
    protected int $rowNumber = 0;

    public function __construct($rows, string $reportFormat = 'detail')
    {
        $this->rows = $rows;
        $this->reportFormat = $reportFormat === 'daily_summary' ? 'daily_summary' : 'detail';
    }

    public function collection()
    {
        return $this->rows;
    }

    public function headings(): array
    {
        if ($this->reportFormat === 'daily_summary') {
            return [
                'No',
                'Date (WIB)',
                'Status',
                'Closing Totalizer (L)',
                'Daily Consumption (L)',
                'Keterangan',
            ];
        }

        return [
            'No',
            'Timestamp (WIB)',
            'Status',
            'Totalizer (L)',
            'Keterangan',
        ];
    }

    public function map($row): array
    {
        $this->rowNumber++;

        if ($this->reportFormat === 'daily_summary') {
            return [
                $this->rowNumber,
                $row['date_label'] ?? null,
                $row['status'] ?? null,
                $row['closing_totalizer_liters'] !== null ? round((float) $row['closing_totalizer_liters'], 4) : null,
                $row['daily_consumption_liters'] !== null ? round((float) $row['daily_consumption_liters'], 4) : null,
                $row['keterangan'] ?? '—',
            ];
        }

        return [
            $this->rowNumber,
            $row->recorded_at ? $row->recorded_at->format('Y-m-d H:i:s') : null,
            $row->communication_status,
            $row->decoded_totalizer_liters !== null ? round((float) $row->decoded_totalizer_liters, 4) : null,
            '—',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = max(1, $sheet->getHighestRow());
                $lastCol = $this->reportFormat === 'daily_summary' ? 'F' : 'E';
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:{$lastCol}{$highestRow}");
            },
        ];
    }
}
