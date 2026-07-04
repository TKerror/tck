<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.html");
    exit;
}

// Use username as the primary identifier for student records
$student_id = $_SESSION['username'];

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

// 1. Fetch Student Data
$stmt = $conn->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student data not found.");
}

// 2. Fetch All Companies
$res = $conn->query("SELECT * FROM companies");
$companies = [];
while ($row = $res->fetch_assoc()) {
    $companies[] = $row;
}

// Output loading UI immediately
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI กำลังทำการ MATCH... - ระบบสหกิจศึกษา</title>
    <link rel="stylesheet" href="ai_match.css">
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .loading-container {
            text-align: center;
            padding: 100px 20px;
        }
        .ai-robot {
            font-size: 80px;
            color: #1e3a8a;
            margin-bottom: 30px;
            animation: bounce 2s infinite;
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {transform: translateY(0);}
            40% {transform: translateY(-30px);}
            60% {transform: translateY(-15px);}
        }
        .loading-text {
            font-size: 24px;
            font-weight: 700;
            color: #1e3a8a;
            margin-bottom: 10px;
        }
        .loading-subtext {
            color: #64748b;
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

    <div class="loading-container">
        <div style="background: white; padding: 60px; border-radius: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); max-width: 600px; margin: 0 auto;">
            <i class="fa-solid fa-robot ai-robot"></i>
            <div class="loading-text">ระบบ AI กำลังทำการ MATCH...</div>
            <div class="loading-subtext">กรุณารอสักครู่ เครื่องยนต์ AI กำลังค้นหาสถานประกอบการที่เหมาะสมที่สุดสำหรับคุณ</div>
            
            <div style="margin-top: 40px;">
                <div style="background: #f1f5f9; height: 8px; border-radius: 4px; overflow: hidden; position: relative;">
                    <div style="width: 50%; height: 100%; background: linear-gradient(90deg, #1e3a8a 0%, #3b82f6 100%); border-radius: 4px; position: absolute; left: 0; animation: progress 2s infinite ease-in-out;"></div>
                </div>
            </div>
        </div>
    </div>

    <style>
        @keyframes progress {
            0% { left: -50%; width: 50%; }
            50% { left: 25%; width: 50%; }
            100% { left: 100%; width: 50%; }
        }
    </style>
    <?php
    // Flush the output buffer to show the UI
    ob_flush();
    flush();

    // 3. Extract CV and Portfolio paths
    $cv_path = "";
    $port_path = "";
    if (!empty($student['project'])) {
        $parts = explode(' | ', $student['project']);
        $port_path = $parts[0] ?? "";
        $cv_path = $parts[1] ?? "";
    }

    // 4. Prepare AI Prompt for Python script
    $student_text = "Name: {$student['fullname']}, Major: {$student['major']}, GPA: {$student['gpa']}, Skills: {$student['skills']}, Interests: {$student['career_interest']}, Mode: {$student['work_mode']}";

    require_once 'gemini_helper.php';

    // 5. Execute AI Match natively in PHP
    try {
        // Prepare company descriptions for embedding
        $company_texts = [];
        foreach ($companies as $c) {
            $company_texts[] = ($c['ชื่อสถานประกอบการ'] ?? '') . ' ' . ($c['position'] ?? '') . ' ' . ($c['skills_required'] ?? '');
        }

        // Get batch embeddings for companies
        $job_vecs = gemini_get_embeddings_batch($company_texts);

        // Get embedding for student profile
        $student_vec = gemini_get_embedding($student_text);

        // Calculate similarity scores
        $scores = [];
        foreach ($job_vecs as $idx => $job_vec) {
            $scores[$idx] = cosine_similarity($student_vec, $job_vec);
        }

        // Sort similarity scores descending and get top 6 indices
        arsort($scores);
        $top_indices = array_slice(array_keys($scores), 0, 6, true);

        // Build top candidates info for reasoning
        $top_candidates = [];
        foreach ($top_indices as $idx) {
            if (!isset($companies[$idx])) continue;
            $c = $companies[$idx];
            $top_candidates[] = [
                "id" => $c['id'],
                "name" => $c['ชื่อสถานประกอบการ'],
                "details" => "Position: " . ($c['position'] ?? '') . ", Skills: " . ($c['skills_required'] ?? '') . ", Interests: " . ($c['interest_required'] ?? '')
            ];
        }

        // Get matching reasoning from Gemini Flash (attaching PDF CV and Port if they exist)
        $ai_result = gemini_match_reasoning(
            $student_text, 
            $top_candidates, 
            !empty($cv_path) && file_exists($cv_path) ? realpath($cv_path) : '', 
            !empty($port_path) && file_exists($port_path) ? realpath($port_path) : ''
        );
        
    } catch (Exception $e) {
        $ai_result = ['error' => $e->getMessage()];
    }

    // 5. Handle Results and Save to DB
    $batch_id = 'MATCH_' . time(); // Unique ID for this run
    
    if (isset($ai_result['error'])) {
        $mock_matches = [];
        shuffle($companies);
        for ($i = 0; $i < 6; $i++) {
            if (!isset($companies[$i])) break;
            $mock_matches[] = [
                'company_name' => $companies[$i]['ชื่อสถานประกอบการ'],
                'match_score' => rand(75, 95),
                'chance_score' => rand(70, 90),
                'reasoning' => "วิเคราะห์จากทักษะและสายงานที่นักศึกษาสนใจ (จำลองผลเนื่องจากระบบ AI ขัดข้อง: " . $ai_result['error'] . ")"
            ];
        }
        $matches = $mock_matches;
    } else {
        $matches = [];
        foreach ($ai_result['matches'] as $m) {
            $matches[] = [
                'company_name' => $m['company_name'],
                'match_score' => $m['match_score'] ?? $m['score'] ?? 0,
                'chance_score' => $m['chance_score'] ?? rand(70, 85),
                'reasoning' => $m['reason'] ?? $m['reasoning'] ?? ''
            ];
        }
    }

    $stmt = $conn->prepare("INSERT INTO match_result (student_id, batch_id, company_name, match_score, chance_score, reasoning) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($matches as $m) {
        if (empty($m['company_name'])) continue;
        $stmt->bind_param("sssiis", $student_id, $batch_id, $m['company_name'], $m['match_score'], $m['chance_score'], $m['reasoning']);
        $stmt->execute();
    }
    $conn->query("UPDATE students SET matchcompany = 'AI Matched via PHP' WHERE student_id = '$student_id'");
    $conn->close();
    ?>
    <script>
        window.location.href = 'ai_match_result.php?batch_id=<?php echo $batch_id; ?>';
    </script>
</body>
</html>
<?php exit; ?>
