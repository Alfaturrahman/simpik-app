<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Get table structure
$columns = DB::select("
    SELECT column_name, data_type, is_nullable, column_default
    FROM information_schema.columns
    WHERE table_name = 'tbl_penjual'
    ORDER BY ordinal_position
");

echo "=== STRUKTUR TBL_PENJUAL ===\n\n";
foreach ($columns as $col) {
    echo "- {$col->column_name} ({$col->data_type}) ";
    echo $col->is_nullable === 'YES' ? 'NULL' : 'NOT NULL';
    if ($col->column_default) {
        echo " DEFAULT {$col->column_default}";
    }
    echo "\n";
}
