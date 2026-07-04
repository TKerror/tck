<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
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

// Fetch Stats
$stats = [
    'total' => 0,
    'passed' => 0,
    'pending' => 0,
    'failed' => 0
];

$res = $conn->query("SELECT status, COUNT(*) as count FROM documents GROUP BY status");
while ($row = $res->fetch_assoc()) {
    $stats['total'] += $row['count'];
    if ($row['status'] == 'ผ่าน') $stats['passed'] = $row['count'];
    elseif ($row['status'] == 'รอตรวจ') $stats['pending'] = $row['count'];
    elseif ($row['status'] == 'ไม่ผ่าน') $stats['failed'] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard อาจารย์ - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="teacher_dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

    <header class="dashboard-header">
        <div class="header-inner">
            <img src="logo.png" alt="Logo" class="logo">
            <div class="header-text">
                <h1>ระบบสหกิจศึกษา คณะเทคโนโลยีอุตสาหกรรม</h1>
                <p>Cooperative Education System Faculty of Industrial Technology</p>
            </div>
        </div>
    </header>

    <main class="dashboard-main">
        <div class="top-controls" style="justify-content: space-between; align-items: flex-start;">
            <div style="display: flex; flex-direction: column;">
                <select name="academic_year" class="academic-year-select">
                    <?php
                    $years = ['2565', '2566', '2567', '2568', '2569'];
                    $semesters = ['1', '2'];
                    foreach ($years as $y) {
                        foreach ($semesters as $s) {
                            $val = "$y/$s";
                            $selected = ($val == '2566/1') ? 'selected' : '';
                            echo "<option value='$val' $selected>$val</option>";
                        }
                    }
                    ?>
                </select>
            </div>
            
            <a href="export_excel.php" class="btn-export" style="background: #10b981; color: white; padding: 12px 25px; border-radius: 30px; text-decoration: none; font-weight: 700; font-size: 16px; display: flex; align-items: center; gap: 10px; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2); transition: all 0.3s ease;">
                <i class="fa-solid fa-file-excel"></i> ส่งออกข้อมูล (Excel)
            </a>
        </div>



        <div class="dashboard-content">
            <!-- Left: Main Actions -->
            <div class="action-cards">
                <div class="menu-card">
                    <div class="card-img">
                        <img src="teacher_icon_std.png" alt="Student Info">
                    </div>
                    <a href="teacher_std_info.php" class="card-btn">ข้อมูลนักศึกษา</a>
                </div>

                <div class="menu-card">
                    <div class="card-img">
                        <img src="teacher_icon_check.png" alt="Check Docs">
                    </div>
                    <a href="teacher_check_docs.php" class="card-btn">ตรวจเอกสาร</a>
                </div>

                <div class="menu-card">
                    <div class="card-img">
                        <img src="teacher_icon_result.png" alt="Check Results">
                    </div>
                    <a href="teacher_review_results.php" class="card-btn">ผลการตรวจเอกสาร</a>
                </div>
            </div>

            <!-- Right: Summary Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-badge total">เอกสารทั้งหมด</div>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-badge passed">เอกสารที่ผ่าน</div>
                    <div class="stat-value"><?php echo $stats['passed']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-badge pending">เอกสารรอตรวจ</div>
                    <div class="stat-value"><?php echo $stats['pending']; ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-badge failed">เอกสารที่ไม่ผ่าน</div>
                    <div class="stat-value"><?php echo $stats['failed']; ?></div>
                </div>
            </div>
        </div>

        <div class="logout-wrapper">
            <a href="logout.php" class="btn-logout">
                <i class="fa-solid fa-house"></i> ออกจากระบบ
            </a>
        </div>
    </main>

</body>
</html>
<?php $conn->close(); ?>
