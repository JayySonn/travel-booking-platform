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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">