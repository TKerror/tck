<?php
require 'config.php';

$res = $conn->query("SELECT id, file_name FROM documents WHERE doc_type IS NULL OR doc_type = ''");
while ($r = $res->fetch_assoc()) {
    $fn = strtolower($r['file_name']);
    $doc_type = '';
    
    if (strpos($fn, 'coop') !== false) $doc_type = 'doc1';
    elseif (strpos($fn, 'transcript') !== false) $doc_type = 'doc2';
    elseif (strpos($fn, 'cv') !== false) $doc_type = 'doc3';
    elseif (strpos($fn, 'digital') !== false || strpos($fn, 'digitaltest') !== false) $doc_type = 'doc4';
    elseif (strpos($fn, 'idcard') !== false) $doc_type = 'doc5';
    elseif (strpos($fn, 'house') !== false) $doc_type = 'doc6';
    elseif (strpos($fn, 'studentcard') !== false) $doc_type = 'doc7';
    elseif (strpos($fn, 'english') !== false) $doc_type = 'doc8';
    
    if ($doc_type !== '') {
        $conn->query("UPDATE documents SET doc_type = '$doc_type' WHERE id = {$r['id']}");
        echo "Updated id {$r['id']} with $doc_type\\n";
    }
}
$conn->close();
?>
