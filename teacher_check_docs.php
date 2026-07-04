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

// Fetch Students who are 'pending' (รอตรวจสอบ) and have actually uploaded documents
$students = [];
$res = $conn->query("SELECT DISTINCT s.student_id, s.fullname 
                     FROM students s
                     INNER JOIN documents d ON s.student_id = d.student_id
                     WHERE s.app_status = 'pending' 
                     ORDER BY s.student_id ASC");
while ($row = $res->fetch_assoc()) {
    $students[] = $row;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจเอกสารนักศึกษา - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="teacher_std_info.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .check-container {
            background: #fff;
            border-radius: 25px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }
        .check-item {
            display: flex;
            align-items: center;
            background: #f8fafc;
            margin-bottom: 12px;
            padding: 15px 25px;
            border-radius: 50px;
            gap: 20px;
        }
        .item-num {
            width: 35px;
            height: 35px;
            background: #0ea5e9;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
        }
        .item-name { flex: 1; font-weight: 600; font-size: 16px; }
        .item-id { flex: 1; color: var(--text-muted); font-size: 15px; }
        .badge-status {
            background: #facc15;
            color: #854d0e;
            padding: 6px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
        }
        .btn-check-doc {
            background: #0ea5e9;
            color: white;
            padding: 8px 25px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            font-size: 14px;
            transition: opacity 0.2s;
        }
        .btn-check-doc:hover { opacity: 0.9; }
        .section-title {
            text-align: center;
            margin-bottom: 30px;
            color: var(--secondary-blue);
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
    </style>
</head>
<body>

    <header class="dashboard-header">
        <div class="header-inner">
            <img src="logo.png" alt="Logo" class="logo">
            <div class="header-text">
                <h1>ระบบสหกิจศึกษา คณะเทคโนโลยีอุตสาหกรรม</h1>
                <p>Cooperative Education System Faculty of Industrial Technology</p>
            </div>
            <div class="nav-actions">
                <?php 
                    $back_link = ($_SESSION['role'] === 'admin') ? 'admin_dashboard.php' : 'teacher_dashboard.php';
                    $back_text = ($_SESSION['role'] === 'admin') ? 'หน้าหลักผู้ดูแลระบบ' : 'หน้าหลักอาจารย์';
                ?>
                <a href="<?php echo $back_link; ?>" class="btn-nav-back"><?php echo $back_text; ?></a>
            </div>
        </div>
    </header>

    <main class="info-main">
        <div class="check-container">
            <h2 class="section-title"><i class="fa-solid fa-file-circle-check"></i> ตรวจเอกสารนักศึกษา</h2>
            
            <?php if (empty($students)): ?>
                <div class="empty-state" style="padding: 100px;">ไม่มีนักศึกษาที่รอการตรวจสอบเอกสารในขณะนี้</div>
            <?php else: ?>
                <?php $idx = 1; foreach ($students as $s): ?>
                    <div class="check-item">
                        <div class="item-num"><?php echo $idx++; ?></div>
                        <div class="item-name"><?php echo htmlspecialchars($s['fullname']); ?></div>
                        <div class="item-id">รหัสนักศึกษา <?php echo htmlspecialchars($s['student_id']); ?></div>
                        <div class="badge-status">รอตรวจสอบ</div>
                        <a href="teacher_check_std.php?id=<?php echo $s['student_id']; ?>" class="btn-check-doc">ดูเอกสาร</a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div class="logout-wrapper">
            <a href="teacher_dashboard.php" class="btn-logout">
                <i class="fa-solid fa-house"></i> กลับไปที่หน้าหลัก
            </a>
        </div>
    </main>

</body>
</html>
<?php $conn->close(); ?>
