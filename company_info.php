<?php
session_start();
if (!isset($_SESSION['user_id'])) {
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

// Fetch companies
$sql = "SELECT * FROM companies";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลสถานประกอบการ - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="company_info.css">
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
            <?php 
                $back_link = 'student_dashboard.php';
                if ($_SESSION['role'] === 'admin') $back_link = 'admin_dashboard.php';
                elseif ($_SESSION['role'] === 'teacher') $back_link = 'teacher_dashboard.php';
            ?>
            <a href="<?php echo $back_link; ?>" class="btn-top-back">
                <i class="fa-solid fa-house"></i> หน้าหลัก
            </a>
        </div>
    </header>

    <main class="company-main">
        <div class="title-bar">
            <h2><i class="fa-solid fa-building-columns"></i> ข้อมูลสถานประกอบการ</h2>
        </div>

        <div class="table-header-custom">
            <div class="col-base w-name">ชื่อบริษัท</div>
            <div class="col-base w-contact">การติดต่อ</div>
            <div class="col-base w-qual">คุณสมบัติเบื้องต้น</div>
            <div class="col-base w-pos">ตำแหน่งที่รับ</div>
            <div class="col-base w-quota">จำนวน</div>
            <div class="col-base w-welfare">สวัสดิการ</div>
            <div class="w-action"></div>
        </div>

        <div class="company-list-container">
            <?php if ($result && $result->num_rows > 0): ?>
                <?php while($row = $result->fetch_assoc()): 
                    $keys = array_keys($row);
                    $company_name = $row[$keys[2]] ?? '-'; // Using keys due to encoding issue
                    $phone = $row[$keys[9]] ?? '-';
                    $email = $row[$keys[10]] ?? '-';
                    $qualification = $row[$keys[11]] ?? '-';
                    $position = $row['position'] ?? '-';
                    $quota = $row[$keys[12]] ?? '-';
                    $welfare = $row[$keys[13]] ?? '-';
                ?>
                    <div class="company-row-card">
                        <div class="col-base w-name">
                            <div class="company-name"><?php echo htmlspecialchars($company_name); ?></div>
                        </div>
                        
                        <div class="col-base w-contact">
                            <div class="contact-box">
                                <div><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($phone); ?></div>
                                <div style="margin-top:4px;"><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($email); ?></div>
                            </div>
                        </div>

                        <div class="col-base w-qual">
                            <div class="qual-box">
                                <?php echo htmlspecialchars($qualification); ?>
                            </div>
                        </div>

                        <div class="col-base w-pos">
                            <div class="pos-box">
                                <i class="fa-solid fa-briefcase"></i> <?php echo htmlspecialchars($position); ?>
                            </div>
                        </div>

                        <div class="col-base w-quota">
                            <div class="badge-fixed badge-quota">
                                <?php echo htmlspecialchars($quota); ?>
                            </div>
                        </div>

                        <div class="col-base w-welfare">
                            <div class="badge-fixed badge-welfare">
                                <?php echo htmlspecialchars($welfare); ?>
                            </div>
                        </div>

                        <div class="w-action">
                            <a href="company_detail.php?id=<?php echo $row['id']; ?>" class="btn-detail-icon" title="ดูรายละเอียด">
                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fa-solid fa-folder-open"></i><br>
                    ไม่พบข้อมูลสถานประกอบการในขณะนี้
                </div>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>
<?php $conn->close(); ?>
