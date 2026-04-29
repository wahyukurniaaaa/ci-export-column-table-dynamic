# Payroll Excel Export — Dynamic Column Feature
> Dokumentasi konteks pengerjaan fitur generate Excel dengan kolom dinamis berbasis template
> Framework: **CodeIgniter 4** | Library: **PhpSpreadsheet**

---

## Latar Belakang

Fitur export Excel payroll membutuhkan kolom allowance yang **dinamis** — bisa ditambah/dikurangi tanpa ubah kode, dikontrol dari database. Template Excel sudah ada dan harus dipertahankan layoutnya, service yang menyesuaikan diri ke template.

---

## Arsitektur Solusi

```
DB (payroll_column_configs)
        ↓ getActiveColumnsGrouped()
PayrollColumnConfigModel
        ↓
PayrollExcelService
    ├── replaceHeaderVars()       → ganti {nm_xxx} di header
    ├── findHeaderAndDataRow()    → deteksi baris header & data
    ├── scanMarkers()             → temukan {{GROUP:START}}
    ├── resolveColumns()          → insert kolom dinamis, return posisi
    ├── scanDataPlaceholders()    → deteksi {data.field} kolom statis
    └── fillData()                → isi data per baris
        ↓
Controller → download .xlsx
```

---

## Convention Marker di Template Excel

| Marker | Lokasi | Fungsi |
|---|---|---|
| `{nm_xxx}` | Row 1–4, bebas | Variable header (nama, posisi, dll) |
| `{data.field_name}` | Baris data, kolom statis | Placeholder kolom statis, di-clone per record |
| `{{RED:START}}` | Baris header | **Anchor** kolom dinamis group merah |
| `{{YELLOW:START}}` | Baris header | **Anchor** kolom dinamis group kuning |

### Penting:
- `{{GROUP:TOTAL}}` **tidak dipakai** — kolom total disisipkan otomatis oleh service setelah kolom dinamis terakhir
- Kolom dinamis di baris data **tidak perlu placeholder** — service isi langsung by index dari `resolvedGroups`
- Marker `{{GROUP:START}}` dikosongkan oleh service setelah diproses

### Contoh Layout Template (Row 6 = header, Row 7 = data):

```
Row 1: nama        | (kosong) | {nm_employee}
Row 2: posisi      | (kosong) | {nm_posisi}
Row 3: jabatan     | (kosong) | {nm_jabatan}
Row 4: organisasi  | (kosong) | {nm_organisasi}
Row 5: (kosong)
Row 6: ID Karyawan | Nama Lengkap | Lokasi Kerja | Jabatan | {{RED:START}} | {{YELLOW:START}}
Row 7: {data.id_karyawan} | {data.nama_lengkap} | {data.lokasi_kerja} | {data.jabatan} | (kosong) | (kosong)
```

### Hasil setelah service generate (misal RED=6 kolom, YELLOW=6 kolom):

```
Row 6: ID Karyawan | Nama | Lokasi | Jabatan | R1 | R2 | R3 | R4 | R5 | R6 | Total Merah | Y1 | Y2 | Y3 | Y4 | Y5 | Y6 | Total Kuning
Row 7: (data row 1)
Row 8: (data row 2)  ← di-clone oleh service
...
```

---

## Database Schema

```sql
CREATE TABLE payroll_column_configs (
    id             INT PRIMARY KEY AUTO_INCREMENT,
    column_key     VARCHAR(50)  NOT NULL,       -- e.g. 'SALARY', 'D_JHTA'
    column_label_en VARCHAR(100),               -- e.g. 'Basic Salary'
    column_label_id VARCHAR(100),               -- e.g. 'Gaji Pokok'
    group_code     VARCHAR(20)  DEFAULT 'RED',  -- 'RED' atau 'YELLOW'
    data_field     VARCHAR(100),                -- nama field dari query/array data
    is_active      TINYINT      DEFAULT 1,
    color_hex      VARCHAR(10)  DEFAULT '#FF0000',
    sort_order     INT          DEFAULT 0,
    created_at     DATETIME,
    updated_at     DATETIME
);
```

```sql
-- Contoh seed
INSERT INTO payroll_column_configs VALUES
(1,  'SALARY', 'Basic Salary',           'Gaji Pokok',            'RED',    'basic_salary', 1, '#FF0000', 1, NOW(), NOW()),
(2,  'D_JHTA', 'JHT Employee Allowance', 'JHT Employee Allowance','RED',    'd_jhta',       1, '#FF0000', 2, NOW(), NOW()),
(3,  'D_IJPA', 'JP Employee Allowance',  'JP Employee Allowance', 'RED',    'd_ijpa',       1, '#FF0000', 3, NOW(), NOW()),
(4,  'D_JKNA', 'JKN Employee Allowance', 'JKN Employee Allowance','RED',    'd_jkna',       1, '#FF0000', 4, NOW(), NOW()),
(5,  'D_TAXA', 'Tax Allowance',          'Tax Allowance',         'RED',    'd_taxa',       1, '#FF0000', 5, NOW(), NOW()),
(6,  'D_TAR',  'Tax Allowance Resign',   'Tax Allowance Resign',  'RED',    'd_tar',        1, '#FF0000', 6, NOW(), NOW()),
(7,  'SALARY', 'Basic Salary',           'Gaji Pokok',            'YELLOW', 'net_salary',   1, '#FFFF00', 1, NOW(), NOW()),
(8,  'D_JHTA', 'JHT Employee Allowance', 'JHT Employee Allowance','YELLOW', 'net_jhta',     1, '#FFFF00', 2, NOW(), NOW()),
(9,  'D_IJPA', 'JP Employee Allowance',  'JP Employee Allowance', 'YELLOW', 'net_ijpa',     1, '#FFFF00', 3, NOW(), NOW()),
(10, 'D_JKNA', 'JKN Employee Allowance', 'JKN Employee Allowance','YELLOW', 'net_jkna',     1, '#FFFF00', 4, NOW(), NOW()),
(11, 'D_TAXA', 'Tax Allowance',          'Tax Allowance',         'YELLOW', 'net_taxa',     1, '#FFFF00', 5, NOW(), NOW()),
(12, 'D_TAR',  'Tax Allowance Resign',   'Tax Allowance Resign',  'YELLOW', 'net_tar',      1, '#FFFF00', 6, NOW(), NOW());
```

---

## Struktur File

```
app/
├── Controllers/
│   └── PayrollReportController.php
├── Models/
│   └── PayrollColumnConfigModel.php
├── Services/
│   └── PayrollExcelService.php
└── ThirdParty/
    └── excel-templates/
        └── payroll_template.xlsx       ← file template (jangan diedit sembarangan)
```

---

## Kode Lengkap

### 1. PayrollColumnConfigModel.php

```php
<?php
namespace App\Models;

use CodeIgniter\Model;

class PayrollColumnConfigModel extends Model
{
    protected $table      = 'payroll_column_configs';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'column_key', 'column_label_en', 'column_label_id',
        'group_code', 'data_field', 'is_active', 'color_hex', 'sort_order'
    ];

    /**
     * Return kolom aktif dikelompokkan per group_code.
     * ['RED' => [...cols], 'YELLOW' => [...cols]]
     */
    public function getActiveColumnsGrouped(?array $enabledKeys = null): array
    {
        $rows   = $this->where('is_active', 1)->orderBy('sort_order', 'ASC')->findAll();
        $groups = [];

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

---

### 2. PayrollExcelService.php

```php
<?php
namespace App\Services;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use App\Models\PayrollColumnConfigModel;

class PayrollExcelService
{
    protected string $templatePath;
    protected PayrollColumnConfigModel $columnConfigModel;

    public function __construct()
    {
        $this->templatePath      = APPPATH . 'ThirdParty/excel-templates/payroll_template.xlsx';
        $this->columnConfigModel = new PayrollColumnConfigModel();
    }

    // =========================================================================
    // PUBLIC ENTRY POINT
    // =========================================================================

    public function generate(array $headerVars, array $payrollData, ?array $enabledKeys = null): Spreadsheet
    {
        $spreadsheet = IOFactory::load($this->templatePath);
        $sheet       = $spreadsheet->getActiveSheet();

        // 1. Replace {nm_xxx} di header area
        $this->replaceHeaderVars($sheet, $headerVars);

        // 2. Ambil kolom dinamis dari DB, dikelompokkan per group
        $columnGroups = $this->columnConfigModel->getActiveColumnsGrouped($enabledKeys);

        // 3. Temukan baris header & baris data di template
        [$headerRow, $dataRow] = $this->findHeaderAndDataRow($sheet);

        // 4. Scan marker {{GROUP:START}}
        $markers = $this->scanMarkers($sheet, $headerRow);

        // 5. Insert kolom dinamis → return posisi final tiap group
        $resolvedGroups = $this->resolveColumns($sheet, $markers, $columnGroups, $headerRow);

        // 6. Scan placeholder statis {data.field} di data row
        $staticPlaceholders = $this->scanDataPlaceholders($sheet, $dataRow);

        // 7. Isi data
        $this->fillData($sheet, $payrollData, $resolvedGroups, $staticPlaceholders, $dataRow);

        return $spreadsheet;
    }

    // =========================================================================
    // STEP 1: Replace header variables {nm_xxx}
    // =========================================================================

    protected function replaceHeaderVars($sheet, array $vars): void
    {
        foreach ($sheet->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $val = (string) $cell->getValue();
                // Hanya proses cell yang mengandung {xxx} tapi bukan {data.xxx} atau {{xxx}}
                if (str_contains($val, '{') && !str_contains($val, '{data.') && !str_contains($val, '{{')) {
                    foreach ($vars as $key => $value) {
                        $val = str_replace('{' . $key . '}', $value, $val);
                    }
                    $cell->setValue($val);
                }
            }
        }
    }

    // =========================================================================
    // STEP 2: Temukan baris header (ada {{) dan baris data (ada {data.)
    // =========================================================================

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

        if (!$headerRow) throw new \RuntimeException('Header row dengan marker {{GROUP:START}} tidak ditemukan.');
        if (!$dataRow)   throw new \RuntimeException('Data row dengan placeholder {data.xxx} tidak ditemukan.');

        return [$headerRow, $dataRow];
    }

    // =========================================================================
    // STEP 3: Scan marker {{GROUP:START}} → return array posisi
    // =========================================================================

    protected function scanMarkers($sheet, int $headerRow): array
    {
        $markers    = [];
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        for ($col = 1; $col <= $highestCol; $col++) {
            $val = (string) $sheet->getCellByColumnAndRow($col, $headerRow)->getValue();
            if (preg_match('/^\{\{([A-Z]+):START\}\}$/', $val, $m)) {
                $markers[] = [
                    'group' => $m[1],   // RED, YELLOW, GREEN, dst
                    'col'   => $col,
                ];
            }
        }

        return $markers;
    }

    // =========================================================================
    // STEP 4: Insert kolom dinamis per group
    // Return: ['RED' => ['startCol' => 5, 'cols' => [...]], ...]
    // =========================================================================

    protected function resolveColumns($sheet, array $markers, array $columnGroups, int $headerRow): array
    {
        $resolvedGroups = [];

        // Proses dari group paling KANAN ke KIRI
        // agar insert tidak menggeser posisi group lain yang belum diproses
        $sorted = $this->sortGroupsByColDesc($markers, $columnGroups);

        foreach ($sorted as $group => $dbCols) {
            $anchorCol = $this->findAnchorCol($markers, $group);
            $insertAt  = $anchorCol + 1;
            $count     = count($dbCols);

            // Insert kolom: jumlah kolom DB + 1 (untuk kolom Total)
            $sheet->insertNewColumnBefore(
                Coordinate::stringFromColumnIndex($insertAt),
                $count + 1
            );

            // Tulis label + styling tiap kolom dinamis
            foreach ($dbCols as $i => $col) {
                $ci = $insertAt + $i;
                $sheet->setCellValueByColumnAndRow($ci, $headerRow, $col['column_label_en']);
                $this->applyHeaderStyle($sheet, $ci, $headerRow, $col['color_hex']);
            }

            // Kolom Total — otomatis setelah kolom dinamis terakhir
            $totalCol = $insertAt + $count;
            $sheet->setCellValueByColumnAndRow($totalCol, $headerRow, 'Total Pendapatan Kotor');
            $this->applyHeaderStyle($sheet, $totalCol, $headerRow, $dbCols[0]['color_hex']);

            // Kosongkan anchor marker
            $sheet->setCellValueByColumnAndRow($anchorCol, $headerRow, '');

            // Simpan posisi untuk dipakai fillData()
            $resolvedGroups[$group] = [
                'startCol' => $insertAt,   // col index kolom dinamis pertama
                'cols'     => $dbCols,     // array kolom dari DB (berisi data_field)
            ];
        }

        return $resolvedGroups;
    }

    // =========================================================================
    // STEP 5: Scan placeholder statis {data.field} → [colIndex => 'field']
    // =========================================================================

    protected function scanDataPlaceholders($sheet, int $dataRow): array
    {
        $map        = [];
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        for ($col = 1; $col <= $highestCol; $col++) {
            $val = (string) $sheet->getCellByColumnAndRow($col, $dataRow)->getValue();
            if (preg_match('/^\{data\.(.+?)\}$/', $val, $m)) {
                $map[$col] = $m[1]; // colIndex => field name
            }
        }

        return $map;
    }

    // =========================================================================
    // STEP 6: Isi data rows
    // Kolom statis  → dari $staticPlaceholders (scan {data.xxx})
    // Kolom dinamis → langsung by index dari $resolvedGroups (TANPA placeholder)
    // =========================================================================

    protected function fillData(
        $sheet,
        array $data,
        array $resolvedGroups,
        array $staticPlaceholders,
        int $dataRow
    ): void {
        $currentRow = $dataRow;

        foreach ($data as $i => $item) {
            if ($i > 0) {
                $sheet->insertNewRowBefore($currentRow);
                $this->cloneRowStyle($sheet, $dataRow, $currentRow);
            }

            // Isi kolom statis
            foreach ($staticPlaceholders as $colIndex => $field) {
                $sheet->setCellValueByColumnAndRow($colIndex, $currentRow, $item[$field] ?? '');
            }

            // Isi kolom dinamis per group — langsung by index, TANPA placeholder
            foreach ($resolvedGroups as $group => $groupInfo) {
                $total = 0;
                foreach ($groupInfo['cols'] as $j => $col) {
                    $colIndex = $groupInfo['startCol'] + $j;
                    $value    = $item[$col['data_field']] ?? 0;
                    $sheet->setCellValueByColumnAndRow($colIndex, $currentRow, $value);
                    $total += $value;
                }

                // Kolom Total (setelah kolom dinamis terakhir)
                $totalColIndex = $groupInfo['startCol'] + count($groupInfo['cols']);
                $sheet->setCellValueByColumnAndRow($totalColIndex, $currentRow, $total);
            }

            $currentRow++;
        }
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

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
        throw new \RuntimeException("Marker {{{{$group:START}}}} tidak ditemukan di template.");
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

---

### 3. PayrollReportController.php

```php
<?php
namespace App\Controllers;

use App\Services\PayrollExcelService;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PayrollReportController extends BaseController
{
    public function export()
    {
        // Kolom yang dipilih user via checkbox UI (null = semua kolom aktif)
        $enabledKeys = $this->request->getPost('columns');
        // Contoh value: ['SALARY', 'D_JHTA', 'D_JKNA']

        // Data header (bisa dari session/auth user yang sedang login)
        $headerVars = [
            'nm_employee'   => auth()->user()->name,
            'nm_posisi'     => 'Senior Engineer',
            'nm_jabatan'    => 'Tech Lead',
            'nm_organisasi' => 'IT Division',
        ];

        $payrollData = model('PayrollModel')->getForReport();

        $service     = new PayrollExcelService();
        $spreadsheet = $service->generate($headerVars, $payrollData, $enabledKeys);

        $writer   = new Xlsx($spreadsheet);
        $filename = 'payroll_' . date('Ymd_His') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }
}
```

---

## Cara Menambah Group Baru (misal: GREEN)

Tidak perlu ubah kode service sama sekali. Cukup:

**1. Tambah data di DB:**
```sql
INSERT INTO payroll_column_configs VALUES
(13, 'BONUS', 'Bonus', 'Bonus', 'GREEN', 'bonus', 1, '#00AA00', 1, NOW(), NOW());
```

**2. Tambah marker di template Excel:**
```
Row 6: ... | {{RED:START}} | {{YELLOW:START}} | {{GREEN:START}}
```

Selesai. Service akan otomatis handle group `GREEN`.

---

## Catatan Penting

- **Urutan marker di template** harus dari kiri ke kanan sesuai urutan group yang diinginkan
- **Template jangan diubah** kecuali menambah/mengubah marker atau placeholder statis
- **`color_hex` di DB** menentukan warna header kolom — bisa berbeda per kolom dalam satu group
- **`data_field` di DB** harus match persis dengan key di array `$payrollData` yang dikirim ke service
- **Kolom statis** di template baris data wajib pakai format `{data.nama_field}` agar ter-scan otomatis
- **Kolom dinamis** di baris data template **dikosongkan saja** — service isi langsung by index

---

## Status Pengerjaan

- [x] Desain arsitektur & convention marker
- [x] Database schema
- [x] `PayrollColumnConfigModel` — `getActiveColumnsGrouped()`
- [x] `PayrollExcelService` — full flow (replace, scan, resolve, fill)
- [x] `PayrollReportController` — export endpoint
- [x] File template `.xlsx` dengan marker convention
- [ ] Integrasi dengan `PayrollModel::getForReport()` — **sesuaikan field dengan `data_field` di DB**
- [ ] UI checkbox untuk pilih kolom yang ditampilkan
- [ ] Testing: kolom DB lebih banyak dari marker, dan sebaliknya
- [ ] Grand Total row di akhir data
