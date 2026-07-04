<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

$doc_type = $_GET['type'] ?? '';
$doc_label = $_GET['label'] ?? 'อัปโหลดไฟล์';

if (!$doc_type) {
    header("Location: submit_docs.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>อัปโหลดไฟล์ - <?php echo htmlspecialchars($doc_label); ?></title>
    <link rel="stylesheet" href="submit_docs.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .upload-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 20px;
        }
        .upload-card {
            background: var(--white);
            border-radius: 40px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            text-align: center;
        }
        .upload-header {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
        }
        .upload-title-badge {
            background: var(--white);
            border: 1px solid var(--border-color);
            padding: 8px 30px;
            border-radius: 15px;
            font-weight: 700;
            color: var(--secondary-blue);
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        .drop-zone {
            border: 2px dashed #cbd5e1;
            border-radius: 20px;
            padding: 60px 40px;
            margin-bottom: 30px;
            background: #f8fafc;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        .drop-zone:hover, .drop-zone.drag-over {
            border-color: var(--accent-blue);
            background: #f1f7ff;
        }
        .drop-zone i {
            font-size: 60px;
            color: #94a3b8;
            margin-bottom: 20px;
        }
        .drop-zone p {
            font-size: 18px;
            font-weight: 600;
            color: var(--secondary-blue);
        }
        .file-input {
            display: none;
        }
        .selected-file-info {
            margin-top: 20px;
            font-weight: 600;
            color: var(--accent-blue);
            display: none;
        }
        .btn-upload-submit {
            background: #4dd0e1;
            color: var(--white);
            border: none;
            padding: 12px 60px;
            border-radius: 30px;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(77, 208, 225, 0.3);
            transition: all 0.2s;
        }
        .btn-upload-submit:hover {
            transform: translateY(-2px);
            background: #26c6da;
        }
        .btn-back-group {
            margin-top: 30px;
        }
        .btn-back-link {
            background: var(--secondary-blue);
            color: var(--white);
            text-decoration: none;
            padding: 10px 40px;
            border-radius: 30px;
            font-size: 16px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 10px;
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

    <main class="upload-container">
        <div class="upload-card">
            <div class="upload-header">
                <div class="upload-title-badge">อัปโหลดไฟล์</div>
            </div>

            <form action="upload_process.php" method="POST" enctype="multipart/form-data" id="uploadForm">
                <input type="hidden" name="doc_type" value="<?php echo htmlspecialchars($doc_type); ?>">
                
                <div class="drop-zone" id="dropZone">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <p>Browse files</p>
                    <input type="file" name="uploaded_file" id="fileInput" class="file-input" required>
                    <div id="fileInfo" class="selected-file-info"></div>
                </div>

                <div class="actions">
                    <button type="submit" class="btn-upload-submit">Upload</button>
                </div>
            </form>

            <div class="btn-back-group">
                <a href="submit_docs.php" class="btn-back-link">
                    <i class="fa-solid fa-arrow-left"></i> ย้อนกลับ
                </a>
            </div>
        </div>
    </main>

    <script>
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const fileInfo = document.getElementById('fileInfo');

        dropZone.addEventListener('click', () => fileInput.click());

        dropZone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropZone.classList.add('drag-over');
        });

        ['dragleave', 'dragend'].forEach(type => {
            dropZone.addEventListener(type, () => {
                dropZone.classList.remove('drag-over');
            });
        });

        dropZone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
            if (e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                updateFileInfo();
            }
        });

        fileInput.addEventListener('change', updateFileInfo);

        function updateFileInfo() {
            if (fileInput.files.length) {
                fileInfo.textContent = 'Selected: ' + fileInput.files[0].name;
                fileInfo.style.display = 'block';
            }
        }
    </script>
</body>
</html>
