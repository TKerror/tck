<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isset($_FILES['cv_file'])) {
    echo json_encode(['error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['cv_file'];
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);

if (strtolower($ext) !== 'pdf') {
    echo json_encode(['error' => 'Support only PDF files']);
    exit;
}

// Save temporary
$temp_dir = 'uploads/temp/';
if (!is_dir($temp_dir)) {
    mkdir($temp_dir, 0777, true);
}

$temp_path = $temp_dir . time() . '_' . basename($file['name']);
if (move_uploaded_file($file['tmp_name'], $temp_path)) {
    // Call Python
    $cmd = "set PYTHONIOENCODING=utf-8 && python cv_scanner.py \"" . addslashes(realpath($temp_path)) . "\" 2>&1";
    $output = shell_exec($cmd);
    
    // Clean up temp file
    // unlink($temp_path); 

    // Extract JSON from output
    $start = strpos($output, '{');
    $end = strrpos($output, '}');
    
    if ($start !== false && $end !== false) {
        $json_content = substr($output, $start, $end - $start + 1);
        echo $json_content;
    } else {
        echo json_encode(['error' => 'AI parsing failed: ' . $output]);
    }
} else {
    echo json_encode(['error' => 'Failed to save temporary file']);
}
