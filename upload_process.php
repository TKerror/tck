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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['uploaded_file'])) {
    $student_id = $_SESSION['username'];
    $student_name = $_SESSION['user_name'] ?? 'Student';
    $doc_type = $_POST['doc_type'];
    
    $file = $_FILES['uploaded_file'];
    $fileName = time() . '_' . basename($file['name']);
    $uploadDir = 'uploads/documents/';
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $targetFilePath = $uploadDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {
        // Check if record already exists for this student and doc_type
        $stmt = $conn->prepare("SELECT id FROM documents WHERE student_id = ? AND doc_type = ?");
        $stmt->bind_param("ss", $student_id, $doc_type);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            // Update
            $update_stmt = $conn->prepare("UPDATE documents SET file_name = ?, status = 'รอตรวจ', comment = '' WHERE student_id = ? AND doc_type = ?");
            $update_stmt->bind_param("sss", $fileName, $student_id, $doc_type);
            $update_stmt->execute();
        } else {
            // Insert
            $insert_stmt = $conn->prepare("INSERT INTO documents (student_id, student_name, doc_type, file_name, status) VALUES (?, ?, ?, ?, 'รอตรวจ')");
            $insert_stmt->bind_param("ssss", $student_id, $student_name, $doc_type, $fileName);
            $insert_stmt->execute();
        }
        
        // Removed AUTO-SUBMIT logic as per user request. 
        // User will now manually submit from submit_docs.php.
        
        // Redirect handler
        $redirect_to = "submit_docs.php?upload_success=1";
        if (isset($_POST['redirect_to']) && !empty($_POST['redirect_to'])) {
            $redirect_to = $_POST['redirect_to'] . "?upload_success=1";
        }
        header("Location: " . $redirect_to);
    } else {
        echo "Sorry, there was an error uploading your file.";
    }
} else {
    header("Location: submit_docs.php");
}

$conn->close();
?>
