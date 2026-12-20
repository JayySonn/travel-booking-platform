<?php
/**
 * admin_news.php — Điểm vào (front controller). Chỉ nạp đường dẫn rồi giao cho Controller; không đặt logic ở đây.
 * Controller: app/Controllers/Admin/NewsController.php
 */
require __DIR__ . '/app/paths.php';
require CONTROLLER_PATH . '/Admin/NewsController.php';
