<?php
require 'config.php';

echo "Students table:\\n";
$res1 = $conn->query("SELECT student_id, fullname, app_status FROM students");
while ($r = $res1->fetch_assoc()) {
    print_r($r);
}

echo "\\nDocuments table:\\n";
$res2 = $conn->query("SELECT student_id, student_name, status, file_name FROM documents LIMIT 5");
while ($r = $res2->fetch_assoc()) {
    print_r($r);
}

echo "\\nJoined table:\\n";
$res3 = $conn->query("SELECT DISTINCT s.student_id, s.fullname, s.app_status, d.student_id as doc_sid 
                      FROM students s INNER JOIN documents d ON s.student_id = d.student_id");
while ($r = $res3->fetch_assoc()) {
    print_r($r);
}

$conn->close();
?>
