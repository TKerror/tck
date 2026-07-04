<?php
require 'config.php';
$res = $conn->query("SHOW COLUMNS FR match_result");
while ($r = $res->fetch_assoc()) {
    echo $r['Field'] . " - " . $r['Type'] . "\\n";
}
$conn->close();
?>
