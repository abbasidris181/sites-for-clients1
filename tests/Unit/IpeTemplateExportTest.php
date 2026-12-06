<?php

namespace Tests\Unit;

use App\Exports\IpeTemplateExport;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\TestCase;

class IpeTemplateExportTest extends TestCase
{
    public function test_export_preserves_tracking_ids_and_literal_replies(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'ipe-test-');
        $this->assertNotFalse($path);

        try {
            $records = new Collection([
                (object) [
                    'trackingId' => '000123',
                    'resp_code' => '101',
                    'reply' => '=1+1',
                ],
            ]);

            (new IpeTemplateExport($records))->write($path);
            $workbook = IOFactory::createReader('Xlsx')->load($path);

            try {
                $sheet = $workbook->getActiveSheet();
                $this->assertSame(
                    [['tracking_id', 'resp_code', 'reply'], ['000123', '101', '=1+1']],
                    $sheet->toArray(calculateFormulas: false)
                );
                $this->assertSame('s', $sheet->getCell('C2')->getDataType());
            } finally {
                $workbook->disconnectWorksheets();
            }
        } finally {
            unlink($path);
        }
    }
}
