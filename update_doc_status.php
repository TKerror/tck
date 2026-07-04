<?php
session_start();
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'admin'])) {
    header("Location: login.html");
    exit;
}

// DB config
$host = 'localhost';
$db   = 'coop_db';
$user = 'root';
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset('utf8');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = $_POST['student_id'] ?? '';
    $status = $_POST['overall_status'] ?? ''; // 'passed' or 'failed'
    $doc_statuses = $_POST['doc_status'] ?? []; // Array of doc_type => status
    $doc_comments = $_POST['doc_comment'] ?? []; // Array of doc_type => comment
    
    if ($student_id && ($status === 'passed' || $status === 'failed' || $status === 'needs_fix')) {
        // Map 'needs_fix' back to 'not_submitted' for student side, but student will see highlights on cards
        $db_status = ($status === 'needs_fix') ? 'not_submitted' : $status;
        
        // Update general application status in students table
        $stmt = $conn->prepare("UPDATE students SET app_status = ? WHERE student_id = ?");
        $stmt->bind_param("ss", $db_status, $student_id);
        $stmt->execute();
        
        // Update individual document statuses and comments
        if (!empty($doc_statuses)) {
            foreach ($doc_statuses as $doc_type => $s) {
                // If the overall status is 'passed', we should ideally pass all docs
                // But specifically for 'needs_fix', we save individual statuses as defined by the teacher
                $comment = $doc_comments[$doc_type] ?? '';
                $stmtDoc = $conn->prepare("UPDATE documents SET status = ?, comment = ? WHERE student_id = ? AND doc_type = ?");
                $stmtDoc->bind_param("ssss", $s, $comment, $student_id, $doc_type);
                $stmtDoc->execute();
            }
        }
    }
}

header("Location: teacher_check_docs.php");
exit;
$conn->close();
?>
