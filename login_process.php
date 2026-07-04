<?php
session_start();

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

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');
$role     = $_POST['role'] ?? '';

if (!$username || !$password || !$role) {
    header("Location: login.html?error=กรุณากรอกข้อมูลให้ครบ");
    exit;
}

// Hash password (MD5 — matches existing data)
$hashed = md5($password);

$stmt = $conn->prepare("SELECT id, username, role FROM users WHERE username = ? AND password = ? AND role = ?");
$stmt->bind_param("sss", $username, $hashed, $role);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user_data = $result->fetch_assoc();
    $_SESSION['user_id']   = $user_data['id'];
    $_SESSION['username']  = $user_data['username'];
    $_SESSION['role']      = $user_data['role'];

    // Redirect by role
    switch ($user_data['role']) {
        case 'student': header("Location: student_dashboard.php"); break;
        case 'teacher': header("Location: teacher_dashboard.php"); break;
        case 'admin':   header("Location: admin_dashboard.php");   break;
        default:        header("Location: index.php"); break;
    }
} else {
    header("Location: login.html?error=" . urlencode("ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง"));
}

$stmt->close();
$conn->close();
exit;
?>
