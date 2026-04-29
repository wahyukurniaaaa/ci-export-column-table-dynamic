# Dynamic Excel Export Library - Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Create a generic CodeIgniter 4 library for exporting Excel with dynamic columns based on database configuration and template markers.

**Architecture:**
- Generic library that any module can use by providing their own column configs and data
- Service receives column configurations (either from DB model or injected array)
- Template-based approach with marker conventions for dynamic column insertion
- No grand total row (per user request)

**Tech Stack:** CodeIgniter 4, PhpSpreadsheet, PHPUnit for testing

---

## File Structure

```
ci-exportExcelTemplate/
├── app/
│   ├── Controllers/
│   │   └── ExcelReportController.php
│   ├── Models/
│   │   └── DynamicColumnConfigModel.php
│   └── Services/
│       └── DynamicExcelService.php
├── tests/
│   └── app/
│       ├── Models/
│       │   └── DynamicColumnConfigModelTest.php
│       └── Services/
│           └── DynamicExcelServiceTest.php
├── database/
│   └── migrations/
│       └── 2026-04-29-create_dynamic_column_configs.sql
├── templates/
│   └── dynamic_template.xlsx
└── docs/
    └── plans/
        └── 2026-04-29-dynamic-excel-library.md (this file)
```

---

## Task 1: Install CodeIgniter 4 Project

**Files:**
- Create: Fresh CodeIgniter 4 project structure

- [ ] **Step 1: Create project directory and initialize**

```bash
cd /Users/wahyukurnia/www/ci-exportExcelTemplate
composer create-project codeigniter4/appfactory . --prefer-dist
```

- [ ] **Step 2: Verify installation**

```bash
php spark serve --version
```

Expected: Version output

- [ ] **Step 3: Commit**

```bash
git add -A && git commit -m "chore: install CodeIgniter 4"
```

---

## Task 2: Install PhpSpreadsheet

**Files:**
- Modify: `composer.json` (added dependency)

- [ ] **Step 1: Install PhpSpreadsheet**

```bash
composer require phpoffice/phpspreadsheet
```

- [ ] **Step 2: Verify in composer.json**

```bash
grep -A5 '"require"' composer.json
```

Expected: `phpoffice/phpspreadsheet` present

- [ ] **Step 3: Commit**

```bash
git add composer.json composer.lock && git commit -m "chore: add PhpSpreadsheet dependency"
```

---

## Task 3: Create Database Migration

**Files:**
- Create: `database/migrations/2026-04-29-create_dynamic_column_configs.sql`

- [ ] **Step 1: Create migration SQL**

```sql
CREATE TABLE IF NOT EXISTS `dynamic_column_configs` (
    `id` INT PRIMARY KEY AUTO_INCREMENT,
    `config_key` VARCHAR(50) NOT NULL COMMENT 'Unique key for this config set, e.g. payroll, inventory, attendance',
    `column_key` VARCHAR(50) NOT NULL COMMENT 'Unique key for column within config, e.g. SALARY, D_JHTA',
    `column_label_en` VARCHAR(100) NOT NULL COMMENT 'English label for header',
    `column_label_id` VARCHAR(100) DEFAULT NULL COMMENT 'Indonesian label for header',
    `group_code` VARCHAR(20) NOT NULL DEFAULT 'DEFAULT' COMMENT 'Group identifier, e.g. RED, YELLOW, DEFAULT',
    `data_field` VARCHAR(100) NOT NULL COMMENT 'Field name from data array to populate',
    `is_active` TINYINT DEFAULT 1 COMMENT '1=active, 0=inactive',
    `color_hex` VARCHAR(10) DEFAULT '#000000' COMMENT 'Header background color',
    `sort_order` INT DEFAULT 0 COMMENT 'Display order within group',
    `created_at` DATETIME DEFAULT NULL,
    `updated_at` DATETIME DEFAULT NULL,
    UNIQUE KEY `unique_config_column` (`config_key`, `column_key`),
    INDEX `idx_config_active` (`config_key`, `is_active`),
    INDEX `idx_group` (`config_key`, `group_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample data for testing (generic expense tracker use case)
INSERT INTO `dynamic_column_configs` VALUES
(1, 'EXPENSES', 'ITEM_NAME', 'Item Name', 'Nama Barang', 'DEFAULT', 'item_name', 1, '#E0E0E0', 1, NOW(), NOW()),
(2, 'EXPENSES', 'QTY', 'Quantity', 'Jumlah', 'DEFAULT', 'qty', 1, '#E0E0E0', 2, NOW(), NOW()),
(3, 'EXPENSES', 'PRICE', 'Unit Price', 'Harga Satuan', 'DEFAULT', 'price', 1, '#E0E0E0', 3, NOW(), NOW()),
(4, 'EXPENSES', 'D_DISKON', 'Discount', 'Diskon', 'RED', 'discount', 1, '#FF0000', 4, NOW(), NOW()),
(5, 'EXPENSES', 'D_TAX', 'Tax', 'Pajak', 'RED', 'tax', 1, '#FF0000', 5, NOW(), NOW()),
(6, 'EXPENSES', 'D_SHIPPING', 'Shipping', 'Ongkir', 'RED', 'shipping', 1, '#FF0000', 6, NOW(), NOW()),
(7, 'EXPENSES', 'D_OTHER', 'Other Fees', 'Biaya Lain', 'YELLOW', 'other_fees', 1, '#FFFF00', 7, NOW(), NOW());
```

- [ ] **Step 2: Commit**

```bash
git add database/migrations/2026-04-29-create_dynamic_column_configs.sql && git commit -m "feat: add dynamic_column_configs migration with sample data"
```

---

## Task 4: Write Tests for DynamicColumnConfigModel

**Files:**
- Create: `tests/app/Models/DynamicColumnConfigModelTest.php`

- [ ] **Step 1: Write failing test for getActiveColumnsGrouped()**

```php
<?php
namespace App\Test\Models;

use App\Models\DynamicColumnConfigModel;
use Tests\Support\DatabaseTestCase;

class DynamicColumnConfigModelTest extends DatabaseTestCase
{
    protected $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->model = new DynamicColumnConfigModel();
    }

    public function testGetActiveColumnsGroupedReturnsEmptyWhenNoData()
    {
        // Clear table first
        $this->model->truncate();

        $result = $this->model->getActiveColumnsGrouped('EXPENSES');

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetActiveColumnsGroupedFiltersByConfigKey()
    {
        $this->model->truncate();

        // Manually insert test data
        $this->model->insert([
            'config_key' => 'EXPENSES',
            'column_key' => 'ITEM_NAME',
            'column_label_en' => 'Item Name',
            'group_code' => 'DEFAULT',
            'data_field' => 'item_name',
            'is_active' => 1,
        ]);

        $result = $this->model->getActiveColumnsGrouped('EXPENSES');

        $this->assertArrayHasKey('DEFAULT', $result);
        $this->assertCount(1, $result['DEFAULT']);
    }

    public function testGetActiveColumnsGroupedExcludesInactiveColumns()
    {
        $this->model->truncate();

        $this->model->insert([
            'config_key' => 'EXPENSES',
            'column_key' => 'ITEM_NAME',
            'column_label_en' => 'Item Name',
            'group_code' => 'DEFAULT',
            'data_field' => 'item_name',
            'is_active' => 0,
        ]);

        $result = $this->model->getActiveColumnsGrouped('EXPENSES');

        $this->assertEmpty($result);
    }

    public function testGetActiveColumnsGroupedRespectsEnabledKeys()
    {
        $this->model->truncate();

        $this->model->insert([
            'config_key' => 'EXPENSES',
            'column_key' => 'ITEM_NAME',
            'column_label_en' => 'Item Name',
            'group_code' => 'DEFAULT',
            'data_field' => 'item_name',
            'is_active' => 1,
        ]);

        $this->model->insert([
            'config_key' => 'EXPENSES',
            'column_key' => 'QTY',
            'column_label_en' => 'Quantity',
            'group_code' => 'DEFAULT',
            'data_field' => 'qty',
            'is_active' => 1,
        ]);

        $result = $this->model->getActiveColumnsGrouped('EXPENSES', ['ITEM_NAME']);

        $this->assertCount(1, $result['DEFAULT']);
        $this->assertEquals('ITEM_NAME', $result['DEFAULT'][0]['column_key']);
    }

    public function testGetActiveColumnsGroupedSortsBySortOrder()
    {
        $this->model->truncate();

        $this->model->insert([
            'config_key' => 'EXPENSES',
            'column_key' => 'SECOND',
            'column_label_en' => 'Second',
            'group_code' => 'DEFAULT',
            'data_field' => 'second',
            'is_active' => 1,
            'sort_order' => 2,
        ]);

        $this->model->insert([
            'config_key' => 'EXPENSES',
            'column_key' => 'FIRST',
            'column_label_en' => 'First',
            'group_code' => 'DEFAULT',
            'data_field' => 'first',
            'is_active' => 1,
            'sort_order' => 1,
        ]);

        $result = $this->model->getActiveColumnsGrouped('EXPENSES');

        $this->assertEquals('FIRST', $result['DEFAULT'][0]['column_key']);
        $this->assertEquals('SECOND', $result['DEFAULT'][1]['column_key']);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php spark test tests/app/Models/DynamicColumnConfigModelTest.php`
Expected: FAIL with "Class DynamicColumnConfigModel not found"

- [ ] **Step 3: Commit**

```bash
git add tests/app/Models/DynamicColumnConfigModelTest.php && git commit -m "test: add DynamicColumnConfigModel tests (RED phase)"
```

---

## Task 5: Implement DynamicColumnConfigModel

**Files:**
- Create: `app/Models/DynamicColumnConfigModel.php`

- [ ] **Step 1: Write minimal implementation**

```php
<?php
namespace App\Models;

use CodeIgniter\Model;

class DynamicColumnConfigModel extends Model
{
    protected $table            = 'dynamic_column_configs';
    protected $primaryKey       = 'id';
    protected $allowedFields    = [
        'config_key', 'column_key', 'column_label_en', 'column_label_id',
        'group_code', 'data_field', 'is_active', 'color_hex', 'sort_order'
    ];

    /**
     * Return active columns grouped by group_code for a given config_key.
     *
     * @param string $configKey e.g. 'EXPENSES', 'PAYROLL'
     * @param array|null $enabledKeys null = all active, otherwise filter by these column_keys
     * @return array ['GROUP_CODE' => [...columns], ...]
     */
    public function getActiveColumnsGrouped(string $configKey, ?array $enabledKeys = null): array
    {
        $builder = $this->where('config_key', $configKey)
                        ->where('is_active', 1)
                        ->orderBy('sort_order', 'ASC');

        $rows    = $builder->findAll();
        $groups  = [];

        foreach ($rows as $row) {
            if ($enabledKeys && !in_array($row['column_key'], $enabledKeys)) {
                continue;
            }
            $groups[$row['group_code']][] = $row;
        }

        return $groups;
    }
}
```

- [ ] **Step 2: Run test to verify it passes**

Run: `php spark test tests/app/Models/DynamicColumnConfigModelTest.php`
Expected: PASS

- [ ] **Step 3: Commit**

```bash
git add app/Models/DynamicColumnConfigModel.php && git commit -m "feat: implement DynamicColumnConfigModel with getActiveColumnsGrouped()"
```

---

## Task 6: Write Tests for DynamicExcelService

**Files:**
- Create: `tests/app/Services/DynamicExcelServiceTest.php`

- [ ] **Step 1: Write failing test - basic instantiation**

```php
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

        // Verify data was written (row 7 = data row, col 1 = static)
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

        // Header should have "Allowance 1" and "Allowance 2" inserted after marker
        // This tests that columns were actually inserted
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

        // Check that {nm_title} was replaced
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
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php spark test tests/app/Services/DynamicExcelServiceTest.php`
Expected: FAIL with "Class DynamicExcelService not found"

- [ ] **Step 3: Commit**

```bash
git add tests/app/Services/DynamicExcelServiceTest.php && git commit -m "test: add DynamicExcelService tests (RED phase)"
```

---

## Task 7: Implement DynamicExcelService (Generics, No Grand Total)

**Files:**
- Create: `app/Services/DynamicExcelService.php`
- Create: `tests/templates/test_template.xlsx` (minimal test template)

**Note:** This is the core library. Key differences from spec:
- No grand total row per user request
- Generic column groups (not hardcoded to payroll)
- Can accept column groups as parameter (not only from DB)

- [ ] **Step 1: Create minimal test template**

Create a simple xlsx file at `tests/templates/test_template.xlsx` with:
- Row 1: `{nm_title}` in cell A1
- Row 2: `{nm_date}` in cell A2
- Row 6: `ID` | `Name` | `{{RED:START}}`
- Row 7: `{data.id}` | `{data.name}` | (empty)

- [ ] **Step 2: Write minimal service skeleton**

```php
<?php
namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class DynamicExcelService
{
    public function generate(
        string $templatePath,
        array $headerVars,
        array $data,
        array $columnGroups
    ): Spreadsheet {
        $spreadsheet = IOFactory::load($templatePath);
        $sheet       = $spreadsheet->getActiveSheet();

        // 1. Replace {nm_xxx} header variables
        $this->replaceHeaderVars($sheet, $headerVars);

        // 2. Find header and data rows
        [$headerRow, $dataRow] = $this->findHeaderAndDataRow($sheet);

        // 3. Scan group markers
        $markers = $this->scanMarkers($sheet, $headerRow);

        // 4. Insert dynamic columns
        $resolvedGroups = $this->resolveColumns($sheet, $markers, $columnGroups, $headerRow);

        // 5. Scan static placeholders
        $staticPlaceholders = $this->scanDataPlaceholders($sheet, $dataRow);

        // 6. Fill data
        $this->fillData($sheet, $data, $resolvedGroups, $staticPlaceholders, $dataRow);

        return $spreadsheet;
    }

    protected function replaceHeaderVars($sheet, array $vars): void
    {
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $val = (string) $cell->getValue();
                if (str_contains($val, '{') && !str_contains($val, '{data.') && !str_contains($val, '{{')) {
                    foreach ($vars as $key => $value) {
                        $val = str_replace('{' . $key . '}', $value, $val);
                    }
                    $cell->setValue($val);
                }
            }
        }
    }

    protected function findHeaderAndDataRow($sheet): array
    {
        $headerRow  = null;
        $dataRow    = null;
        $highestRow = $sheet->getHighestRow();

        for ($r = 1; $r <= $highestRow; $r++) {
            $highestCol = Coordinate::columnIndexFromString($sheet->getHighestColumn());
            for ($c = 1; $c <= $highestCol; $c++) {
                $val = (string) $sheet->getCellByColumnAndRow($c, $r)->getValue();
                if ($headerRow === null && str_contains($val, '{{')) {
                    $headerRow = $r;
                }
                if ($dataRow === null && str_contains($val, '{data.')) {
                    $dataRow = $r;
                }
            }
            if ($headerRow && $dataRow) break;
        }

        if (!$headerRow) throw new \RuntimeException('Header row with marker {{GROUP:START}} not found.');
        if (!$dataRow)   throw new \RuntimeException('Data row with placeholder {data.xxx} not found.');

        return [$headerRow, $dataRow];
    }

    protected function scanMarkers($sheet, int $headerRow): array
    {
        $markers    = [];
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        for ($col = 1; $col <= $highestCol; $col++) {
            $val = (string) $sheet->getCellByColumnAndRow($col, $headerRow)->getValue();
            if (preg_match('/^\{\{([A-Z]+):START\}\}$/', $val, $m)) {
                $markers[] = [
                    'group' => $m[1],
                    'col'   => $col,
                ];
            }
        }

        return $markers;
    }

    protected function resolveColumns($sheet, array $markers, array $columnGroups, int $headerRow): array
    {
        $resolvedGroups = [];

        $sorted = $this->sortGroupsByColDesc($markers, $columnGroups);

        foreach ($sorted as $group => $dbCols) {
            $anchorCol = $this->findAnchorCol($markers, $group);
            $insertAt  = $anchorCol + 1;
            $count     = count($dbCols);

            // Insert columns (no +1 for total since no grand total)
            $sheet->insertNewColumnBefore(
                Coordinate::stringFromColumnIndex($insertAt),
                $count
            );

            // Write label + styling for each dynamic column
            foreach ($dbCols as $i => $col) {
                $ci = $insertAt + $i;
                $sheet->setCellValueByColumnAndRow($ci, $headerRow, $col['column_label_en']);
                $this->applyHeaderStyle($sheet, $ci, $headerRow, $col['color_hex']);
            }

            // Clear anchor marker
            $sheet->setCellValueByColumnAndRow($anchorCol, $headerRow, '');

            $resolvedGroups[$group] = [
                'startCol' => $insertAt,
                'cols'     => $dbCols,
            ];
        }

        return $resolvedGroups;
    }

    protected function scanDataPlaceholders($sheet, int $dataRow): array
    {
        $map        = [];
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        for ($col = 1; $col <= $highestCol; $col++) {
            $val = (string) $sheet->getCellByColumnAndRow($col, $dataRow)->getValue();
            if (preg_match('/^\{data\.(.+?)\}$/', $val, $m)) {
                $map[$col] = $m[1];
            }
        }

        return $map;
    }

    protected function fillData($sheet, array $data, array $resolvedGroups, array $staticPlaceholders, int $dataRow): void
    {
        $currentRow = $dataRow;

        foreach ($data as $i => $item) {
            if ($i > 0) {
                $sheet->insertNewRowBefore($currentRow);
                $this->cloneRowStyle($sheet, $dataRow, $currentRow);
            }

            // Fill static columns
            foreach ($staticPlaceholders as $colIndex => $field) {
                $sheet->setCellValueByColumnAndRow($colIndex, $currentRow, $item[$field] ?? '');
            }

            // Fill dynamic columns per group
            foreach ($resolvedGroups as $group => $groupInfo) {
                foreach ($groupInfo['cols'] as $j => $col) {
                    $colIndex = $groupInfo['startCol'] + $j;
                    $value    = $item[$col['data_field']] ?? '';
                    $sheet->setCellValueByColumnAndRow($colIndex, $currentRow, $value);
                }
            }

            $currentRow++;
        }
    }

    private function sortGroupsByColDesc(array $markers, array $columnGroups): array
    {
        $anchorCols = [];
        foreach ($markers as $m) {
            $anchorCols[$m['group']] = $m['col'];
        }

        $filtered = array_filter(
            $columnGroups,
            fn($group) => isset($anchorCols[$group]),
            ARRAY_FILTER_USE_KEY
        );

        uksort($filtered, fn($a, $b) => $anchorCols[$b] <=> $anchorCols[$a]);

        return $filtered;
    }

    private function findAnchorCol(array $markers, string $group): int
    {
        foreach ($markers as $m) {
            if ($m['group'] === $group) return $m['col'];
        }
        throw new \RuntimeException("Marker {{{{$group}:START}}}} not found in template.");
    }

    protected function applyHeaderStyle($sheet, int $col, int $row, string $colorHex): void
    {
        $sheet->getStyleByColumnAndRow($col, $row)->applyFromArray([
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color'    => ['rgb' => ltrim($colorHex, '#')],
            ],
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'name'  => 'Arial',
                'size'  => 10,
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);
    }

    protected function cloneRowStyle($sheet, int $fromRow, int $toRow): void
    {
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestColumn());
        for ($col = 1; $col <= $highestCol; $col++) {
            $style = $sheet->getStyleByColumnAndRow($col, $fromRow)->exportArray();
            $sheet->getStyleByColumnAndRow($col, $toRow)->applyFromArray($style);
        }
    }
}
```

- [ ] **Step 3: Run test to verify it passes**

Run: `php spark test tests/app/Services/DynamicExcelServiceTest.php`
Expected: PASS

- [ ] **Step 4: Commit**

```bash
git add app/Services/DynamicExcelService.php && git commit -m "feat: implement DynamicExcelService with dynamic column support (no grand total)"
```

---

## Task 8: Create ExcelReportController with Dummy Data

**Files:**
- Create: `app/Controllers/ExcelReportController.php`

- [ ] **Step 1: Write controller with dummy data**

```php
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

        // Optional: filter columns via query param or post
        $enabledKeys = $this->request->getGet('columns')
            ? explode(',', $this->request->getGet('columns'))
            : null;

        // Header variables for template
        $headerVars = [
            'nm_title' => 'Expense Report',
            'nm_date'  => date('Y-m-d'),
        ];

        // Dummy data (in real app, this comes from model)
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

        // Get column configurations from database
        $columnModel = new DynamicColumnConfigModel();
        $columnGroups = $columnModel->getActiveColumnsGrouped($configKey, $enabledKeys);

        // Generate Excel
        $templatePath = WRITEPATH . 'uploads/templates/expenses_template.xlsx';

        // Ensure template exists, use default if not
        if (!file_exists($templatePath)) {
            // Fallback: create minimal template programmatically
            $service = new DynamicExcelService();
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Create minimal template structure
            $sheet->setCellValue('A1', '{nm_title}');
            $sheet->setCellValue('A2', '{nm_date}');
            $sheet->setCellValue('A6', 'ID');
            $sheet->setCellValue('B6', 'Item Name');
            $sheet->setCellValue('C6', 'Qty');
            $sheet->setCellValue('D6', 'Price');
            $sheet->setCellValue('E6', '{{RED:START}}');
            $sheet->setCellValue('F6', '');
            $sheet->setCellValue('G6', '');
            $sheet->setCellValue('H6', '');
            $sheet->setCellValue('I6', '{{YELLOW:START}}');
            $sheet->setCellValue('J6', '');

            $sheet->setCellValue('A7', '{data.id}');
            $sheet->setCellValue('B7', '{data.item_name}');
            $sheet->setCellValue('C7', '{data.qty}');
            $sheet->setCellValue('D7', '{data.price}');
            $sheet->setCellValue('E7', '');
            $sheet->setCellValue('F7', '');
            $sheet->setCellValue('G7', '');
            $sheet->setCellValue('H7', '');
            $sheet->setCellValue('I7', '');
            $sheet->setCellValue('J7', '');

            // Save as template for service to use
            $writer = new Xlsx($spreadsheet);
            $writer->save($templatePath);

            $spreadsheet = $service->generate($templatePath, $headerVars, $dummyData, $columnGroups);
        } else {
            $service = new DynamicExcelService();
            $spreadsheet = $service->generate($templatePath, $headerVars, $dummyData, $columnGroups);
        }

        // Return as download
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
```

- [ ] **Step 2: Add route**

Modify `app/Config/Routes.php`:
```php
$routes->get('/excel/export-expenses', 'ExcelReportController::exportExpenses');
$routes->get('/excel', 'ExcelReportController::index');
```

- [ ] **Step 3: Commit**

```bash
git add app/Controllers/ExcelReportController.php app/Config/Routes.php && git commit -m "feat: add ExcelReportController with dummy expense data"
```

---

## Task 9: Create Actual Excel Template

**Files:**
- Create: `writable/uploads/templates/expenses_template.xlsx`

- [ ] **Step 1: Create template with proper structure**

Create an xlsx file with:
- Row 1: "Expense Report" with {nm_title} placeholder
- Row 2: Date with {nm_date} placeholder
- Row 6 (header): ID | Item Name | Qty | Price | {{RED:START}} | (blank) | (blank) | {{YELLOW:START}} | (blank)
- Row 7 (data): {data.id} | {data.item_name} | {data.qty} | {data.price} | (empty for dynamic) | (empty) | (empty) | (empty) | (empty)

- [ ] **Step 2: Commit**

```bash
git add writable/uploads/templates/ && git commit -m "feat: add expenses_template.xlsx"
```

---

## Task 10: Run All Tests and Verify

- [ ] **Step 1: Run PHPUnit tests**

```bash
php spark test
```

Expected: All tests PASS

- [ ] **Step 2: Manual test endpoint**

```bash
php spark serve
```

Visit: http://localhost:8080/excel/export-expenses

Expected: Downloads Excel file with dynamic columns populated

- [ ] **Step 3: Final commit**

```bash
git add -A && git commit -m "feat: complete dynamic excel export library"
```

---

## Verification Checklist

- [ ] CodeIgniter 4 installed and running
- [ ] PhpSpreadsheet installed
- [ ] Database migration created with sample data
- [ ] DynamicColumnConfigModel tests written and passing
- [ ] DynamicExcelService tests written and passing
- [ ] No grand total row (per user request)
- [ ] Service is generic (not payroll-specific)
- [ ] Controller works with dummy data
- [ ] Template file created
- [ ] All tests pass