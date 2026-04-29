<?php
namespace App\Controllers;

use App\Services\DynamicExcelService;
use App\Models\DynamicColumnConfigModel;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelReportController extends BaseController
{
    public function exportExpenses()
    {
        $configKey = 'EXPENSES';

        $enabledKeys = $this->request->getGet('columns')
            ? explode(',', $this->request->getGet('columns'))
            : null;

        $headerVars = [
            'nm_title' => 'Expense Report',
            'nm_date'  => date('Y-m-d'),
        ];

        $dummyData = [
            [
                'id'          => 'EXP001',
                'name'        => 'Office Supplies',
                'item_name'   => 'Printer Paper',
                'qty'         => 10,
                'price'       => 50000,
                'discount'    => 5000,
                'tax'         => 5500,
                'shipping'    => 15000,
                'other_fees'  => 0,
            ],
            [
                'id'          => 'EXP002',
                'name'        => 'Electronics',
                'item_name'   => 'USB Cable',
                'qty'         => 25,
                'price'       => 25000,
                'discount'    => 0,
                'tax'         => 6875,
                'shipping'    => 10000,
                'other_fees'  => 5000,
            ],
            [
                'id'          => 'EXP003',
                'name'        => 'Furniture',
                'item_name'   => 'Office Chair',
                'qty'         => 5,
                'price'       => 350000,
                'discount'    => 25000,
                'tax'         => 40625,
                'shipping'    => 50000,
                'other_fees'  => 0,
            ],
        ];

        $columnModel = new DynamicColumnConfigModel();
        $columnGroups = $columnModel->getActiveColumnsGrouped($configKey, $enabledKeys);

        $service = new DynamicExcelService();
        $templatePath = WRITEPATH . 'uploads/templates/expenses_template.xlsx';

        if (!file_exists($templatePath)) {
            throw new \RuntimeException("Template not found: $templatePath. Please create the template first.");
        }

        $spreadsheet = $service->generate($templatePath, $headerVars, $dummyData, $columnGroups);

        $writer = new Xlsx($spreadsheet);
        $filename = 'expenses_' . date('Ymd_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    public function index()
    {
        return view('excel_report/index');
    }
}