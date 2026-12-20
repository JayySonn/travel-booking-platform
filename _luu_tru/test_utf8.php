<?php 
require_once __DIR__ . '/includes/session_boot.php'; 
include 'db.php'; 
include 'navbar.php';

// Fetch unique departure locations
$sql_dep = "SELECT DISTINCT noi_khoi_hanh FROM Tours WHERE noi_khoi_hanh IS NOT NULL AND noi_khoi_hanh != '' ORDER BY noi_khoi_hanh ASC";
$res_dep = mysqli_query($conn, $sql_dep);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Danh sách tour - MIỀN TÂY Travel</title>