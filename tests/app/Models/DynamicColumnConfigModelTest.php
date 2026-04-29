<?php

namespace Tests\App\Models;

use App\Models\DynamicColumnConfigModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

class DynamicColumnConfigModelTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->model = new DynamicColumnConfigModel();
    }

    public function testGetActiveColumnsGroupedReturnsEmptyWhenNoData()
    {
        $this->model->truncate();

        $result = $this->model->getActiveColumnsGrouped('EXPENSES');

        $this->assertIsArray($result);
        $this->assertEmpty($result);
    }

    public function testGetActiveColumnsGroupedFiltersByConfigKey()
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