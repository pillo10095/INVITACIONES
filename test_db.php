<?php
require_once 'config/db.php';
$pdo = db();
echo 'DB OK: ' . $pdo->query('SELECT 1')->fetchColumn();