<?php
require 'config.php';

$sql = "ALTER TABLE match_result 
        ADD COLUMN IF NOT EXISTS match_score INT NULL,
        ADD COLUMN IF NOT EXISTS chance_score INT NULL,
        ADD COLUMN IF NOT EXISTS reasoning TEXT NULL";

if ($conn->query($sql)) {
    echo "Successfully added missing AI matching columns (match_score, chance_score, reasoning).\\n";
} else {
    echo "Error modifying table: " . $conn->error . "\\n";
}

$conn->close();
?>
