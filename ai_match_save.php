<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

$draft = $_SESSION['match_draft'] ?? [];
if (empty($draft)) {
    header("Location: ai_match_input.php");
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

// Map fields
// Map fields with fallbacks
$student_id = trim($draft['student_id'] ?? $_SESSION['username'] ?? '');
$fullname = trim($draft['full_name'] ?? '');

// If fullname is missing, try to get it from session or don't save
if (empty($fullname)) {
    die("Error: ไม่พบข้อมูลชื่อนักศึกษา กรุณากลับไปกรอกข้อมูลใหม่อีกครั้ง");
}

$major = trim(($draft['department'] ?? '') . ' - ' . ($draft['major'] ?? ''), ' - ');
$gpa = $draft['gpa'] ?? '0.00';
$career_interest = $draft['interest'] ?? '';
$skills = trim(($draft['skill1'] ?? '') . ', ' . ($draft['skill2'] ?? '') . ', ' . ($draft['skill3'] ?? ''), ', ');
$work_mode = $draft['work_format'] ?? '';
$project = ($draft['portfolio_path'] ?? '') . ' | ' . ($draft['cv_path'] ?? '');

// Match company placeholder (will be filled by AI later)
$matchcompany = 'Pending AI Match';

// Ensure the students table has a UNIQUE index on student_id to make this works correctly
$stmt = $conn->prepare("INSERT INTO students (student_id, fullname, major, gpa, career_interest, skills, work_mode, project, matchcompany, app_status, match_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'not_submitted', NOW())
                        ON DUPLICATE KEY UPDATE 
                        fullname=VALUES(fullname), major=VALUES(major), gpa=VALUES(gpa), career_interest=VALUES(career_interest), 
                        skills=VALUES(skills), work_mode=VALUES(work_mode), project=VALUES(project), match_at=NOW()");
$stmt->bind_param("sssssssss", $student_id, $fullname, $major, $gpa, $career_interest, $skills, $work_mode, $project, $matchcompany);

if ($stmt->execute()) {
    // Success - store some info for finish page and clear draft
    $_SESSION['last_submitted_name'] = $fullname;
    $_SESSION['last_submitted_id'] = $student_id;
    unset($_SESSION['match_draft']);
    header("Location: ai_match_finish.php");
} else {
    echo "Error: " . $stmt->error;
}

$stmt->close();
$conn->close();
?>
