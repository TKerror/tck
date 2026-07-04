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
    <title>Dashboard นักศึกษา - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="student_dashboard.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .alert-success {
            background: #dcfce7;
            color: #166534;
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            font-weight: 600;
            display: <?php echo isset($_GET['match_success']) ? 'block' : 'none'; ?>;
            width: 90%;
            max-width: 900px;
            text-align: center;
            border: 1px solid #bbf7d0;
        }
        #uploadToast {
            display: <?php echo isset($_GET['upload_success']) ? 'flex' : 'none'; ?>;
            position: fixed;
            top: 25px;
            right: 25px;
            z-index: 9999;
            background: white;
            border-left: 5px solid #22c55e;
            border-radius: 14px;
            padding: 18px 22px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
            align-items: center;
            gap: 14px;
            min-width: 300px;
            animation: slideInRight 0.4s ease;
        }
        @keyframes slideInRight {
            from { transform: translateX(120%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    </style>
</head>
<body>

    <!-- Upload Success Toast -->
    <div id="uploadToast">
        <div style="background: #dcfce7; color: #166534; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;">
            <i class="fa-solid fa-check"></i>
        </div>
        <div>
            <div style="font-weight: 700; color: #166534; font-size: 15px;">ส่งไฟล์สำเร็จ!</div>
            <div style="font-size: 13px; color: #4b5563; margin-top: 2px;">ไฟล์ถูกอัปโหลดเรียบร้อยแล้ว รอการตรวจสอบจากอาจารย์</div>
        </div>
        <button onclick="document.getElementById('uploadToast').style.display='none'" style="background:none; border:none; color:#9ca3af; font-size:18px; cursor:pointer; margin-left: auto; padding: 0;">✕</button>
    </div>
    <?php if(isset($_GET['upload_success'])): ?>
    <script>
        setTimeout(function(){ 
            var t = document.getElementById('uploadToast');
            if(t) { t.style.transition='opacity 0.5s'; t.style.opacity='0'; setTimeout(function(){ t.style.display='none'; }, 500); }
        }, 4000);
    </script>
    <?php endif; ?>

    <header class="dashboard-header">
        <div class="header-inner">
            <img src="logo.png" alt="Logo" class="logo">
            <div class="header-text">
                <h1>ระบบสหกิจศึกษา คณะเทคโนโลยีอุตสาหกรรม</h1>
                <p>Cooperative Education System Faculty of Industrial Technology</p>
            </div>
        </div>
    </header>

    <main class="dashboard-main">
        <div class="alert-success" id="successAlert">
            🎉 บันทึกข้อมูลเพื่อทำการ MATCH เรียบร้อยแล้วครับ!
        </div>

        <?php
        // Logic to determine progress
        $student_id = $_SESSION['username'];
        $conn = new mysqli('localhost', 'root', '', 'coop_db');
        $conn->set_charset('utf8');

        // Check if has AI Match Data (Step 1)
        $has_match = $conn->query("SELECT id FROM students WHERE student_id = '$student_id'")->num_rows > 0;
        
        // Check if has Documents (Step 2 & 3)
        $doc_res = $conn->query("SELECT * FROM documents WHERE student_id = '$student_id' OR student_name = '$student_id'");
        $has_docs = $doc_res->num_rows > 0;
        $all_pass = true;
        $any_wait = false;
        $any_reject = false;
        $rejected_docs = [];
        
        $doc_labels = [
            'doc1' => 'เอกสาร COOP - PSRU02',
            'doc2' => 'ใบแสดงผลการศึกษา',
            'doc3' => 'CV-Coop',
            'doc4' => 'เกียรติบัตร psru digital test',
            'doc5' => 'สำเนาบัตรประจำตัวประชาชน',
            'doc6' => 'สำเนาทะเบียนบ้าน',
            'doc7' => 'สำเนาบัตรประจำตัวนักศึกษา',
            'doc8' => 'เกียรติบัตร psru english test'
        ];

        if ($has_docs) {
            while($d = $doc_res->fetch_assoc()) {
                if ($d['status'] !== 'ผ่าน') $all_pass = false;
                if ($d['status'] === 'รอตรวจ') $any_wait = true;
                if ($d['status'] === 'ไม่ผ่าน') {
                    $any_reject = true;
                    $rejected_docs[] = $d;
                }
            }
        } else {
            $all_pass = false;
        }

        // Determine current step (1-4)
        $current_step = 1;
        if ($has_match) $current_step = 2;
        if ($has_docs) $current_step = 3;
        if ($all_pass) $current_step = 4;

        $progress_pct = (($current_step - 1) / 3) * 100;
        ?>

        <?php if ($any_reject): ?>
        <div style="width: 90%; max-width: 900px; margin-bottom: 30px;">

            <!-- Clickable Banner -->
            <div onclick="toggleRejected()" id="rejectedBanner" style="background: #ffffff; border: 2px solid #fecaca; border-radius: 20px; padding: 22px 25px; box-shadow: 0 8px 20px rgba(239,68,68,0.1); cursor: pointer; display: flex; justify-content: space-between; align-items: center; transition: all 0.3s; user-select: none;" onmouseover="this.style.borderColor='#ef4444'; this.style.boxShadow='0 12px 30px rgba(239,68,68,0.2)';" onmouseout="this.style.borderColor='#fecaca'; this.style.boxShadow='0 8px 20px rgba(239,68,68,0.1)';">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="background: #fee2e2; color: #dc2626; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 22px;">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div>
                        <div style="color: #dc2626; font-weight: 700; font-size: 17px;">เอกสารบางส่วนไม่ผ่านการตรวจสอบ (<?php echo count($rejected_docs); ?> รายการ)</div>
                        <div style="font-size: 13px; color: #7f1d1d; font-weight: 500; margin-top: 4px;">กดตรงนี้เพื่อดูรายการและอัปโหลดไฟล์แก้ไข</div>
                    </div>
                </div>
                <div style="background: #ef4444; color: white; padding: 10px 20px; border-radius: 30px; font-weight: 700; font-size: 14px; display: flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(239,68,68,0.3);">
                    ดูรายละเอียด <i class="fa-solid fa-chevron-down" id="rejectedChevron" style="transition: transform 0.3s;"></i>
                </div>
            </div>

            <!-- Expandable Panel -->
            <div id="rejectedPanel" style="display: none; background: #f8fafc; border: 2px solid #fecaca; border-top: none; border-radius: 0 0 20px 20px; padding: 20px; box-shadow: 0 10px 25px rgba(239,68,68,0.08);">
                <?php foreach ($rejected_docs as $idx => $doc):
                    $doc_type = $doc['doc_type'] ?? '';
                    $label = $doc_labels[$doc_type] ?? 'เอกสาร';
                ?>
                <div style="background: white; border-radius: 16px; padding: 20px; margin-bottom: <?php echo $idx < count($rejected_docs)-1 ? '15px' : '0'; ?>; border-left: 5px solid #ef4444; box-shadow: 0 4px 12px rgba(0,0,0,0.04); display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap;">
                    
                    <!-- Left: Info -->
                    <div style="flex: 1; min-width: 250px;">
                        <div style="font-weight: 700; font-size: 15px; color: #0f172a; margin-bottom: 8px; display:flex; align-items:center; gap: 8px;">
                            <span style="background:#ef4444; color:white; width:22px; height:22px; border-radius:50%; display:inline-flex; justify-content:center; align-items:center; font-size:12px;"><i class="fa-solid fa-xmark"></i></span>
                            <?php echo htmlspecialchars($label); ?>
                        </div>
                        <div style="margin-bottom: 12px;">
                            <a href="uploads/documents/<?php echo urlencode($doc['file_name']); ?>" target="_blank" style="background:#eff6ff; color:#1d4ed8; padding: 6px 12px; border-radius: 20px; font-size: 13px; text-decoration:none; font-weight:600; display:inline-flex; align-items:center; gap:6px;">
                                <i class="fa-solid fa-file-pdf" style="color:#ef4444;"></i> ดูไฟล์เดิมที่ส่ง
                            </a>
                        </div>
                        <div style="background: #fef2f2; border: 1px dashed #fca5a5; color: #991b1b; padding: 12px 15px; border-radius: 10px; font-size: 13px; font-weight: 500; line-height: 1.6;">
                            <div style="font-weight: 700; margin-bottom: 5px; display:flex; align-items:center; gap:6px; color:#7f1d1d;"><i class="fa-solid fa-comment-dots"></i> เหตุผลจากอาจารย์:</div>
                            <?php echo nl2br(htmlspecialchars($doc['comment'] ?: 'ไม่ระบุเหตุผลที่แน่ชัด')); ?>
                        </div>
                    </div>

                    <!-- Right: Upload Form -->
                    <div style="width: 260px; flex-shrink: 0;">
                        <form action="upload_process.php" method="POST" enctype="multipart/form-data" style="background: #f1f5f9; border-radius: 14px; padding: 18px; text-align:center;">
                            <input type="hidden" name="doc_type" value="<?php echo htmlspecialchars($doc_type); ?>">
                            <input type="hidden" name="redirect_to" value="student_dashboard.php">
                            <div style="font-weight: 700; color: #334155; font-size: 13px; margin-bottom: 4px;"><i class="fa-solid fa-cloud-arrow-up" style="color:#3b82f6;"></i> อัปโหลดไฟล์แก้ไข</div>
                            <div style="font-size: 11px; color: #94a3b8; margin-bottom: 14px;">เฉพาะไฟล์ .pdf</div>

                            <input type="file" name="uploaded_file" id="upfile_<?php echo $doc_type; ?>" accept=".pdf" style="display:none;" required onchange="previewUpload('<?php echo $doc_type; ?>', this)">
                            <label for="upfile_<?php echo $doc_type; ?>" id="uplabel_<?php echo $doc_type; ?>" data-ready="0" style="display:flex; align-items:center; justify-content:center; gap:8px; background:white; color:#64748b; padding: 11px 10px; border-radius: 10px; font-size: 13px; font-weight:600; cursor:pointer; border: 2px dashed #cbd5e1; transition: all 0.2s; margin-bottom: 12px; word-break:break-all;" onmouseover="if(this.dataset.ready==='0'){this.style.borderColor='#94a3b8'; this.style.background='#f8fafc';}" onmouseout="if(this.dataset.ready==='0'){this.style.borderColor='#cbd5e1'; this.style.background='white';}">
                                <i class="fa-solid fa-paperclip"></i> คลิกเพื่อเลือกไฟล์
                            </label>
                            <button type="submit" id="upbtn_<?php echo $doc_type; ?>" disabled style="width:100%; padding: 11px; border-radius: 30px; border:none; background:#94a3b8; color:white; font-weight:700; font-size:14px; cursor:not-allowed; transition: all 0.2s; box-shadow: none;">
                                <i class="fa-solid fa-paper-plane"></i> ส่งไฟล์แก้ไข
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <script>
        var rejectedOpen = false;
        function toggleRejected() {
            rejectedOpen = !rejectedOpen;
            var panel = document.getElementById('rejectedPanel');
            var banner = document.getElementById('rejectedBanner');
            var chev = document.getElementById('rejectedChevron');
            panel.style.display = rejectedOpen ? 'block' : 'none';
            chev.style.transform = rejectedOpen ? 'rotate(180deg)' : 'rotate(0deg)';
            banner.style.borderRadius = rejectedOpen ? '20px 20px 0 0' : '20px';
        }
        function previewUpload(docType, input) {
            var label = document.getElementById('uplabel_' + docType);
            var btn = document.getElementById('upbtn_' + docType);
            if (input.files && input.files[0]) {
                var name = input.files[0].name;
                var short = name.length > 22 ? name.substring(0,19)+'...' : name;
                label.innerHTML = '<i class="fa-solid fa-check-circle" style="color:#10b981;font-size:15px;"></i> ' + short;
                label.style.background = '#ecfdf5';
                label.style.color = '#065f46';
                label.style.borderColor = '#34d399';
                label.style.borderStyle = 'solid';
                label.dataset.ready = '1';
                btn.disabled = false;
                btn.style.background = '#22c55e';
                btn.style.boxShadow = '0 5px 15px rgba(34,197,94,0.35)';
                btn.style.cursor = 'pointer';
                btn.onmouseover = function(){ this.style.background='#16a34a'; this.style.transform='scale(1.02)'; };
                btn.onmouseout = function(){ this.style.background='#22c55e'; this.style.transform='none'; };
            }
        }
        </script>
        <?php endif; ?>


        <!-- Progress Timeline -->
        <div class="timeline-section">
            <div class="timeline-title">
                <i class="fa-solid fa-bars-staggered"></i> สถานะการดำเนินงานพิกัด
            </div>
            <div class="timeline-container">
                <div class="progress-line-fill" style="width: calc(<?php echo $progress_pct; ?>% - 40px);"></div>
                
                <div class="timeline-step <?php echo $current_step > 1 ? 'completed' : ($current_step == 1 ? 'active' : ''); ?>">
                    <div class="step-icon"><i class="fa-solid <?php echo $current_step > 1 ? 'fa-check' : 'fa-user-pen'; ?>"></i></div>
                    <div class="step-label">กรอกประวัติ<br>& AI Match</div>
                </div>
                
                <div class="timeline-step <?php echo $current_step > 2 ? 'completed' : ($current_step == 2 ? 'active' : ''); ?>">
                    <div class="step-icon"><i class="fa-solid <?php echo $current_step > 2 ? 'fa-check' : 'fa-file-arrow-up'; ?>"></i></div>
                    <div class="step-label">ยื่นเอกสาร<br>สหกิจ</div>
                </div>
                
                <div class="timeline-step <?php echo $current_step > 3 ? 'completed' : ($current_step == 3 ? 'active' : ''); ?>">
                    <div class="step-icon"><i class="fa-solid <?php echo $current_step > 3 ? 'fa-check' : 'fa-magnifying-glass'; ?>"></i></div>
                    <div class="step-label">อาจารย์<br>ตรวจสอบเอกสาร</div>
                </div>
                
                <div class="timeline-step <?php echo $current_step == 4 ? 'completed' : ''; ?>">
                    <div class="step-icon"><i class="fa-solid fa-graduation-cap"></i></div>
                    <div class="step-label">พร้อมออกฝึก<br>สหกิจศึกษา</div>
                </div>
            </div>
        </div>
        <div class="menu-grid">
            <!-- Card 1: AI matching -->
            <div class="menu-card">
                <div class="card-img">
                    <img src="std_menu_ai.png?v=2" alt="AI Matching">
                </div>
                <a href="ai_match_input.php" class="card-btn">AI matching</a>
            </div>

            <!-- Card 2: ข้อมูลสถานประกอบการ -->
            <div class="menu-card">
                <div class="card-img">
                    <img src="std_menu_company.png?v=2" alt="Company Info">
                </div>
                <a href="company_info.php" class="card-btn">ข้อมูล<br>สถานประกอบการ</a>
            </div>

            <!-- Card 3: ยื่นเอกสารสำหรับฝึกสหกิจ -->
            <div class="menu-card">
                <div class="card-img">
                    <img src="std_menu_doc.png?v=2" alt="Submit Docs">
                </div>
                <a href="submit_docs.php" class="card-btn">ยื่นเอกสาร<br>สำหรับฝึกสหกิจ</a>
            </div>
        </div>

        <div class="logout-wrapper" style="display: flex; gap: 20px;">
            <a href="index.php" class="btn-logout" style="background: #ffffff; color: var(--primary-blue); border: 2px solid var(--primary-blue); box-shadow: none;">
                <i class="fa-solid fa-house"></i> กลับหน้าหลัก
            </a>
            <a href="logout.php" class="btn-logout" style="background: #ef4444; border: none; box-shadow: 0 5px 15px rgba(239, 68, 68, 0.3);">
                <i class="fa-solid fa-right-from-bracket"></i> ออกจากระบบ
            </a>
        </div>
    </main>

</body>
</html>
