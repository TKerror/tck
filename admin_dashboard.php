<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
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

// Query for document stats
$res = $conn->query("SELECT status, COUNT(*) as count FROM documents GROUP BY status");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $stats['total'] += $row['count'];
        if ($row['status'] == 'ผ่าน') $stats['passed'] = $row['count'];
        elseif ($row['status'] == 'รอตรวจ') $stats['pending'] = $row['count'];
        elseif ($row['status'] == 'ไม่ผ่าน') $stats['failed'] = $row['count'];
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผู้ดูแลระบบ - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="admin_dashboard.css">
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
        <div class="top-controls">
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

        <div class="dashboard-content">
            <!-- Left & Middle: Main Actions -->
            <div class="main-actions">
                <div class="action-card">
                    <div class="card-icon">
                        <img src="admin_icon_std.png" alt="Students">
                    </div>
                    <a href="teacher_std_info.php" class="card-btn">ข้อมูลนักศึกษา</a>
                </div>
                <div class="action-card">
                    <div class="card-icon">
                        <img src="admin_icon_company.png" alt="Companies">
                    </div>
                    <a href="company_info.php" class="card-btn">ข้อมูลสถานประกอบการ</a>
                </div>
            </div>

            <!-- Right: Stats Panel -->
            <div class="stats-panel">
                <div class="stats-grid-top">
                    <div class="stat-item">
                        <div class="stat-label passed">เอกสารที่ผ่าน</div>
                        <div class="stat-num"><?php echo $stats['passed']; ?></div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-label failed">เอกสารที่ไม่ผ่าน</div>
                        <div class="stat-num"><?php echo $stats['failed']; ?></div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-label pending">เอกสารรอตรวจ</div>
                        <div class="stat-num"><?php echo $stats['pending']; ?></div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-label total">เอกสารทั้งหมด</div>
                        <div class="stat-num"><?php echo $stats['total']; ?></div>
                    </div>
                </div>

                <!-- Secondary Actions (Bottom strip in stats area) -->
                <div class="secondary-actions">
                    <a href="teacher_review_results.php" class="sec-card">
                        <div class="sec-icon"><img src="admin_icon_doc_all.png" alt="All Docs"></div>
                        <div class="sec-label">เอกสารทั้งหมด</div>
                    </a>
                    <a href="teacher_review_results.php?status=passed" class="sec-card">
                        <div class="sec-icon"><img src="admin_icon_doc_pass.png" alt="Approved"></div>
                        <div class="sec-label">เอกสารที่ผ่าน</div>
                    </a>
                    <a href="teacher_review_results.php?status=pending" class="sec-card">
                        <div class="sec-icon"><img src="admin_icon_doc_wait.png" alt="Waiting"></div>
                        <div class="sec-label">เอกสารรอตรวจ</div>
                    </a>
                    <a href="teacher_review_results.php?status=failed" class="sec-card">
                        <div class="sec-icon"><img src="admin_icon_doc_fail.png" alt="Rejected"></div>
                        <div class="sec-label">เอกสารที่ไม่ผ่าน</div>
                    </a>
                </div>
            </div>
        </div>

        <div class="footer-actions">
            <a href="logout.php" class="btn-logout">
                <i class="fa-solid fa-house"></i> ออกจากระบบ
            </a>
        </div>
    </main>

</body>
</html>
<?php $conn->close(); ?>
