<?php
/**
 * admin_dashboard.php — Điểm vào (front controller). Chỉ nạp đường dẫn rồi giao cho Controller; không đặt logic ở đây.
 * Controller: app/Controllers/Admin/DashboardController.php
 */
require __DIR__ . '/app/paths.php';
require CONTROLLER_PATH . '/Admin/DashboardController.php';
