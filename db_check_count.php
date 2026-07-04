<?php
require 'config.php';
$res = $conn->query("SELECT DISTINCT s.student_id, s.fullname, s.app_status FROM students s INNER JOIN documents d ON s.student_id = d.student_id");
echo 'Row count: ' . $res->num_rows . "\\n";
$conn->close();
?>
