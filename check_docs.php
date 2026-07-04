<?php
require 'config.php';
$res = $conn->query("SELECT id, student_name, student_id, doc_type, status FROM documents LIMIT 10");
while ($r = $res->fetch_assoc()) print_r($r);
$conn->close();
?>
