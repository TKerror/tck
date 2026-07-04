<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกข้อมูลเรียบร้อยแล้ว - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="ai_match.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .finish-card {
            background: var(--white);
            border-radius: 40px;
            padding: 50px 40px;
            max-width: 600px;
            margin: 0 auto;
            text-align: center;
            box-shadow: 0 15px 40px rgba(0,0,0,0.06);
        }
        .finish-card h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 30px;
            color: var(--text-dark);
        }
        .robot-icon {
            width: 200px;
            height: auto;
            margin-bottom: 40px;
        }
        .btn-start-match {
            background: #aabdd8;
            color: var(--text-dark);
            padding: 15px 50px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 700;
            font-size: 18px;
            display: inline-block;
            transition: transform 0.2s, background 0.2s;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        .btn-start-match:hover {
            transform: scale(1.05);
            background: #95a9c5;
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

    <main class="match-main">
        <div class="container">
            <div class="finish-card">
                <div style="margin-bottom: 20px;">
                    <i class="fa-solid fa-circle-check" style="color: #10b981; font-size: 50px;"></i>
                </div>
                <h2 style="color: var(--primary-blue); margin-bottom: 20px;">บันทึกข้อมูลสำเร็จ!</h2>
                
                <?php if (isset($_SESSION['last_submitted_name'])): ?>
                    <div style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%); padding: 25px; border-radius: 20px; border: 1px solid #bae6fd; margin-bottom: 30px; text-align: left;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px; color: #0369a1;">
                            <i class="fa-solid fa-magnifying-glass fa-spin"></i>
                            <span style="font-size: 17px; font-weight: 700;">ระบบกำลังตรวจสอบข้อมูล...</span>
                        </div>
                        <div style="font-size: 15px; color: #0c4a6e;">
                            <div><strong>ชื่อนักศึกษา:</strong> <?php echo htmlspecialchars($_SESSION['last_submitted_name']); ?></div>
                            <div><strong>รหัสนักศึกษา:</strong> <?php echo htmlspecialchars($_SESSION['last_submitted_id']); ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <img src="std_menu_ai.png" alt="Success Robot" class="robot-icon" style="max-width: 130px;">
                
                <div class="finish-actions" style="display: flex; gap: 15px; justify-content: center; margin-top: 10px;">
                    <a href="student_dashboard.php" class="btn-start-match" style="background: #f1f5f9; color: #475569;">กลับไปยังหน้าหลัก</a>
                    <a href="ai_match_process.php" class="btn-start-match" style="background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%); color: #fff;">
                        <i class="fa-solid fa-robot"></i> เริ่มการ MATCH
                    </a>
                </div>
            </div>
        </div>
    </main>

</body>
</html>
