<?php
require 'config.php';

// If student_id is empty but student_name contains the ID
$sql = "UPDATE documents SET student_id = student_name WHERE student_id IS NULL OR student_id = ''";
if ($conn->query($sql)) {
    echo "Updated student_ids successfully.\\n";
} else {
    echo "Error: " . $conn->error . "\\n";
}

// Since app_status in students table is also likely 'not_submitted', 
// we won't see any in results. Let's force them to be 'pending' or whatever matches.
// The dashboard relies on `app_status`. If they submitted docs, set them to pending if not passed.
$sql2 = "UPDATE students SET app_status = 'pending' WHERE student_id IN (SELECT DISTINCT student_id FROM documents) AND app_status = 'not_submitted'";
$conn->query($sql2);

$conn->close();
?>
