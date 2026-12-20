<?php
/**
 * api_site.php — Điểm vào (front controller). Chỉ nạp đường dẫn rồi giao cho Controller; không đặt logic ở đây.
 * Controller: app/Controllers/Api/ApiSiteController.php
 */
require __DIR__ . '/app/paths.php';
require CONTROLLER_PATH . '/Api/ApiSiteController.php';
