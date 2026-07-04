<?php
$student_text = "Name: Test, Major: SE, GPA: 3.50, Skills: Python, PHP, JS, Interests: Web Dev, Mode: Office";
$cmd_args = " \"" . addslashes($student_text) . "\"";
$command = "set PYTHONIOENCODING=utf-8 && python ai_match.py" . $cmd_args . " 2>&1";
$output = shell_exec($command);

echo "RAW OUTPUT:\\n$output\\n\\n";

$start = strpos($output, '{');
$end = strrpos($output, '}');
if ($start !== false && $end !== false) {
    if (function_exists('mb_substr')) {
        $json_content = substr($output, $start, $end - $start + 1);
        echo "EXTRACTED JSON:\\n$json_content\\n\\n";
        $ai_result = json_decode($json_content, true);
        if ($ai_result === null) {
            echo "JSON DECODE ERROR: " . json_last_error_msg() . "\\n";
        } else {
            echo "JSON PARSED SUCCESSFULLY:\\n";
            print_r($ai_result);
        }
    }
} else {
    echo "NO JSON CURLY BRACES FOUND.\\n";
}
?>
