<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class IpeTemplateExport
{
    public function __construct(private Collection $records)
    {
    }

    public function write(string $path): void
    {
        $workbook = new Spreadsheet;
        $sheet = $workbook->getActiveSheet();
        $sheet->fromArray(['tracking_id', 'resp_code', 'reply']);

        $row = 2;
        foreach ($this->records as $record) {
            $sheet->setCellValueExplicit('A'.$row, (string) $record->trackingId, DataType::TYPE_STRING);
            $sheet->setCellValue('B'.$row, $record->resp_code);

            if ($record->reply !== null) {
                $sheet->setCellValueExplicit('C'.$row, (string) $record->reply, DataType::TYPE_STRING);
            }

            $row++;
        }

        try {
            (new Xlsx($workbook))->save($path);
        } finally {
            $workbook->disconnectWorksheets();
        }
    }
}
