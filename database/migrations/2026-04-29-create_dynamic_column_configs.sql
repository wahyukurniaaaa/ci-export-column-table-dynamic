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
