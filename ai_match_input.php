<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

// Preserve data if coming back from preview
$draft = $_SESSION['match_draft'] ?? [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>กรอกข้อมูลเพื่อทำการ MATCH - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="ai_match.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            <?php if(isset($_GET['msg'])): ?>
                <div style="background: #fffbeb; color: #92400e; padding: 15px; border-radius: 15px; border: 1px solid #fef3c7; margin-bottom: 20px; text-align: center; font-weight: 600;">
                    <i class="fa-solid fa-circle-info"></i> <?php echo htmlspecialchars($_GET['msg']); ?>
                </div>
            <?php endif; ?>
            <div class="match-title-area">
                <div class="student-profile-icon">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
                <div class="match-title-box">
                    กรอกข้อมูลเพื่อทำการ MATCH
                </div>
            </div>

            <form action="ai_match_preview.php" method="POST" enctype="multipart/form-data" class="match-form-card">
                
                <div class="form-row-top">
                    <div class="input-group year-select">
                        <label>ปีการศึกษา</label>
                        <select name="academic_year" class="btn-year">
                            <?php
                            $years = ['2565', '2566', '2567', '2568', '2569'];
                            $semesters = ['1', '2'];
                            $current_draft_year = $draft['academic_year'] ?? '2567/1';
                            foreach ($years as $y) {
                                foreach ($semesters as $s) {
                                    $val = "$y/$s";
                                    $selected = ($current_draft_year == $val) ? 'selected' : '';
                                    echo "<option value='$val' $selected>$val</option>";
                                }
                            }
                            ?>
                        </select>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="input-group">
                        <label>ชื่อ - นามสกุล</label>
                        <input type="text" name="full_name" placeholder="ชื่อ - นามสกุล" value="<?php echo htmlspecialchars($draft['full_name'] ?? ''); ?>" required>
                    </div>
                    <div class="input-group">
                        <label>รหัสนักศึกษา <small style="color: #64748b; font-size: 10px; font-weight: normal;">* ไม่สามารถแก้ไขได้</small></label>
                        <input type="text" name="student_id" value="<?php echo htmlspecialchars($draft['student_id'] ?? ($_SESSION['username'] ?? '')); ?>" readonly style="background: #f1f5f9; cursor: not-allowed;">
                    </div>
                    <div class="input-group">
                        <label>สาขา</label>
                        <select name="department" id="dept_select" onchange="updateMajors()">
                            <option value="สาขาวิชาวิศวกรรมคอมพิวเตอร์" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาวิศวกรรมคอมพิวเตอร์' ? 'selected' : ''; ?>>สาขาวิชาวิศวกรรมคอมพิวเตอร์</option>
                            <option value="สาขาวิชาวิศวกรรมโยธา" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาวิศวกรรมโยธา' ? 'selected' : ''; ?>>สาขาวิชาวิศวกรรมโยธา</option>
                            <option value="สาขาวิชาวิศวกรรมไฟฟ้าสื่อสารและอิเล็คทรอนิกส์" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาวิศวกรรมไฟฟ้าสื่อสารและอิเล็คทรอนิกส์' ? 'selected' : ''; ?>>สาขาวิชาวิศวกรรมไฟฟ้าสื่อสารและอิเล็คทรอนิกส์</option>
                            <option value="สาขาวิชาวิศวกรรมเครื่องกล" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาวิศวกรรมเครื่องกล' ? 'selected' : ''; ?>>สาขาวิชาวิศวกรรมเครื่องกล</option>
                            <option value="สาขาวิชาวิศวกรรมโลจิสติกส์" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาวิศวกรรมโลจิสติกส์' ? 'selected' : ''; ?>>สาขาวิชาวิศวกรรมโลจิสติกส์</option>
                            <option value="สาขาวิชาสถาปัตยกรรม" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาสถาปัตยกรรม' ? 'selected' : ''; ?>>สาขาวิชาสถาปัตยกรรม</option>
                            <option value="สาขาวิชาศิลปะและการออกแบบ" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาศิลปะและการออกแบบ' ? 'selected' : ''; ?>>สาขาวิชาศิลปะและการออกแบบ</option>
                            <option value="สาขาวิชาเทคโนโลยีอุตสาหกรรม" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาเทคโนโลยีอุตสาหกรรม' ? 'selected' : ''; ?>>สาขาวิชาเทคโนโลยีอุตสาหกรรม</option>
                            <option value="สาขาวิศวกรรมการผลิต" <?php echo ($draft['department'] ?? '') == 'สาขาวิชาเทคโนโลยีสารสนเทศ' ? 'selected' : ''; ?>>สาขาวิศวกรรมการผลิต</option>
                        </select>
                    </div>
                    <div class="input-group">
                        <label>สาขาวิชาเอก</label>
                        <select name="major" id="major_select">
                            <!-- Options will be populated by JavaScript -->
                        </select>
                    </div>

                    <div class="input-group">
                        <label>GPA</label>
                        <input type="number" step="0.01" min="0" max="4" name="gpa" placeholder="3.50" value="<?php echo htmlspecialchars($draft['gpa'] ?? ''); ?>" required>
                    </div>
                    <div class="input-group">
                        <label>สายงานที่สนใจ</label>
                        <input type="text" name="interest" placeholder="Frontend Developer" value="<?php echo htmlspecialchars($draft['interest'] ?? ''); ?>" required>
                    </div>
                    <div class="input-group">
                        <label>ทักษะ1 (Hard skill)</label>
                        <input type="text" name="skill1" placeholder="Python, Java, etc." value="<?php echo htmlspecialchars($draft['skill1'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label>ทักษะ2 (Hard skill)</label>
                        <input type="text" name="skill2" placeholder="React, Vue, etc." value="<?php echo htmlspecialchars($draft['skill2'] ?? ''); ?>">
                    </div>

                    <div class="input-group">
                        <label>ทักษะ3 (Soft skill)</label>
                        <input type="text" name="skill3" placeholder="Communication, etc." value="<?php echo htmlspecialchars($draft['skill3'] ?? ''); ?>">
                    </div>
                    <div class="input-group">
                        <label>รูปแบบการทำงาน</label>
                        <select name="work_format">
                            <option value="Hybrid" <?php echo ($draft['work_format'] ?? '') == 'Hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                            <option value="Onsite" <?php echo ($draft['work_format'] ?? '') == 'Onsite' ? 'selected' : ''; ?>>Onsite</option>
                            <option value="Remote" <?php echo ($draft['work_format'] ?? '') == 'Remote' ? 'selected' : ''; ?>>Remote</option>
                        </select>
                    </div>
                    <div class="input-group">
                        <label>ผลงาน</label>
                        <div class="file-upload-box">
                            <input type="file" name="portfolio" id="portfolio" style="display: none;">
                            <label for="portfolio">อัปโหลดไฟล์ PDF</label>
                        </div>
                    </div>
                    <div class="input-group">
                        <label>CV (วิเคราะห์เชิงลึกโดย AI)</label>
                        <div class="file-upload-box">
                            <input type="file" name="cv" id="cv_upload_input" accept=".pdf" style="display: none;">
                            <label for="cv_upload_input" id="cv_label_text">อัปโหลดไฟล์ PDF</label>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="student_dashboard.php" class="btn-back">
                        <i class="fa-solid fa-house"></i> กลับไปที่หน้าหลัก
                    </a>
                    <button type="submit" class="btn-save">บันทึกข้อมูลเพื่อ MATCH ใหม่</button>
                </div>
            </form>

            <?php
            // Fetch history
            $conn = new mysqli('localhost', 'root', '', 'coop_db');
            $conn->set_charset('utf8');
            $student_id = $_SESSION['username'];
            $res_history = $conn->query("SELECT batch_id, created_at, COUNT(*) as company_count 
                                         FROM match_result 
                                         WHERE student_id = '$student_id' 
                                         GROUP BY batch_id 
                                         ORDER BY created_at DESC");
            
            if ($res_history && $res_history->num_rows > 0):
            ?>
                <div style="margin-top: 50px;">
                    <div class="match-title-area">
                        <div class="student-profile-icon" style="background: rgba(30, 58, 104, 0.1); color: var(--secondary-blue);">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                        </div>
                        <div class="match-title-box" style="background: #d4e0eb; color: var(--secondary-blue);">
                            ประวัติการประมวลผล (MATCH History)
                        </div>
                    </div>

                    <div style="background: white; border-radius: 30px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05);">
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
                            <?php while ($h = $res_history->fetch_assoc()): ?>
                                <a href="ai_match_result.php?batch_id=<?php echo $h['batch_id']; ?>" style="text-decoration: none; display: block;">
                                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 20px; padding: 20px; transition: all 0.2s;" onmouseover="this.style.borderColor='#1e3a8a'; this.style.transform='translateY(-3px)';" onmouseout="this.style.borderColor='#e2e8f0'; this.style.transform='none';">
                                        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                            <div style="color: #64748b; font-size: 12px; font-weight: 700;">การประมวลผลเมื่อ</div>
                                            <div style="background: #1e3a8a; color: white; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 700;">
                                                <?php echo $h['company_count']; ?> บริษัท
                                            </div>
                                        </div>
                                        <div style="color: #1e293b; font-weight: 700; font-size: 14px;">
                                            <?php echo date('d/m/Y H:i', strtotime($h['created_at'])); ?>
                                        </div>
                                        <div style="margin-top: 10px; color: #1e3a8a; font-size: 13px; font-weight: 600;">
                                            ดูรายละเอียด <i class="fa-solid fa-chevron-right" style="font-size: 10px;"></i>
                                        </div>
                                    </div>
                                </a>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
            <?php 
            endif;
            $conn->close();
            ?>
        </div>
    </main>

    <script>
        // File Label Sync
        const cvInput = document.getElementById('cv_upload_input');
        const cvLabel = document.getElementById('cv_label_text');
        cvInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                cvLabel.innerText = "✓ " + this.files[0].name;
                cvLabel.style.background = "#10b981";
                cvLabel.style.boxShadow = "0 4px 12px rgba(16, 185, 129, 0.3)";
            }
        });

        const portInput = document.getElementById('portfolio');
        const portLabel = document.querySelector('label[for="portfolio"]');
        portInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                portLabel.innerText = "✓ " + this.files[0].name;
                portLabel.style.background = "#10b981";
                portLabel.style.boxShadow = "0 4px 12px rgba(16, 185, 129, 0.3)";
            }
        });

        // Major synchronization logic
        const majorData = {
            "สาขาวิชาวิศวกรรมคอมพิวเตอร์": ["ซอฟต์แวร์", "โรบอท", "ไซเบอร์"],
            "default": ["ทั่วไป"]
        };

        function updateMajors() {
            const deptSelect = document.getElementById('dept_select');
            const majorSelect = document.getElementById('major_select');
            if (!deptSelect || !majorSelect) return;
            
            const selectedDept = deptSelect.value;
            const majors = majorData[selectedDept] || majorData["default"];
            
            // Clear current options
            majorSelect.innerHTML = "";
            
            // Add new options
            majors.forEach(major => {
                const option = document.createElement('option');
                option.value = major;
                option.text = major;
                // Keep selected if it matches draft
                if (major === "<?php echo $draft['major'] ?? ''; ?>") {
                    option.selected = true;
                }
                majorSelect.appendChild(option);
            });
        }

        // Initialize majors on load
        window.addEventListener('load', updateMajors);
    </script>
</body>
</html>
