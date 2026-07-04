<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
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

$student_id = $_SESSION['username'];

// Get overall application status and name
$stmtStatus = $conn->prepare("SELECT fullname, app_status, app_comment FROM students WHERE student_id = ?");
$stmtStatus->bind_param("s", $student_id);
$stmtStatus->execute();
$resStatus = $stmtStatus->get_result();
$student_app = $resStatus->fetch_assoc();

$fullname = $student_app['fullname'] ?? '';
$app_status = $student_app['app_status'] ?? 'not_submitted';
$app_comment = $student_app['app_comment'] ?? '';

// If student hasn't filled their info (AI Match) yet, redirect them there first
if (empty($fullname) && $app_status === 'not_submitted') {
    header("Location: ai_match_input.php?msg=กรุณากรอกข้อมูลส่วนตัวในหน้านี้ก่อนเริ่มยื่นเอกสารครับ");
    exit;
}

// List of required documents
$required_docs = [
    'doc1' => 'เอกสาร COOP - PSRU02',
    'doc2' => 'ใบแสดงผลการศึกษา',
    'doc3' => 'ไฟล์ pdf (ตั้งชื่อไฟล์ : CV-Coop-ชื่อ สกุลภาษาอังกฤษ)',
    'doc4' => 'ไฟล์ pdf. เกียรติบัตร psru digital test',
    'doc5' => 'สำเนาบัตรประจำตัวประชาชน',
    'doc6' => 'สำเนาทะเบียนบ้าน',
    'doc7' => 'สำเนาบัตรประจำตัวนักศึกษา',
    'doc8' => 'ไฟล์ pdf. เกียรติบัตร psru english test'
];

// Fetch already uploaded docs
$uploaded_docs = [];
$stmt = $conn->prepare("SELECT doc_type, file_name, status, comment FROM documents WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $uploaded_docs[$row['doc_type']] = $row;
}

$uploaded_count = count($uploaded_docs);
$failed_count = 0;
foreach ($uploaded_docs as $d) {
    if ($d['status'] === 'ไม่ผ่าน') $failed_count++;
}
$can_submit = ($uploaded_count === 8 && $failed_count === 0);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยื่นเอกสารสำหรับฝึกสหกิจ - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="submit_docs.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* Force container and grid to stay within bounds */
        .submit-docs-main {
            max-width: 1200px !important;
            width: 95% !important;
            margin: 0 auto !important;
            padding: 20px 0 !important;
        }
        .docs-container {
            width: 100% !important;
            box-sizing: border-box !important;
            padding: 40px !important;
            background: #fff !important;
            border-radius: 40px !important;
            overflow: hidden !important;
        }
        .docs-grid {
            display: flex !important;
            flex-wrap: wrap !important;
            gap: 15px !important;
            width: 100% !important;
            justify-content: center !important;
        }
        .doc-card {
            flex: 0 0 calc(25% - 15px) !important;
            min-width: 180px !important; /* Smaller min-width to prevent push */
            max-width: 280px !important;
            box-sizing: border-box !important;
            margin-bottom: 15px !important;
            min-height: 180px !important;
            background: #d9e6f7 !important;
            border-radius: 25px !important;
            padding: 20px 15px !important;
            text-align: center !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: space-between !important;
            overflow: hidden !important;
        }
        .doc-title {
            font-size: 13px !important;
            font-weight: 700 !important;
            margin-bottom: 10px !important;
            color: #1e3a68 !important;
            display: -webkit-box !important;
            -webkit-line-clamp: 2 !important;
            -webkit-box-orient: vertical !important;
            overflow: hidden !important;
            height: 40px !important;
        }
        .file-mini {
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            font-size: 11px !important;
            display: block !important;
            width: 100% !important;
            margin-top: 5px !important;
        }
        
        .btn-footer-submit:disabled {
            background: #cbd5e1;
            cursor: not-allowed;
            opacity: 0.7;
        }
        
        .btn-footer-submit:not(:disabled) {
            background: #10b981 !important;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
            70% { transform: scale(1.02); box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
            100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        .ready-message {
            background: #ecfdf5;
            border: 2px solid #10b981;
            color: #065f46;
            padding: 20px;
            border-radius: 20px;
            margin-bottom: 30px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            font-weight: 700;
        }

        /* Action buttons for uploaded files */
        .doc-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 10px;
        }
        .btn-doc-action {
            padding: 6px 12px;
            font-size: 11px;
            font-weight: 700;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
        }
        .btn-view {
            background: #e0f2fe;
            color: #0369a1;
        }
        .btn-view:hover {
            background: #bae6fd;
        }
        .btn-reupload {
            background: #fef3c7;
            color: #92400e;
        }
        .btn-reupload:hover {
            background: #fde68a;
        }

        /* Responsive overrides */
        @media (max-width: 1000px) {
            .doc-card { flex: 0 0 calc(33.33% - 15px) !important; }
        }
        @media (max-width: 768px) {
            .doc-card { flex: 0 0 calc(50% - 15px) !important; }
            .docs-container { padding: 20px !important; }
        }
        @media (max-width: 480px) {
            .doc-card { flex: 0 0 100% !important; max-width: 100% !important; }
        }

        .status-screen {
            background: #fff;
            border-radius: 40px;
            padding: 60px 40px;
            text-align: center;
            max-width: 600px;
            margin: 0 auto;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }
        .status-icon-wrapper {
            width: 150px;
            height: 150px;
            background: #e0e7ff;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 30px;
            position: relative;
        }
        .status-icon-wrapper i.main-icon {
            font-size: 80px;
            color: #94a3b8;
        }
        .status-icon-wrapper i.sub-icon {
            position: absolute;
            bottom: 5px;
            right: 5px;
            font-size: 40px;
            color: #6366f1;
            background: white;
            border-radius: 50%;
        }
        .status-text {
            font-size: 20px;
            font-weight: 600;
            color: #1e3a68;
            margin-bottom: 25px;
        }
        .badge-status {
            display: inline-block;
            padding: 12px 40px;
            border-radius: 12px;
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
        }
        .status-pending { background: #fef08a; color: #854d0e; }
        .status-passed { background: #bbf7d0; color: #166534; }
        .status-failed { background: #fecaca; color: #991b1b; }
        
        .btn-check-result {
            background: #4dd0e1;
            color: white;
            padding: 12px 40px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 700;
            display: inline-block;
            margin-top: 10px;
        }
        .comment-box {
            background: #f1f5f9;
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
            font-size: 14px;
            color: #475569;
            text-align: left;
        }
        .btn-edit-app {
            background: #fbbf24;
            color: #1e293b;
            padding: 10px 30px;
            border-radius: 10px;
            text-decoration: none;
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
        </div>
    </header>

    <main class="submit-docs-main">
        <?php if ($app_status === 'not_submitted'): ?>
            <div class="docs-container">
                <?php if ($can_submit): ?>
                    <div class="ready-message bounceIn">
                        <i class="fa-solid fa-circle-check" style="font-size: 30px; color: #10b981;"></i>
                        <span>ยินดีด้วย! คุณอัปโหลดไฟล์ครบถ้วนแล้ว กรุณากดยืนยันคำร้องที่ปุ่มด้านล่างครับ</span>
                    </div>
                <?php endif; ?>
                <div class="docs-grid">
                    <?php foreach ($required_docs as $key => $label): ?>
                        <div class="doc-card">
                            <div class="doc-title"><?php echo htmlspecialchars($label); ?></div>
                            <?php if (isset($uploaded_docs[$key])): 
                                $is_failed = ($uploaded_docs[$key]['status'] === 'ไม่ผ่าน');
                            ?>
                                <div class="doc-status uploaded <?php echo $is_failed ? 'failed' : ''; ?>">
                                    <?php if ($is_failed): ?>
                                        <i class="fa-solid fa-circle-exclamation" style="color: #ef4444;"></i> <span style="color:#ef4444;">ต้องแก้ไขใหม่</span>
                                        <?php if (!empty($uploaded_docs[$key]['comment'])): ?>
                                            <div class="fix-message" style="font-size: 10px; background: #fee2e2; color: #b91c1c; padding: 5px; border-radius: 8px; margin-top: 5px; line-height: 1.2;">
                                                <?php echo htmlspecialchars($uploaded_docs[$key]['comment']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <div style="margin-top: 5px;">
                                            <a href="upload_file.php?type=<?php echo $key; ?>&label=<?php echo urlencode($label); ?>" class="btn-upload-file" style="padding: 4px 12px; font-size: 11px; background: #f87171; color: white;">อัปโหลดใหม่</a>
                                        </div>
                                    <?php else: ?>
                                        <i class="fa-solid fa-check-circle" style="color: #10b981;"></i> อัปโหลดแล้ว
                                        <div class="file-mini">
                                            <?php echo htmlspecialchars($uploaded_docs[$key]['file_name']); ?>
                                        </div>
                                        <div class="doc-actions">
                                            <a href="uploads/documents/<?php echo rawurlencode($uploaded_docs[$key]['file_name']); ?>" target="_blank" class="btn-doc-action btn-view">
                                                <i class="fa-solid fa-eye"></i> ดูไฟล์
                                            </a>
                                            <a href="upload_file.php?type=<?php echo $key; ?>&label=<?php echo urlencode($label); ?>" class="btn-doc-action btn-reupload">
                                                <i class="fa-solid fa-rotate"></i> เปลี่ยน
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <a href="upload_file.php?type=<?php echo $key; ?>&label=<?php echo urlencode($label); ?>" class="btn-upload-file">อัปโหลดไฟล์</a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="docs-footer">
                    <a href="student_dashboard.php" class="btn-footer-back">
                        <i class="fa-solid fa-house"></i> กลับไปที่หน้าหลัก
                    </a>
                    <form action="submit_app_process.php" method="POST" style="display:inline;">
                        <button type="submit" class="btn-footer-submit" <?php echo !$can_submit ? 'disabled' : ''; ?>>
                            ยื่นคำร้องขอออกปฏิบัติสหกิจศึกษา
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Status Result Screens -->
            <div class="status-screen">
                <div style="text-align: left; margin-bottom: 20px;">
                    <a href="student_dashboard.php" class="btn-footer-back" style="padding: 8px 20px; font-size: 13px;">
                        <i class="fa-solid fa-house"></i> กลับไปที่หน้าหลัก
                    </a>
                </div>

                <?php if ($app_status === 'pending'): ?>
                    <div class="status-icon-wrapper">
                        <i class="fa-solid fa-file-lines main-icon"></i>
                        <i class="fa-solid fa-check sub-icon"></i>
                    </div>
                    <div class="status-text">ยื่นคำร้องขอออกปฏิบัติสหกิจศึกษาเรียบร้อย</div>
                    <div class="badge-status status-pending">สถานะ : รอตรวจ</div>

                <?php elseif ($app_status === 'reviewed'): ?>
                     <div class="status-icon-wrapper">
                        <i class="fa-solid fa-file-lines main-icon"></i>
                        <i class="fa-solid fa-check sub-icon"></i>
                    </div>
                    <div class="status-text">ยื่นคำร้องขอออกปฏิบัติสหกิจศึกษาเรียบร้อย</div>
                    <div class="badge-status status-passed" style="background: #a7f3d0;">สถานะ : ตรวจเรียบร้อยแล้ว</div>
                    <br>
                    <a href="submit_docs.php?view_result=1" class="btn-check-result">เช็คผล</a>

                <?php elseif ($app_status === 'passed'): ?>
                    <div style="margin-bottom: 30px;">
                        <img src="pass_illustration.png" alt="Pass" style="width: 200px;">
                    </div>
                    <div class="status-text" style="font-size: 24px;">ผลการอนุมัติ</div>
                    <div class="badge-status status-passed">สถานะ : ผ่าน</div>

                <?php elseif ($app_status === 'failed'): ?>
                    <div style="margin-bottom: 30px;">
                        <img src="fail_illustration.png" alt="Fail" style="width: 200px;">
                    </div>
                    <div class="status-text" style="font-size: 24px;">ผลการอนุมัติ</div>
                    <div class="badge-status status-failed">สถานะ : ไม่ผ่าน</div>
                    
                    <?php if($app_comment): ?>
                        <div class="comment-box">
                            <strong>เหตุผล:</strong> <?php echo htmlspecialchars($app_comment); ?>
                        </div>
                    <?php endif; ?>

                    <a href="submit_app_process.php?action=reset" class="btn-edit-app">แก้ไข</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php
    // Simple logic for the "Check Result" flow simulation
    if (isset($_GET['view_result']) && $app_status === 'reviewed') {
        // In a real app, this would be set by the admin. 
        // For demonstration, let's keep showing the result buttons.
    }
    ?>

</body>
</html>
<?php $conn->close(); ?>
