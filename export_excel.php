<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'admin'])) {
    die("Access Denied");
}

$host = 'localhost';
$db   = 'coop_db';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset('utf8');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set headers for download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename=coop_students_report_' . date('Y-m-d') . '.csv');

// Print BOM for Excel to recognize UTF-8
echo "\xEF\xBB\xBF";

$output = fopen('php://output', 'w');

// Headers
fputcsv($output, ['รหัสนักศึกษา', 'ชื่อ-นามสกุล', 'สาขาวิชา', 'สถานะการตรวจสอบ']);

$sql = "SELECT student_id, fullname, major, app_status FROM students ORDER BY student_id ASC";
$result = $conn->query($sql);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $status = 'รอส่งเอกสาร / ยังไม่ได้เริ่ม';
        if ($row['app_status'] == 'passed') $status = 'ผ่าน';
        elseif ($row['app_status'] == 'failed') $status = 'ไม่ผ่าน';
        elseif ($row['app_status'] == 'pending') $status = 'รอตรวจ';
        
        fputcsv($output, [
            $row['student_id'],
            $row['fullname'],
            $row['major'],
            $status
        ]);
    }
}

fclose($output);
$conn->close();
?>
