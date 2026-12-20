<?php
require_once APP_PATH . '/Core/session_boot.php';
$to_admin = (isset($_GET['to']) && $_GET['to'] === 'admin');
session_destroy(); 
header('Location: ' . ($to_admin ? 'login_admin.php' : 'index.php')); 
exit();
?>
