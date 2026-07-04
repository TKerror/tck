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

// Fetch Students with Search
$search = trim($_GET['q'] ?? '');
$query = "SELECT * FROM students";
if ($search) {
    $search_safe = $conn->real_escape_string($search);
    $query .= " WHERE student_id LIKE '%$search_safe%' OR fullname LIKE '%$search_safe%'";
}
$query .= " ORDER BY student_id ASC";
$res = $conn->query($query);
while ($row = $res->fetch_assoc()) {
    $students[] = $row;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลนักศึกษา - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="teacher_std_info.css">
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
        <div class="info-header">
            <h2 class="title"><i class="fa-solid fa-graduation-cap"></i> ข้อมูลนักศึกษา</h2>
            <form action="teacher_std_info.php" method="GET" class="search-box">
                <input type="text" name="q" placeholder="ค้นหารหัสนักศึกษา/ชื่อ..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" style="background:none; border:none; position:absolute; left:15px; top:50%; transform:translateY(-50%); cursor:pointer;">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </button>
            </form>
        </div>

        <div class="table-container">
            <table class="std-table">
                <thead>
                    <tr>
                        <th width="12%">รหัสนักศึกษา</th>
                        <th width="18%">ชื่อ-นามสกุล</th>
                        <th width="10%">เกรดเฉลี่ย</th>
                        <th width="22%">ความสนใจ / ทักษะ</th>
                        <th width="13%">สถานะ</th>
                        <th width="18%">บริษัทที่ Match</th>
                        <th width="7%">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="6" class="empty-state">ไม่พบข้อมูลนักศึกษา <?php echo $search ? "ที่ตรงกับ \"$search\"" : ""; ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $s): ?>
                            <tr>
                                <td class="std-id"><?php echo htmlspecialchars($s['student_id']); ?></td>
                                <td class="std-name"><?php echo htmlspecialchars($s['fullname']); ?></td>
                                <td class="std-gpa"><span class="badge-gpa"><?php echo htmlspecialchars($s['gpa'] ?: 'N/A'); ?></span></td>
                                <td class="std-profile">
                                    <div class="interest"><strong>ความสนใจ:</strong> <?php echo htmlspecialchars($s['career_interest']); ?></div>
                                    <div class="skills"><strong>ทักษะ:</strong> <?php echo htmlspecialchars($s['skills']); ?></div>
                                </td>
                                <td class="std-status">
                                    <?php 
                                        $st = $s['app_status'] ?? 'not_submitted';
                                        $labels = ['not_submitted'=>'ยังไม่กรอก','pending'=>'กำลังตรวจสอบ','passed'=>'ผ่าน','failed'=>'ไม่ผ่าน'];
                                        $colors = ['not_submitted'=>'#94a3b8','pending'=>'#0284c7','passed'=>'#059669','failed'=>'#dc2626'];
                                        $bg = ['not_submitted'=>'#f1f5f9','pending'=>'#e0f2fe','passed'=>'#ecfdf5','failed'=>'#fef2f2'];
                                        $label = $labels[$st] ?? 'ยังไม่กรอก';
                                    ?>
                                    <span class="status-badge" style="background:<?php echo $bg[$st]??$bg['not_submitted']; ?>; color:<?php echo $colors[$st]??$colors['not_submitted']; ?>; padding:4px 10px; border-radius:8px; font-size:12px; font-weight:700; white-space:nowrap; display:inline-block; margin-bottom: 5px;">
                                        <?php echo $label; ?>
                                    </span>
                                    <div class="time-logs" style="font-size: 10px; color: #64748b; line-height: 1.4;">
                                        <?php if (!empty($s['match_at'])): ?>
                                            <div><i class="fa-solid fa-pen-to-square"></i> กรอก: <?php echo date('d/m/y H:i', strtotime($s['match_at'])); ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($s['submit_at'])): ?>
                                            <div><i class="fa-solid fa-file-export"></i> ยื่น: <?php echo date('d/m/y H:i', strtotime($s['submit_at'])); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="std-match">
                                    <?php if ($s['matchcompany']): ?>
                                        <div class="match-badge">
                                            <i class="fa-solid fa-building"></i> <?php echo htmlspecialchars($s['matchcompany']); ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="no-match">- ยังไม่ได้ Match -</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="teacher_std_detail.php?id=<?php echo urlencode($s['student_id']); ?>" class="btn-action-view" style="font-size: 13px; font-weight: 700; background: #e0f2fe; color: #0369a1; padding: 8px 15px; border-radius: 10px; text-decoration: none; white-space: nowrap; display: inline-block;">ดูรายละเอียด</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>

</body>
</html>
<?php $conn->close(); ?>
