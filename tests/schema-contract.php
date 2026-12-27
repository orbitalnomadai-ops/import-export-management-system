<?php

declare(strict_types=1);

$schema = file_get_contents(__DIR__ . '/../DB/schema-only.sql');
if (!is_string($schema)) {
    throw new RuntimeException('Could not read candidate database schema.');
}

$contracts = [
    'tbl_employee' => ['emp_code', 'full_name', 'email', 'dob', 'passwd', 'emp_type', 'emp_role'],
    'locations' => ['name', 'country'],
    'weight_categories' => ['description'],
    'shipments' => ['departure_location_id', 'arrival_location_id', 'weight_category_id', 'cost', 'duration'],
    'exports' => ['pac_name', 'departure_location_id', 'arrival_location_id', 'num_kg', 'weight_category_id', 'unit_cost', 'total_cost', 'duration', 'date', 'emp_name_id', 'way_sending', 're_name', 're_con', 'se_name', 'se_con'],
];

foreach ($contracts as $table => $columns) {
    if (!preg_match('/CREATE TABLE IF NOT EXISTS `' . preg_quote($table, '/') . '`\s*\((.*?)\) ENGINE=/si', $schema, $match)) {
        throw new RuntimeException("Missing table definition: {$table}");
    }
    foreach ($columns as $column) {
        if (!preg_match('/^\s*`' . preg_quote($column, '/') . '`\s+/m', $match[1])) {
            throw new RuntimeException("Missing {$table}.{$column}");
        }
    }
}

if (strpos($schema, 'FOREIGN KEY') === false || strpos($schema, 'UNIQUE KEY `uq_shipments_route_category`') === false) {
    throw new RuntimeException('Expected foreign keys or route tariff uniqueness are missing.');
}

echo "Import/Export schema contract tests passed for 5 tables and required columns.\n";
