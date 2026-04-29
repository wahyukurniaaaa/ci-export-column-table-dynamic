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

        $this->replaceHeaderVars($sheet, $headerVars);
        [$headerRow, $dataRow] = $this->findHeaderAndDataRow($sheet);
        $markers = $this->scanMarkers($sheet, $headerRow);
        $resolvedGroups = $this->resolveColumns($sheet, $markers, $columnGroups, $headerRow);
        $staticPlaceholders = $this->scanDataPlaceholders($sheet, $dataRow);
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
                $coord = Coordinate::stringFromColumnIndex($c) . $r;
                $val = (string) $sheet->getCell($coord)->getValue();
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
            $coord = Coordinate::stringFromColumnIndex($col) . $headerRow;
            $val = (string) $sheet->getCell($coord)->getValue();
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

            $sheet->insertNewColumnBefore(
                Coordinate::stringFromColumnIndex($insertAt),
                $count
            );

            foreach ($dbCols as $i => $col) {
                $ci = $insertAt + $i;
                $coord = Coordinate::stringFromColumnIndex($ci) . $headerRow;
                $sheet->setCellValue($coord, $col['column_label_en']);
                $this->applyHeaderStyle($sheet, $ci, $headerRow, $col['color_hex']);
            }

            $anchorCoord = Coordinate::stringFromColumnIndex($anchorCol) . $headerRow;
            $sheet->setCellValue($anchorCoord, '');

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
            $coord = Coordinate::stringFromColumnIndex($col) . $dataRow;
            $val = (string) $sheet->getCell($coord)->getValue();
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

            foreach ($staticPlaceholders as $colIndex => $field) {
                $coord = Coordinate::stringFromColumnIndex($colIndex) . $currentRow;
                $sheet->setCellValue($coord, $item[$field] ?? '');
            }

            foreach ($resolvedGroups as $group => $groupInfo) {
                foreach ($groupInfo['cols'] as $j => $col) {
                    $colIndex = $groupInfo['startCol'] + $j;
                    $coord = Coordinate::stringFromColumnIndex($colIndex) . $currentRow;
                    $value    = $item[$col['data_field']] ?? '';
                    $sheet->setCellValue($coord, $value);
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
        $coord = Coordinate::stringFromColumnIndex($col) . $row;
        $sheet->getStyle($coord)->applyFromArray([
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
            $fromCoord = Coordinate::stringFromColumnIndex($col) . $fromRow;
            $toCoord = Coordinate::stringFromColumnIndex($col) . $toRow;
            $style = $sheet->getStyle($fromCoord)->exportArray();
            $sheet->getStyle($toCoord)->applyFromArray($style);
        }
    }
}