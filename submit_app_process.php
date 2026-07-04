<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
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

$student_id = $_SESSION['username'];
$fullname = $_SESSION['user_name'] ?? '';

if (isset($_GET['action']) && $_GET['action'] === 'reset') {
    // Reset to allow editing
    $stmt = $conn->prepare("UPDATE students SET app_status = 'not_submitted' WHERE student_id = ?");
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
} else if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check if student exists
    $check = $conn->prepare("SELECT id FROM students WHERE student_id = ?");
    $check->bind_param("s", $student_id);
    $check->execute();
    $res = $check->get_result();
    
    if ($res->num_rows > 0) {
        // Update to pending
        $stmt = $conn->prepare("UPDATE students SET app_status = 'pending', submit_at = NOW() WHERE student_id = ?");
        $stmt->bind_param("s", $student_id);
        $stmt->execute();
    } else {
        // First time in students table, Insert as pending
        $stmt = $conn->prepare("INSERT INTO students (student_id, fullname, app_status, matchcompany, submit_at) VALUES (?, ?, 'pending', '', NOW())");
        $stmt->bind_param("ss", $student_id, $fullname);
        $stmt->execute();
    }
}

header("Location: submit_docs.php");
exit;
$conn->close();
?>
