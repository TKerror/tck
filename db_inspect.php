<?php
$c = new mysqli('localhost', 'root', '', 'coop_db');
$r = $c->query("SELECT student_id, fullname, app_status FROM students");
while($row = $r->fetch_assoc()) {
    echo json_encode($row) . "\n";
}
?>
