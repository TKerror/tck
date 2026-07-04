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

$std_id = $_GET['id'] ?? '';
if (!$std_id) {
    header("Location: teacher_std_info.php");
    exit;
}

// Fetch Student Profile
$stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->bind_param("s", $std_id);
$stmt->execute();
$result = $stmt->get_result();
$s = $result->fetch_assoc();

if (!$s) {
    die("ไม่พบข้อมูลนักศึกษารหัส: " . htmlspecialchars($std_id));
}

// Fetch Documents status
$docs = [];
$stmtDoc = $conn->prepare("SELECT doc_type, status FROM documents WHERE student_id = ?");
$stmtDoc->bind_param("s", $std_id);
$stmtDoc->execute();
$resDoc = $stmtDoc->get_result();
while($row = $resDoc->fetch_assoc()){
    $docs[$row['doc_type']] = $row['status'];
}

$required_docs_labels = [
    'doc1' => 'เอกสาร COOP - PSRU02',
    'doc2' => 'ใบแสดงผลการศึกษา',
    'doc3' => 'ไฟล์ pdf (CV)',
    'doc4' => 'เกียรติบัตร digital test',
    'doc5' => 'สำเนาบัตรประชาชน',
    'doc6' => 'สำเนาทะเบียนบ้าน',
    'doc7' => 'สำเนาบัตรนักศึกษา',
    'doc8' => 'เกียรติบัตร english test'
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดนักศึกษา - <?php echo htmlspecialchars($s['fullname']); ?></title>
    <link rel="stylesheet" href="teacher_std_info.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .detail-card {
            background: #fff;
            border-radius: 30px;
            padding: 40px;
            box-shadow: 0 15px 40px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .profile-header {
            display: flex;
            align-items: center;
            gap: 30px;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 2px solid #f1f5f9;
        }
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: #e0f2fe;
            color: #0369a1;
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
        }
        .profile-info h2 { font-size: 28px; color: var(--secondary-blue); margin-bottom: 5px; }
        .profile-info p { color: var(--text-muted); font-size: 16px; }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
        }
        .info-section h3 {
            font-size: 18px;
            color: var(--secondary-blue);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .info-item {
            margin-bottom: 15px;
            padding: 15px;
            background: #f8fafc;
            border-radius: 12px;
        }
        .info-label { font-size: 13px; color: var(--text-muted); margin-bottom: 5px; display: block; }
        .info-value { font-size: 15px; font-weight: 600; color: #334155; }

        .doc-list {
            list-style: none;
        }
        .doc-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #f1f5f9;
        }
        .doc-status-badge {
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 20px;
        }
        .badge-waiting { background: #fef9c3; color: #a16207; }
        .badge-none { background: #f1f5f9; color: #94a3b8; }
        .badge-done { background: #dcfce7; color: #166534; }

        .btn-back-group { text-align: center; margin-top: 20px; }
        .btn-footer-back {
            background: var(--secondary-blue);
            color: white;
            text-decoration: none;
            padding: 12px 40px;
            border-radius: 30px;
            font-weight: 700;
            display: inline-block;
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
                <a href="teacher_std_info.php" class="btn-nav-back"><i class="fa-solid fa-arrow-left"></i> กลับไปรายชื่อ</a>
            </div>
        </div>
    </header>

    <main class="info-main">
        <div class="detail-card">
            <div class="profile-header">
                <div class="profile-avatar"><i class="fa-solid fa-user-graduate"></i></div>
                <div class="profile-info">
                    <h2><?php echo htmlspecialchars($s['fullname']); ?></h2>
                    <p>รหัสนักศึกษา: <?php echo htmlspecialchars($s['student_id']); ?> | สาขาวิชา: <?php echo htmlspecialchars($s['major']); ?></p>
                </div>
            </div>

            <div class="info-grid">
                <!-- Academic Info -->
                <div class="info-section">
                    <h3><i class="fa-solid fa-book"></i> ข้อมูลการศึกษา</h3>
                    <div class="info-item">
                        <span class="info-label">เกรดเฉลี่ย (GPA)</span>
                        <div class="info-value"><?php echo htmlspecialchars($s['gpa'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <span class="info-label">ความสนใจใสายงาน</span>
                        <div class="info-value"><?php echo htmlspecialchars($s['career_interest'] ?: '-'); ?></div>
                    </div>
                    <div class="info-item">
                        <span class="info-label">ทักษะความสามารถ (Hard/Soft Skills)</span>
                        <div class="info-value"><?php echo htmlspecialchars($s['skills'] ?: '-'); ?></div>
                    </div>
                </div>

                <!-- Co-op Info -->
                <div class="info-section">
                    <h3><i class="fa-solid fa-briefcase"></i> ข้อมูลสหกิจศึกษา</h3>
                    <div class="info-item">
                        <span class="info-label">บริษัทที่ได้รับการ Match (AI Match)</span>
                        <div class="info-value" style="color: var(--accent-blue);">
                            <i class="fa-solid fa-building"></i> <?php echo htmlspecialchars($s['matchcompany'] ?: 'ยังไม่ได้ทำการ Match'); ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <span class="info-label">รูปแบบการทำงานที่ต้องการ</span>
                        <div class="info-value"><?php echo htmlspecialchars($s['work_mode'] ?: '-'); ?></div>
                    </div>
                    <div class="info-item">
                        <span class="info-label">สถานะการยื่นคำร้อง</span>
                        <div class="info-value">
                            <?php 
                                $status_labels = ['not_submitted' => 'ยังไม่ยื่น', 'pending' => 'รอตรวจ', 'passed' => 'ผ่าน', 'failed' => 'ไม่ผ่าน'];
                                echo $status_labels[$s['app_status']] ?? 'ยังไม่ยื่น'; 
                            ?>
                        </div>
                    </div>
                    <?php if (!empty($s['match_at'])): ?>
                    <div class="info-item">
                        <span class="info-label">วันที่บันทึกข้อมูล MATCH</span>
                        <div class="info-value" style="color: #0369a1;"><i class="fa-regular fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($s['match_at'])); ?> น.</div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($s['submit_at'])): ?>
                    <div class="info-item">
                        <span class="info-label">วันที่ยื่นเอกสารสหกิจ</span>
                        <div class="info-value" style="color: #0369a1;"><i class="fa-regular fa-clock"></i> <?php echo date('d/m/Y H:i', strtotime($s['submit_at'])); ?> น.</div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Documents -->
            <div class="info-section" style="margin-top: 40px;">
                <h3><i class="fa-solid fa-file-invoice"></i> เอกสารที่อัปโหลด</h3>
                <div class="doc-list">
                    <?php foreach($required_docs_labels as $key => $label): ?>
                        <div class="doc-item">
                            <span><?php echo $label; ?></span>
                            <?php if(isset($docs[$key])): ?>
                                <span class="doc-status-badge badge-done">อัปโหลดเรียบร้อย</span>
                            <?php else: ?>
                                <span class="doc-status-badge badge-none">ยังไม่พบไฟล์</span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="btn-back-group">
            <a href="teacher_std_info.php" class="btn-footer-back">ตกลง / กลับหน้าหลัก</a>
        </div>
    </main>

</body>
</html>
<?php $conn->close(); ?>
