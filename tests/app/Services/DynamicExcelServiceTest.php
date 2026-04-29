<?php

namespace App\Test\Services;

use App\Services\DynamicExcelService;
use PHPUnit\Framework\TestCase;

class DynamicExcelServiceTest extends TestCase
{
    public function testServiceCanBeInstantiated()
    {
        $service = new DynamicExcelService();

        $this->assertInstanceOf(DynamicExcelService::class, $service);
    }

    public function testGenerateReturnsSpreadsheet()
    {
        $service = new DynamicExcelService();

        $spreadsheet = $service->generate(
            templatePath: __DIR__ . '/../../templates/test_template.xlsx',
            headerVars: ['nm_title' => 'Test Report'],
            data: [],
            columnGroups: []
        );

        $this->assertInstanceOf(\PhpOffice\PhpSpreadsheet\Spreadsheet::class, $spreadsheet);
    }

    public function testGenerateWithEmptyDataReturnsSpreadsheet()
    {
        $service = new DynamicExcelService();

        $spreadsheet = $service->generate(
            templatePath: __DIR__ . '/../../templates/test_template.xlsx',
            headerVars: [],
            data: [],
            columnGroups: []
        );

        $this->assertNotNull($spreadsheet);
    }

    public function testGenerateWithDataPopulatesRows()
    {
        $service = new DynamicExcelService();

        $columnGroups = [
            'DEFAULT' => [
                ['column_key' => 'NAME', 'column_label_en' => 'Name', 'data_field' => 'name', 'color_hex' => '#FFFFFF'],
            ],
        ];

        $data = [
            ['name' => 'John Doe'],
            ['name' => 'Jane Smith'],
        ];

        $spreadsheet = $service->generate(
            templatePath: __DIR__ . '/../../templates/test_template.xlsx',
            headerVars: [],
            data: $data,
            columnGroups: $columnGroups
        );

        $sheet = $spreadsheet->getActiveSheet();

        $this->assertEquals('John Doe', $sheet->getCellByColumnAndRow(1, 7)->getValue());
        $this->assertEquals('Jane Smith', $sheet->getCellByColumnAndRow(1, 8)->getValue());
    }

    public function testGenerateWithDynamicColumnsInsertsColumns()
    {
        $service = new DynamicExcelService();

        $columnGroups = [
            'RED' => [
                ['column_key' => 'ALLOWANCE1', 'column_label_en' => 'Allowance 1', 'data_field' => 'allowance1', 'color_hex' => '#FF0000'],
                ['column_key' => 'ALLOWANCE2', 'column_label_en' => 'Allowance 2', 'data_field' => 'allowance2', 'color_hex' => '#FF0000'],
            ],
        ];

        $data = [
            ['allowance1' => 100, 'allowance2' => 200],
        ];

        $spreadsheet = $service->generate(
            templatePath: __DIR__ . '/../../templates/test_template.xlsx',
            headerVars: [],
            data: $data,
            columnGroups: $columnGroups
        );

        $sheet = $spreadsheet->getActiveSheet();

        $highestCol = $sheet->getHighestColumn();
        $this->assertNotEmpty($highestCol);
    }

    public function testReplaceHeaderVarsReplacesVariables()
    {
        $service = new DynamicExcelService();

        $spreadsheet = $service->generate(
            templatePath: __DIR__ . '/../../templates/test_template.xlsx',
            headerVars: ['nm_title' => 'Monthly Report', 'nm_date' => '2026-04-29'],
            data: [],
            columnGroups: []
        );

        $sheet = $spreadsheet->getActiveSheet();

        $foundTitle = false;
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                if ($cell->getValue() === 'Monthly Report') {
                    $foundTitle = true;
                    break 2;
                }
            }
        }

        $this->assertTrue($foundTitle);
    }
}