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

// Handle status filtering
$status_filter = $_GET['status'] ?? '';
$where_clause = "";
$page_title = "เอกสารทั้งหมด";

if ($status_filter === 'passed') {
    $where_clause = " WHERE s.app_status = 'passed' ";
    $page_title = "เอกสารที่ผ่าน";
} elseif ($status_filter === 'failed') {
    $where_clause = " WHERE s.app_status = 'failed' ";
    $page_title = "เอกสารที่ไม่ผ่าน";
} elseif ($status_filter === 'pending') {
    // Note: in students table it's 'pending', in docs it's 'รอตรวจ'
    $where_clause = " WHERE s.app_status = 'pending' ";
    $page_title = "เอกสารรอตรวจ";
}

// Fetch students
$sql = "SELECT DISTINCT s.student_id, s.fullname, s.app_status 
        FROM students s
        INNER JOIN documents d ON s.student_id = d.student_id
        $where_clause
        ORDER BY s.student_id ASC";
$result = $conn->query($sql);

// Determine back link based on role
$back_link = ($_SESSION['role'] === 'admin') ? 'admin_dashboard.php' : 'teacher_dashboard.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผลตรวจเอกสารนักศึกษา - ระบบสหกิจศึกษา</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary-blue: #0b1f3c; /* Darker navy to match dashboard */
            --secondary-blue: #1e3a68;
            --bg-light: #f8fafc;
            --white: #ffffff;
            --success: #84cc16;
            --danger: #ef4444;
        }

        body {
            font-family: 'Sarabun', sans-serif;
            background: #cbd5e1; /* Matching the background color in mockup */
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }

        .dashboard-header {
            width: 100%;
            background: var(--primary-blue);
            color: white;
            padding: 20px 0;
            margin-bottom: 40px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }

        .header-inner {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            padding: 0 20px;
            gap: 20px;
        }

        .logo { width: 80px; height: 80px; }
        .header-text h1 { font-size: 24px; margin: 0; }
        .header-text p { font-size: 18px; margin: 5px 0 0; opacity: 0.9; }

        .results-container {
            width: 90%;
            max-width: 1000px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 30px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .results-header {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }

        .results-header i { font-size: 32px; color: #94a3b8; }
        .results-header h2 { font-size: 24px; color: #475569; margin: 0; }

        .result-list { display: flex; flex-direction: column; gap: 15px; }

        .result-item {
            display: flex;
            align-items: center;
            background: #e0f2fe; /* Light blue background for rows */
            padding: 15px 25px;
            border-radius: 50px;
            gap: 20px;
            transition: transform 0.2s;
        }
        .result-item:hover { transform: scale(1.01); }

        .item-num {
            width: 35px; height: 35px;
            background: #0ea5e9; color: white;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 16px;
        }

        .item-info { flex: 1; display: flex; align-items: center; gap: 30px; }
        .info-name { font-weight: 600; color: #1e293b; min-width: 180px; }
        .info-id { color: #475569; min-width: 180px; }
        .info-date { color: #64748b; font-size: 14px; }

        .status-badge {
            padding: 8px 30px;
            border-radius: 12px;
            color: white;
            font-weight: 700;
            text-align: center;
            min-width: 120px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .status-badge.pass {
            background: #4f9d2f;
            box-shadow: 0 6px 14px rgba(79, 157, 47, 0.18);
        }
        .status-badge.fail {
            background: #d95b5b;
            box-shadow: 0 6px 14px rgba(217, 91, 91, 0.18);
        }
        .status-badge.pending {
            background: #e7b72f;
            color: #5f4307;
            box-shadow: 0 6px 14px rgba(231, 183, 47, 0.2);
        }

        .back-home {
            background: var(--primary-blue);
            color: white;
            padding: 12px 30px;
            border-radius: 15px;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            transition: background 0.2s;
            margin-bottom: 50px;
        }
        .back-home:hover { background: #2c5282; }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #64748b;
            font-style: italic;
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

    <div class="results-container">
        <div class="results-header" style="justify-content: space-between;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <i class="fa-solid fa-file-circle-check"></i>
                <h2><?php echo $page_title; ?></h2>
            </div>
            <a href="export_excel.php" class="btn-export" style="background: #3f9f75; color: white; padding: 10px 25px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 14px; display: flex; align-items: center; gap: 10px; transition: all 0.3s ease; box-shadow: 0 6px 14px rgba(63, 159, 117, 0.18);">
                <i class="fa-solid fa-file-excel"></i> ส่งออก Excel
            </a>
        </div>

        <div class="result-list">
            <?php if ($result->num_rows > 0): ?>
                <?php $i = 1; while($row = $result->fetch_assoc()): 
                    $status_text = 'รอตรวจ';
                    $status_class = 'pending';
                    
                    if ($row['app_status'] == 'passed') {
                        $status_text = 'ผ่าน';
                        $status_class = 'pass';
                    } elseif ($row['app_status'] == 'failed') {
                        $status_text = 'ไม่ผ่าน';
                        $status_class = 'fail';
                    }
                    
                    // Mock date for now since upload_date doesn't exist in DB
                    $date_str = '02/07/69'; 
                ?>
                    <div class="result-item">
                        <div class="item-num"><?php echo $i++; ?></div>
                        <div class="item-info">
                            <div class="info-name"><?php echo htmlspecialchars($row['fullname']); ?></div>
                            <div class="info-id">รหัสนักศึกษา <?php echo htmlspecialchars($row['student_id']); ?></div>
                            <div class="info-date">วันที่อัปโหลด : <?php echo $date_str; ?></div>
                        </div>
                        <div class="status-badge <?php echo $status_class; ?>">
                            <?php echo $status_text; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="no-data">ยังไม่มีผลการตรวจเอกสารในขณะนี้</div>
            <?php endif; ?>
        </div>
    </div>

    <a href="<?php echo $back_link; ?>" class="back-home">
        <i class="fa-solid fa-house"></i> กลับไปที่หน้าหลัก
    </a>

</body>
</html>
<?php $conn->close(); ?>
