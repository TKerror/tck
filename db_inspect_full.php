<?php
require_once 'config.php';

$tables = ['students', 'documents', 'users', 'companies', 'match_result'];

foreach ($tables as $table) {
    echo "--- TABLE: $table ---\n";
    $res = $conn->query("SHOW COLUMNS FROM $table");
    if ($res) {
        while ($row = ($res ? $res->fetch_assoc() : null)) {
            echo "Field: {$row['Field']} | Type: {$row['Type']} | Null: {$row['Null']}\n";
        }
    } else {
        echo "Error or table $table does not exist.\n";
    }
    echo "\n";
}
?>
