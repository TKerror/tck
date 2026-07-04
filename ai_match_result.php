<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

$student_id = $_SESSION['username'];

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

// Fetch matches for the student with company details
$matches = [];
$batch_id = $_GET['batch_id'] ?? '';

if ($batch_id) {
    $where = "mr.student_id = '$student_id' AND mr.batch_id = '$batch_id'";
} else {
    // If no batch_id, get the latest batch_id for this student
    $res_latest = $conn->query("SELECT batch_id FROM match_result WHERE student_id = '$student_id' ORDER BY created_at DESC LIMIT 1");
    if ($row_latest = $res_latest->fetch_assoc()) {
        $latest_batch = $row_latest['batch_id'];
        $where = "mr.student_id = '$student_id' AND mr.batch_id = '$latest_batch'";
    } else {
        $where = "mr.student_id = '$student_id'"; // Fallback to all if something is weird
    }
}

// Force collation to avoid "Illegal mix of collations" error
$res = $conn->query("SELECT mr.*, c.id as comp_id, c.position, c.`เบอร์ติดต่อ` as contact 
                     FROM match_result mr 
                     LEFT JOIN companies c ON mr.company_name = c.`ชื่อสถานประกอบการ` COLLATE utf8mb4_general_ci
                     WHERE $where 
                     ORDER BY mr.match_score DESC 
                     LIMIT 6");
if (!$res) {
    die("Database Error: " . $conn->error);
}
while ($row = $res->fetch_assoc()) {
    $matches[] = $row;
}

if (empty($matches)) {
    header("Location: ai_match_input.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผลการ MATCH สถานประกอบการ - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="ai_match.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .match-main { padding-top: 20px; }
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
        </div>
    </header>

    <div class="result-nav">
        <div class="container" style="display: flex; justify-content: center; align-items: center;">
            <div style="color: var(--secondary-blue); font-weight: 700; font-size: 16px;">
                <i class="fa-solid fa-robot"></i> วิเคราะห์ผลการ MATCH โดยระบบ AI อัจฉริยะ
            </div>
        </div>
    </div>

    <main class="match-main">
        <div class="container">
            <div class="result-container">
                <div class="result-grid">
                    <?php $i = 1; foreach ($matches as $m): ?>
                        <div class="result-card">
                            <div class="card-header-row">
                                <div class="card-num"><?php echo $i++; ?></div>
                                <div class="company-name"><?php echo htmlspecialchars($m['company_name']); ?></div>
                            </div>
                            
                            <div class="card-content">
                                <!-- Left: Scores -->
                                <div class="score-box">
                                    <div class="score-row">
                                        <div class="score-label">ความเหมาะสม</div>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $m['match_score']; ?>%"><?php echo $m['match_score']; ?>%</div>
                                        </div>
                                    </div>
                                    <div class="score-row">
                                        <div class="score-label">โอกาสที่จะได้ฝึกงาน</div>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $m['chance_score']; ?>%"><?php echo $m['chance_score']; ?>%</div>
                                        </div>
                                    </div>
                                    <div style="margin-top: 15px; font-size: 13px; color: #64748b;">
                                        <div><i class="fa-solid fa-location-dot"></i> ตำแหน่ง: <?php echo htmlspecialchars($m['position'] ?: 'ไม่ระบุ'); ?></div>
                                        <div><i class="fa-solid fa-phone"></i> ติดต่อ: <?php echo htmlspecialchars($m['contact'] ?: '-'); ?></div>
                                    </div>
                                </div>

                                <!-- Right: Reasoning -->
                                <div class="reasoning-box">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                        <div class="detail-header" style="margin-bottom: 0;">เหตุผลสนับสนุน</div>
                                        <?php if ($m['comp_id']): ?>
                                            <a href="company_detail.php?id=<?php echo $m['comp_id']; ?>&from=ai" style="font-size: 12px; color: #0369a1; text-decoration: none; font-weight: 700; background: white; padding: 2px 8px; border-radius: 5px;">
                                                ดูข้อมูลบริษัท <i class="fa-solid fa-chevron-right" style="font-size: 10px;"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                    <div class="reasoning-content">
                                        <?php echo htmlspecialchars($m['reasoning']); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="text-align: center; margin-top: 50px; margin-bottom: 20px;">
                    <a href="student_dashboard.php" class="btn-nav-back" style="padding: 15px 50px; font-size: 16px;">
                        <i class="fa-solid fa-house"></i> กลับไปยังหน้าหลัก
                    </a>
                    <p style="margin-top: 15px; color: #64748b; font-size: 13px;">* คุณสามารถกลับมาดูผลการ MATCH นี้ได้ตลอดเวลาจากหน้าหลัก</p>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
<?php $conn->close(); ?>
