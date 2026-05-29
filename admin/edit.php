<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
header("Location: kolaborasi.php" . ($id ? "?edit=$id" : ""));
exit;
