<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

$conn = new mysqli('localhost', 'root', '', 'coop_db');
$conn->set_charset('utf8');
$student_id = $_SESSION['user_id'];

$doc_res = $conn->query("SELECT * FROM documents WHERE (student_id = '$student_id' OR student_name = '$student_id') AND status = 'ไม่ผ่าน'");
$rejected_docs = [];
while($d = $doc_res->fetch_assoc()) {
    $rejected_docs[] = $d;
}

// if empty, redirect back
if(empty($rejected_docs)) {
    header("Location: student_dashboard.php");
    exit;
}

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

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายการเอกสารที่ไม่ผ่าน - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="student_dashboard.css">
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
    
    <main class="dashboard-main" style="align-items: center; justify-content: flex-start; padding-top: 50px;">
        <div style="width: 100%; max-width: 900px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px;">
            <div style="display: flex; align-items: center; gap: 15px;">
                <h2 style="color: var(--primary-blue); margin: 0; font-size: 24px; font-weight: 700;">รายการเอกสารที่ต้องแก้ไข</h2>
            </div>
            <a href="student_dashboard.php" style="background: white; color: var(--primary-blue); padding: 10px 20px; border-radius: 20px; text-decoration: none; font-weight: 700; box-shadow: 0 4px 10px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 8px; transition: all 0.2s;" onmouseover="this.style.boxShadow='0 6px 15px rgba(0,0,0,0.1)'; this.style.transform='translateY(-2px)';" onmouseout="this.style.boxShadow='0 4px 10px rgba(0,0,0,0.05)'; this.style.transform='none';">
                <i class="fa-solid fa-arrow-left"></i> กลับหน้าหลัก
            </a>
        </div>

        <div style="background: white; border-radius: 30px; padding: 40px; box-shadow: 0 15px 40px rgba(0,0,0,0.05); width: 100%; max-width: 900px;">
            
            <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 30px; padding-bottom: 25px; border-bottom: 2px solid #f1f5f9;">
                <div style="background: #fee2e2; color: #dc2626; width: 65px; height: 65px; border-radius: 18px; display: flex; align-items: center; justify-content: center; font-size: 32px;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <div style="color: #dc2626; font-weight: 700; font-size: 22px;">ตรวจสอบและแก้ไขเอกสารของคุณ</div>
                    <div style="font-size: 15px; color: #64748b; margin-top: 5px;">คุณมีเอกสาร <strong><?php echo count($rejected_docs); ?></strong> รายการที่ไม่ผ่านการตรวจสอบ กรุณาแก้ไขและอัปโหลดใหม่เพื่อดำเนินการขั้นถัดไปครับ</div>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr; gap: 20px;">
                <?php foreach ($rejected_docs as $doc): 
                    $doc_type = $doc['doc_type'] ?? '';
                    $label = $doc_labels[$doc_type] ?? 'เอกสารระบุไม่ได้';
                ?>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 20px; padding: 25px; display: flex; justify-content: space-between; align-items: center; transition: all 0.3s; border-left: 6px solid #ef4444;" onmouseover="this.style.boxShadow='0 8px 20px rgba(0,0,0,0.06)'; this.style.transform='translateY(-3px)';" onmouseout="this.style.boxShadow='none'; this.style.transform='none';">
                        <div style="flex: 1;">
                            <div style="color: #0f172a; font-weight: 700; font-size: 18px; margin-bottom: 12px; display: flex; align-items: center; gap: 10px;">
                                <div style="background: #ef4444; color: white; width: 28px; height: 28px; border-radius: 50%; display: inline-flex; justify-content: center; align-items: center; font-size: 14px;">
                                    <i class="fa-solid fa-xmark"></i>
                                </div>
                                <?php echo htmlspecialchars($label); ?>
                            </div>
                            
                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 15px; padding-left: 38px;">
                                <div style="background: white; border: 1px solid #cbd5e1; padding: 8px 15px; border-radius: 10px; display: flex; align-items: center; gap: 10px;">
                                    <i class="fa-solid fa-file-pdf" style="color: #ef4444; font-size: 18px;"></i>
                                    <a href="uploads/documents/<?php echo urlencode($doc['file_name']); ?>" target="_blank" style="color: #1e40af; text-decoration: none; font-weight: 600; font-size: 14px; transition: color 0.2s;" onmouseover="this.style.color='#3b82f6'" onmouseout="this.style.color='#1e40af'">
                                        ชื่อไฟล์เดิม: <?php echo htmlspecialchars($doc['file_name']); ?>
                                    </a>
                                </div>
                            </div>

                            <div style="margin-left: 38px; background: #fef2f2; color: #991b1b; padding: 15px 20px; border-radius: 12px; font-size: 14px; font-weight: 500; display: inline-block; border: 1px dashed #fca5a5; max-width: 90%;">
                                <div style="color: #7f1d1d; font-weight: 700; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-comment-dots" style="font-size: 16px;"></i> คอมเมนต์จากอาจารย์ผู้ตรวจ:
                                </div>
                                <div style="padding-left: 24px; line-height: 1.5;">
                                    <?php echo nl2br(htmlspecialchars($doc['comment'] ?: 'ไม่ระบุเหตุผลที่แน่ชัด')); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div style="margin-left: 30px; width: 280px; flex-shrink: 0;">
                            <form action="upload_process.php" method="POST" enctype="multipart/form-data" style="background: #ffffff; border: 1px solid #e2e8f0; padding: 25px; border-radius: 20px; box-shadow: 0 10px 25px rgba(0,0,0,0.03); text-align: center; position: relative;">
                                <input type="hidden" name="doc_type" value="<?php echo htmlspecialchars($doc_type); ?>">
                                <input type="hidden" name="redirect_to" value="rejected_docs.php">
                                
                                <div style="margin-bottom: 12px; font-size: 14px; color: #475569; font-weight: 700; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                    <i class="fa-solid fa-cloud-arrow-up" style="color: #3b82f6;"></i> อัปโหลดไฟล์แก้ไข
                                </div>
                                <div style="font-size: 12px; color: #94a3b8; font-weight: 500; margin-bottom: 18px;">
                                    (เฉพาะไฟล์ .pdf เท่านั้น)
                                </div>
                                
                                <input type="file" name="uploaded_file" id="file_<?php echo $doc_type; ?>" accept=".pdf" style="display: none;" required onchange="handleFileSelect_<?php echo $doc_type; ?>(this)">
                                
                                <label id="label_<?php echo $doc_type; ?>" for="file_<?php echo $doc_type; ?>" style="display: flex; align-items: center; justify-content: center; gap: 8px; background: #f8fafc; color: #475569; padding: 12px 15px; border-radius: 12px; font-size: 13px; font-weight: 600; cursor: pointer; border: 2px dashed #cbd5e1; transition: all 0.2s; margin-bottom: 15px; word-break: break-all;" onmouseover="if(this.dataset.status !== 'ready') { this.style.background='#f1f5f9'; this.style.borderColor='#94a3b8'; }" onmouseout="if(this.dataset.status !== 'ready') { this.style.background='#f8fafc'; this.style.borderColor='#cbd5e1'; }">
                                    <i class="fa-solid fa-paperclip"></i> คลิกเพื่อเลือกไฟล์
                                </label>
                                
                                <button type="submit" id="submit_<?php echo $doc_type; ?>" style="background: #3b82f6; color: white; border: none; padding: 12px 20px; border-radius: 30px; font-weight: 700; font-size: 15px; width: 100%; cursor: pointer; transition: all 0.2s; box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3); opacity: 0.4; pointer-events: none;" disabled>
                                    <i class="fa-solid fa-paper-plane"></i> ยืนยันการส่งไฟล์
                                </button>
                                
                                <script>
                                function handleFileSelect_<?php echo $doc_type; ?>(input) {
                                    const label = document.getElementById('label_<?php echo $doc_type; ?>');
                                    const submitBtn = document.getElementById('submit_<?php echo $doc_type; ?>');
                                    
                                    if (input.files && input.files[0]) {
                                        let fileName = input.files[0].name;
                                        if(fileName.length > 20) fileName = fileName.substring(0, 17) + '...';
                                        
                                        // Update label strictly
                                        label.innerHTML = '<i class="fa-solid fa-check-circle" style="color: #10b981; font-size: 16px;"></i> ' + fileName;
                                        label.style.background = '#ecfdf5';
                                        label.style.color = '#065f46';
                                        label.style.borderColor = '#34d399';
                                        label.dataset.status = 'ready';
                                        label.style.borderStyle = 'solid';
                                        
                                        // Enable Submit Button
                                        submitBtn.style.opacity = '1';
                                        submitBtn.style.pointerEvents = 'auto';
                                        submitBtn.style.background = '#10b981';
                                        submitBtn.style.boxShadow = '0 6px 20px rgba(16, 185, 129, 0.4)';
                                        submitBtn.onmouseover = function() { this.style.transform = 'scale(1.03)'; this.style.background = '#059669'; };
                                        submitBtn.onmouseout = function() { this.style.transform = 'none'; this.style.background = '#10b981'; };
                                    } else {
                                        // Reset
                                        label.innerHTML = '<i class="fa-solid fa-paperclip"></i> คลิกเพื่อเลือกไฟล์';
                                        label.style.background = '#f8fafc';
                                        label.style.color = '#475569';
                                        label.style.borderColor = '#cbd5e1';
                                        label.dataset.status = '';
                                        label.style.borderStyle = 'dashed';
                                        
                                        // Disable
                                        submitBtn.style.opacity = '0.4';
                                        submitBtn.style.pointerEvents = 'none';
                                        submitBtn.style.background = '#3b82f6';
                                        submitBtn.style.boxShadow = '0 4px 15px rgba(59, 130, 246, 0.3)';
                                    }
                                }
                                </script>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
        </div>
    </main>
</body>
</html>
