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
        return [
            'No',
            'Timestamp (WIB)',
            'Status',
            'Totalizer (m³)',
            'Totalizer (L)',
            'Dosing Count',
            'Reg 40001',
            'Reg 40002',
            'Reg 40003',
            'Reg 40004',
            'Decoder',
            'Error Message',
        ];
    }

    public function map($row): array
    {
        $this->rowNumber++;
        $regs = is_array($row->raw_registers_totalizer) ? $row->raw_registers_totalizer : null;

        return [
            $this->rowNumber,
            $row->recorded_at ? $row->recorded_at->format('Y-m-d H:i:s') : null,
            $row->communication_status,
            $row->decoded_totalizer_m3 !== null ? round((float) $row->decoded_totalizer_m3, 6) : null,
            $row->decoded_totalizer_liters !== null ? round((float) $row->decoded_totalizer_liters, 4) : null,
            $row->dosing_count !== null ? (int) $row->dosing_count : null,
            isset($regs[0]) ? (int) $regs[0] : null,
            isset($regs[1]) ? (int) $regs[1] : null,
            isset($regs[2]) ? (int) $regs[2] : null,
            isset($regs[3]) ? (int) $regs[3] : null,
            $row->decoder_version ?? null,
            $row->error_message ?? null,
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
                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:L{$highestRow}");
            },
        ];
    }
}
