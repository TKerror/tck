<?php
$c = new mysqli('localhost', 'root', '', 'coop_db');
$c->query("DELETE FROM students WHERE student_id = '0'");
$c->query("DELETE FROM students WHERE student_id = '4'"); // Removing another empty test record
echo "Cleanup done\n";
?>
