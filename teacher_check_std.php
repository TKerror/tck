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
    header("Location: teacher_check_docs.php");
    exit;
}

// Fetch Student
$stmt = $conn->prepare("SELECT fullname, major FROM students WHERE student_id = ?");
$stmt->bind_param("s", $std_id);
$stmt->execute();
$res = $stmt->get_result();
$s = $res->fetch_assoc();

if (!$s) {
    die("ไม่พบข้อมูลนักศึกษารหัส: " . htmlspecialchars($std_id));
}

// Fetch uploaded documents
$uploaded_docs = [];
$docRes = $conn->query("SELECT doc_type, file_name, status FROM documents WHERE student_id = '$std_id'");
while ($row = $docRes->fetch_assoc()) {
    $uploaded_docs[$row['doc_type']] = $row;
}

$required_docs_mapping = [
    'doc1' => 'เอกสาร COOP - PSRU02',
    'doc2' => 'ใบแสดงผลการศึกษา',
    'doc3' => 'ไฟล์ pdf (CV)',
    'doc4' => 'เกียรติบัตร digital test',
    'doc5' => 'สำเนาบัตรประชาชน',
    'doc6' => 'สำเนาทะเบียนบ้าน',
    'doc7' => 'สำเนาบัตรนักศึกษา',
    'doc8' => 'เกียรติบัตร english test'
];

// Combine mapping with uploaded data (for Display purpose, we'll show just the 5 from mockup if desired, or all 8)
// Mockup shows 5 docs with specific labels. I'll mapping them to our types.
$display_docs = [
    'doc1' => 'เอกสาร COOP - PSRU02',
    'doc2' => 'ใบแสดงผลการศึกษา',
    'doc3' => 'ไฟล์ CV - Coop (PDF)',
    'doc4' => 'เกียรติบัตร psru digital test',
    'doc5' => 'สำเนาบัตรประจำตัวประชาชน',
    'doc6' => 'สำเนาทะเบียนบ้าน',
    'doc7' => 'สำเนาบัตรประจำตัวนักศึกษา',
    'doc8' => 'เกียรติบัตร psru english test'
];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจเอกสารรายบุคคล - <?php echo htmlspecialchars($s['fullname']); ?></title>
    <link rel="stylesheet" href="teacher_std_info.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .check-panel {
            background: #f1f5f9;
            border-radius: 40px;
            padding: 40px;
            display: flex;
            gap: 30px;
        }
        .docs-section { flex: 2; }
        .activity-section { 
            flex: 1; 
            background: white; 
            border-radius: 30px; 
            padding: 30px;
            box-shadow: 0 10px 20px rgba(0,0,0,0.05);
        }
        .header-strip {
            background: white;
            border-radius: 15px;
            padding: 10px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }
        .header-strip h2 { font-size: 18px; color: var(--secondary-blue); margin: 0; }
        .header-strip .std-info { color: #64748b; font-weight: 600; }

        .review-item {
            display: flex;
            align-items: center;
            background: #e0f2fe;
            margin-bottom: 12px;
            padding: 12px 20px;
            border-radius: 50px;
            gap: 15px;
        }
        .review-num {
            width: 30px; height: 30px;
            background: #0891b2; color: white;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 14px;
        }
        .review-name { flex: 1; font-weight: 600; font-size: 15px; color: #334155; }
        
        .btn-view-file {
            background: #24549b; color: white;
            padding: 6px 18px; border-radius: 10px;
            text-decoration: none; font-size: 14px; font-weight: 600;
            box-shadow: 0 5px 12px rgba(36, 84, 155, 0.16);
        }
        .btn-view-file.disabled { background: #94a3b8; pointer-events: none; }
        
        /* Toggle Switch style buttons */
        .status-group { display: flex; gap: 10px; align-items: center; }
        .btn-status {
            padding: 8px 20px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            min-width: 80px;
            transition: transform 0.1s, background 0.2s;
        }
        .btn-status:hover { transform: translateY(-2px); }
        .btn-pass {
            background: #4f9d2f;
            color: white;
            box-shadow: 0 5px 12px rgba(79, 157, 47, 0.18);
        }
        .btn-fail {
            background: #d95b5b;
            color: white;
            box-shadow: 0 5px 12px rgba(217, 91, 91, 0.18);
        }
        
        .status-confirmed {
            display: none;
            align-items: center;
            gap: 10px;
        }
        
        .comment-area {
            display: none;
            width: 100%;
            margin-top: 10px;
        }
        .comment-input {
            width: 100%;
            padding: 10px 15px;
            border-radius: 12px;
            border: 2px solid #cbd5e1;
            font-family: 'Sarabun', sans-serif;
            font-size: 13px;
            outline: none;
            resize: none;
        }
        .comment-input:focus { border-color: #0ea5e9; }

        .btn-edit-status {
            background: #cbd5e1;
            color: #475569;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            border: none;
        }

        .activity-title {
            background: #1e3a68; color: white;
            padding: 10px; border-radius: 15px;
            text-align: center; font-weight: 700; margin-bottom: 20px;
        }
        .activity-row {
            display: flex; align-items: center; gap: 10px; margin-bottom: 15px;
        }
        .activity-input {
            background: #f1f5f9; border: none; flex: 1; padding: 10px; border-radius: 10px; 
            font-size: 13px; font-weight: 600; font-family: 'Sarabun', sans-serif;
            outline: none;
        }
        .checkbox-group { display: flex; gap: 10px; text-align: center; }
        .checkbox-group label { font-size: 10px; color: var(--text-muted); display: block; margin-bottom: 2px; }
        
        .final-actions {
            margin-top: 30px;
            display: flex;
            justify-content: center;
            gap: 20px;
        }
        .btn-final {
            padding: 12px 40px;
            border-radius: 30px;
            font-weight: 700;
            text-decoration: none;
            display: flex; align-items: center; gap: 10px;
            font-size: 16px; border: none; cursor: pointer;
            transition: transform 0.2s;
        }
        .btn-final:hover { transform: scale(1.05); }
        .btn-final.pass { background: #4f9d2f; color: white; }
        .btn-final.fail { background: #d95b5b; color: white; }
        .btn-final.back { background: #24549b; color: white; }
        
        .status-text-badge {
            font-size: 13px;
            font-weight: 800;
            color: white;
            padding: 6px 15px;
            border-radius: 8px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

    <header class="dashboard-header">
        <div class="header-inner">
            <img src="logo.png" alt="Logo" class="logo">
            <div class="header-text">
                <h1>ระบบสหกิจศึกษา คณะเทคโนโลยีอุตสาหกรรม</h1>
                <p>หน้าตรวจสอบเอกสารฝึกงานนักศึกษา</p>
            </div>
        </div>
    </header>

    <main class="info-main">
        <div class="header-strip">
            <h2><i class="fa-solid fa-file-signature"></i> ตรวจเอกสารนักศึกษา</h2>
            <div class="std-info">ตรวจเอกสาร : <?php echo htmlspecialchars($std_id . ' ' . $s['fullname']); ?></div>
        </div>

        <form action="update_doc_status.php" method="POST" id="reviewForm">
            <input type="hidden" name="student_id" value="<?php echo htmlspecialchars($std_id); ?>">
            <input type="hidden" name="overall_status" id="overall_status" value="pending">
            
            <div class="check-panel">
                <div class="docs-section">
                    <?php $idx = 1; foreach ($display_docs as $key => $label): 
                        $doc = $uploaded_docs[$key] ?? null;
                        $status = $doc['status'] ?? 'รอตรวจ';
                    ?>
                        <div class="review-row-wrapper" style="margin-bottom: 20px;">
                            <div class="review-item">
                                <div class="review-num"><?php echo $idx++; ?></div>
                                <div class="review-name"><?php echo $label; ?></div>
                                
                                <?php if ($doc): ?>
                                    <a href="uploads/documents/<?php echo $doc['file_name']; ?>" target="_blank" class="btn-view-file">ดูไฟล์</a>
                                <?php else: ?>
                                    <a href="#" class="btn-view-file disabled">ไม่มีรายละเอียด</a>
                                <?php endif; ?>

                                <div class="status-group" id="group_<?php echo $key; ?>">
                                    <input type="hidden" name="doc_status[<?php echo $key; ?>]" value="<?php echo $status; ?>" id="status_<?php echo $key; ?>">
                                    
                                    <div class="status-selector" style="<?php echo ($status == 'รอตรวจ') ? 'display:flex;gap:20px;' : 'display:none;'; ?>">
                                        <button type="button" class="btn-status btn-pass" onclick="toggleStatus('<?php echo $key; ?>', 'ผ่าน')">ผ่าน</button>
                                        <button type="button" class="btn-status btn-fail" onclick="toggleStatus('<?php echo $key; ?>', 'ไม่ผ่าน')">ไม่ผ่าน</button>
                                    </div>
                                    
                                    <div class="status-confirmed" style="<?php echo ($status != 'รอตรวจ') ? 'display:flex;gap:15px;' : 'display:none;'; ?>">
                                        <div class="status-text-badge" style="background: <?php echo ($status == 'ผ่าน') ? '#84cc16' : '#ef4444'; ?>;">
                                            <?php echo ($status == 'รอตรวจ') ? '' : $status; ?>
                                        </div>
                                        <button type="button" class="btn-edit-status" onclick="editStatus('<?php echo $key; ?>')">แก้ไข</button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="comment-area" id="comment_<?php echo $key; ?>" style="<?php echo ($status == 'ไม่ผ่าน') ? 'display:block;' : ''; ?>">
                                <textarea name="doc_comment[<?php echo $key; ?>]" class="comment-input" placeholder="ระบุเหตุผลที่ไม่ผ่าน..."><?php echo htmlspecialchars($doc['comment'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="activity-section">
                    <div class="activity-title">การเข้าร่วมกิจกรรม</div>
                    
                    <?php 
                    $default_activities = ['digital test', 'psru english test', '', '', ''];
                    for ($i = 0; $i < 5; $i++): 
                    ?>
                        <div class="activity-row">
                            <input type="text" name="activity_name[]" class="activity-input" placeholder="ระบุชื่อกิจกรรม..." value="<?php echo $default_activities[$i]; ?>">
                            <div class="checkbox-group">
                                <div><label>เข้าร่วม</label><input type="radio" name="activity_stat[<?php echo $i; ?>]" value="join" checked></div>
                                <div><label>ไม่เข้าร่วม</label><input type="radio" name="activity_stat[<?php echo $i; ?>]" value="none"></div>
                            </div>
                        </div>
                    <?php endfor; ?>

                    <div style="margin-top: 25px;">
                        <div class="status-group" style="justify-content: center; gap: 15px; flex-direction: column; align-items: center;">
                            <label style="font-size: 14px; font-weight: 700; color: var(--secondary-blue);">คุณสมบัติของนักศึกษา</label>
                            <div style="display: flex; gap: 10px;">
                                <input type="hidden" name="qual_status" value="pending" id="status_qual">
                                <button type="button" class="btn-status btn-pass" id="btn_qual_pass" onclick="toggleQual('ผ่าน')">ผ่าน</button>
                                <button type="button" class="btn-status btn-fail" id="btn_qual_fail" onclick="toggleQual('ไม่ผ่าน')">ไม่ผ่าน</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="final-actions">
                <a href="teacher_check_docs.php" class="btn-final back"><i class="fa-solid fa-house"></i> ย้อนกลับ</a>
                <button type="submit" name="action" value="passed" class="btn-final pass" onclick="document.getElementById('overall_status').value='passed'"><i class="fa-solid fa-circle-check"></i> ผ่านทั้งหมด</button>
                <button type="submit" name="action" value="needs_fix" class="btn-final fail" style="background: #f59e0b;" onclick="document.getElementById('overall_status').value='needs_fix'"><i class="fa-solid fa-rotate-left"></i> ส่งคืนเพื่อให้แก้ไข</button>
                <button type="submit" name="action" value="failed" class="btn-final fail" onclick="document.getElementById('overall_status').value='failed'"><i class="fa-solid fa-circle-xmark"></i> ไม่ผ่าน</button>
            </div>
        </form>
    </main>

    <script>
    function toggleStatus(key, status) {
        const input = document.getElementById('status_' + key);
        input.value = status;
        
        const group = document.getElementById('group_' + key);
        const selector = group.querySelector('.status-selector');
        const confirmed = group.querySelector('.status-confirmed');
        const badge = group.querySelector('.status-text-badge');
        const comment = document.getElementById('comment_' + key);
        
        selector.style.display = 'none';
        confirmed.style.display = 'flex';
        badge.textContent = status;
        badge.style.background = (status === 'ผ่าน') ? '#84cc16' : '#ef4444';
        
        if (status === 'ไม่ผ่าน') {
            comment.style.display = 'block';
        } else {
            comment.style.display = 'none';
        }
    }

    function editStatus(key) {
        const group = document.getElementById('group_' + key);
        const selector = group.querySelector('.status-selector');
        const confirmed = group.querySelector('.status-confirmed');
        const input = document.getElementById('status_' + key);
        const comment = document.getElementById('comment_' + key);
        
        input.value = 'รอตรวจ';
        selector.style.display = 'flex';
        confirmed.style.display = 'none';
        comment.style.display = 'none';
    }

    function toggleQual(status) {
        document.getElementById('status_qual').value = status;
        document.getElementById('btn_qual_pass').style.opacity = (status === 'ผ่าน' ? '1' : '0.4');
        document.getElementById('btn_qual_fail').style.opacity = (status === 'ไม่ผ่าน' ? '1' : '0.4');
    }
    </script>
</body>
</html>
<?php $conn->close(); ?>
