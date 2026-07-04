<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

// If coming from POST (form submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION['match_draft'] = $_POST;
    
    // Directory for uploads
    $uploadDir = 'uploads/';
    
    // Process Portfolio
    if (!empty($_FILES['portfolio']['name'])) {
        $portFile = time() . '_port_' . $_FILES['portfolio']['name'];
        if (move_uploaded_file($_FILES['portfolio']['tmp_name'], $uploadDir . $portFile)) {
            $_SESSION['match_draft']['portfolio_path'] = $uploadDir . $portFile;
            $_SESSION['match_draft']['portfolio_name'] = $_FILES['portfolio']['name'];
        }
    }
    
    // Process CV
    if (!empty($_FILES['cv']['name'])) {
        $cvFile = time() . '_cv_' . $_FILES['cv']['name'];
        if (move_uploaded_file($_FILES['cv']['tmp_name'], $uploadDir . $cvFile)) {
            $_SESSION['match_draft']['cv_path'] = $uploadDir . $cvFile;
            $_SESSION['match_draft']['cv_name'] = $_FILES['cv']['name'];
        }
    }
}

$draft = $_SESSION['match_draft'] ?? [];

// If no data, send back to input
if (empty($draft)) {
    header("Location: ai_match_input.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสอบข้อมูลนักศึกษา - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="ai_match.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .preview-card {
            background: rgba(255, 255, 255, 0.9);
            border-radius: 40px;
            padding: 40px;
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid #a855f7; /* Purple border from mockup */
            display: flex;
            gap: 40px;
        }
        .preview-info {
            flex: 1;
            font-size: 15px;
            line-height: 1.8;
            color: var(--text-dark);
        }
        .preview-info strong {
            font-weight: 600;
        }
        .preview-files {
            width: 250px;
            display: flex;
            flex-direction: column;
            gap: 30px;
            justify-content: center;
        }
        .file-item {
            text-align: center;
        }
        .file-item span {
            display: block;
            margin-bottom: 10px;
            font-weight: 700;
            font-size: 16px;
        }
        .btn-view-file {
            background: #476a9e;
            color: white;
            padding: 12px 25px;
            border-radius: 20px;
            text-decoration: none;
            display: inline-block;
            font-weight: 700;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .preview-actions {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }
        .btn-edit {
            background: var(--white);
            color: var(--text-dark);
            border: 1px solid #ccc;
        }
        .btn-confirm {
            background: var(--white);
            color: var(--text-dark);
            border: 1px solid #ccc;
        }
        .preview-title-box {
            background: #ffffff;
            color: var(--text-dark);
            padding: 8px 30px;
            border-radius: 20px;
            font-weight: 700;
            display: inline-block;
            margin-bottom: 25px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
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
        <div class="container" style="text-align: center;">
            <div class="preview-title-box">
                ตรวจสอบข้อมูลนักศึกษา
            </div>

            <div class="preview-card">
                <div class="preview-info" style="text-align: left;">
                    <p><strong>ปีการศึกษา :</strong> <?php echo htmlspecialchars($draft['academic_year'] ?? ''); ?></p>
                    <p><strong>ชื่อ- นามสกุล :</strong> <?php echo htmlspecialchars($draft['full_name'] ?? ''); ?></p>
                    <p><strong>รหัสนักศึกษา :</strong> <?php echo htmlspecialchars($draft['student_id'] ?? ''); ?></p>
                    <p><strong>สาขาวิชา :</strong> <?php echo htmlspecialchars($draft['department'] ?? ''); ?></p>
                    <p><strong>สาขาวิชาเอก :</strong> <?php echo htmlspecialchars($draft['major'] ?? ''); ?></p>
                    <p><strong>GPA :</strong> <?php echo htmlspecialchars($draft['gpa'] ?? ''); ?></p>
                    <p><strong>สายงานที่สนใจ :</strong> <?php echo htmlspecialchars($draft['interest'] ?? ''); ?></p>
                    <p><strong>ทักษะ1 (Hard skill) :</strong> <?php echo htmlspecialchars($draft['skill1'] ?? ''); ?></p>
                    <p><strong>ทักษะ2 (Hard skill) :</strong> <?php echo htmlspecialchars($draft['skill2'] ?? ''); ?></p>
                    <p><strong>ทักษะ3 (Soft skill) :</strong> <?php echo htmlspecialchars($draft['skill3'] ?? ''); ?></p>
                    <p><strong>รูปแบบการทำงาน :</strong> <?php echo htmlspecialchars($draft['work_format'] ?? ''); ?></p>
                </div>

                <div class="preview-files">
                    <div class="file-item">
                        <span>ผลงาน</span>
                        <?php if(!empty($draft['portfolio_path'])): ?>
                            <a href="<?php echo htmlspecialchars($draft['portfolio_path']); ?>" target="_blank" class="btn-view-file">ดูไฟล์แนบ</a>
                            <div style="font-size: 10px; color: var(--text-muted); margin-top: 5px;"><?php echo htmlspecialchars($draft['portfolio_name']); ?></div>
                        <?php else: ?>
                            <div style="font-size: 14px; color: var(--text-muted);">ไม่มีไฟล์แนบ</div>
                        <?php endif; ?>
                    </div>
                    <div class="file-item">
                        <span>CV</span>
                        <?php if(!empty($draft['cv_path'])): ?>
                            <a href="<?php echo htmlspecialchars($draft['cv_path']); ?>" target="_blank" class="btn-view-file">ดูไฟล์แนบ</a>
                            <div style="font-size: 10px; color: var(--text-muted); margin-top: 5px;"><?php echo htmlspecialchars($draft['cv_name']); ?></div>
                        <?php else: ?>
                            <div style="font-size: 14px; color: var(--text-muted);">ไม่มีไฟล์แนบ</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="preview-actions">
                <a href="ai_match_input.php" class="btn-edit btn-back" style="background: white; color: black; border: 1px solid #ccc;">แก้ไข</a>
                <form action="ai_match_save.php" method="POST">
                    <button type="submit" class="btn-confirm btn-save" style="background: white; color: black; border: 1px solid #ccc;">ยืนยันการบันทึกข้อมูล</button>
                </form>
            </div>
        </div>
    </main>

</body>
</html>
