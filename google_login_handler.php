<?php
/**
 * google_login_handler.php — Điểm vào (front controller). Chỉ nạp đường dẫn rồi giao cho Controller; không đặt logic ở đây.
 * Controller: app/Controllers/Site/GoogleLoginHandlerController.php
 */
require __DIR__ . '/app/paths.php';
require CONTROLLER_PATH . '/Site/GoogleLoginHandlerController.php';
