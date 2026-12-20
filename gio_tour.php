<?php
/**
 * gio_tour.php — Điểm vào (front controller). Chỉ nạp đường dẫn rồi giao cho Controller; không đặt logic ở đây.
 * Controller: app/Controllers/Site/GioTourController.php
 */
require __DIR__ . '/app/paths.php';
require CONTROLLER_PATH . '/Site/GioTourController.php';
