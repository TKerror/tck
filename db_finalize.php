<?php
require_once 'config.php';

$tables = [
    'students' => [
        'app_status' => "VARCHAR(50) DEFAULT 'not_submitted'",
        'app_comment' => "TEXT NULL",
        'submit_at' => "DATETIME NULL",
        'match_at' => "DATETIME NULL"
    ],
    'documents' => [
        'doc_type' => "VARCHAR(50) NULL",
        'student_id' => "VARCHAR(20) NULL"
    ],
    'match_result' => [
        'batch_id' => "VARCHAR(50) NULL",
        'created_at' => "DATETIME DEFAULT CURRENT_TIMESTAMP"
    ]
];

foreach ($tables as $table => $cols) {
    foreach ($cols as $col => $def) {
        $res = $conn->query("SHOW COLUMNS FROM $table LIKE '$col'");
        if ($res->num_rows == 0) {
            echo "Adding column $col to $table...\n";
            $conn->query("ALTER TABLE $table ADD COLUMN $col $def");
            if ($conn->error) echo "Error adding $col: " . $conn->error . "\n";
        }
    }
}

echo "Final database check complete.\n";
?>
