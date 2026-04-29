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
     * Return active columns grouped by group_code for a given config-key.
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
