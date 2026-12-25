<?php
require_once __DIR__ . '/conn/db.php';
$res = mysqli_query($conn, "DESCRIBE quotation");
while ($r = mysqli_fetch_assoc($res)) {
    echo $r['Field'] . "\t" . $r['Type'] . "\t" . $r['Null'] . "\t" . $r['Default'] . "\n";
}
