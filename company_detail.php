<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: company_info.php");
    exit;
}

$company_id = $_GET['id'];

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

$stmt = $conn->prepare("SELECT * FROM companies WHERE id = ?");
$stmt->bind_param("i", $company_id);
$stmt->execute();
$result = $stmt->get_result();
$company = $result->fetch_assoc();

if (!$company) {
    header("Location: company_info.php");
    exit;
}

// Map columns (handling potential encoding issues)
$keys = array_keys($company);
$company_name = $company[$keys[2]] ?? '-';
$location = $company[$keys[8]] ?? '-';
$phone = $company[$keys[9]] ?? '-';
$email = $company[$keys[10]] ?? '-';
$qualification = $company[$keys[11]] ?? '-';
$quota = $company[$keys[12]] ?? '-';
$welfare = $company[$keys[13]] ?? '-';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดสถานประกอบการ - <?php echo htmlspecialchars($company_name); ?></title>
    <link rel="stylesheet" href="company_info.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .detail-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .detail-card {
            background: var(--white);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
        }
        .detail-header {
            background: var(--secondary-blue);
            color: var(--white);
            padding: 40px;
            position: relative;
        }
        .detail-header h2 {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .detail-header p {
            opacity: 0.9;
            font-size: 16px;
        }
        .detail-body {
            padding: 40px;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 40px;
        }
        .info-section {
            margin-bottom: 30px;
        }
        .info-section h3 {
            font-size: 18px;
            font-weight: 700;
            color: var(--secondary-blue);
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 10px;
        }
        .info-content {
            font-size: 15px;
            line-height: 1.8;
            color: var(--text-dark);
            white-space: pre-line;
        }
        .sidebar {
            background: #f8fafc;
            padding: 30px;
            border-radius: 20px;
            height: fit-content;
        }
        .sidebar-item {
            margin-bottom: 20px;
        }
        .sidebar-item:last-child { margin-bottom: 0; }
        .sidebar-item label {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            margin-bottom: 5px;
            font-weight: 700;
        }
        .sidebar-item span {
            font-weight: 600;
            color: var(--secondary-blue);
            font-size: 15px;
        }
        .btn-back-main {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--secondary-blue);
            text-decoration: none;
            font-weight: 700;
            margin-bottom: 20px;
            transition: transform 0.2s;
        }
        .btn-back-main:hover {
            transform: translateX(-5px);
        }
        @media (max-width: 768px) {
            .detail-body { grid-template-columns: 1fr; }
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
            
              
            
        </div>
    </header>

    <main class="detail-container">
        <?php 
            $back_url = (isset($_GET['from']) && $_GET['from'] === 'ai') ? 'ai_match_result.php' : 'company_info.php';
            $back_label = (isset($_GET['from']) && $_GET['from'] === 'ai') ? 'กลับไปที่ผลการ MATCH' : 'กลับไปหน้ารายชื่อบริษัท';
        ?>
        <a href="<?php echo $back_url; ?>" class="btn-back-main">
            <i class="fa-solid fa-chevron-left"></i> <?php echo $back_label; ?>
        </a>

        <div class="detail-card">
            <div class="detail-header">
                <h2><?php echo htmlspecialchars($company_name); ?></h2>
                <p><i class="fa-solid fa-location-dot"></i> <?php echo htmlspecialchars($location); ?></p>
            </div>

            <div class="detail-body">
                <div class="main-info">
                    <div class="info-section">
                        <h3><i class="fa-solid fa-clipboard-list"></i> รายละเอียด / คุณสมบัติ</h3>
                        <div class="info-content">
                            <?php echo nl2br(htmlspecialchars($qualification)); ?>
                        </div>
                    </div>

                    <div class="info-section">
                        <h3><i class="fa-solid fa-briefcase"></i> ตำแหน่งงานที่เปิดรับ</h3>
                        <div class="info-content">
                            <?php echo htmlspecialchars($company['position'] ?? '-'); ?>
                        </div>
                    </div>

                    <div class="info-section">
                        <h3><i class="fa-solid fa-gift"></i> สวัสดิการ</h3>
                        <div class="info-content">
                            <?php echo nl2br(htmlspecialchars($welfare)); ?>
                        </div>
                    </div>
                </div>

                <div class="sidebar">
                    <div class="sidebar-item">
                        <label>จำนวนที่รับ</label>
                        <span><i class="fa-solid fa-users"></i> <?php echo htmlspecialchars($quota); ?></span>
                    </div>
                    <div class="sidebar-item">
                        <label>เบอร์โทรศัพท์</label>
                        <span><i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($phone); ?></span>
                    </div>
                    <div class="sidebar-item">
                        <label>อีเมล</label>
                        <span><i class="fa-solid fa-envelope"></i> <?php echo htmlspecialchars($email); ?></span>
                    </div>
                    <div class="sidebar-item">
                        <label>รูปแบบงาน</label>
                        <span><i class="fa-solid fa-building-user"></i> <?php echo htmlspecialchars($company['work_mode'] ?? '-'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
<?php $conn->close(); ?>
