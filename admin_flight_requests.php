<?php
/**
 * admin_flight_requests.php — Điểm vào (front controller). Chỉ nạp đường dẫn rồi giao cho Controller; không đặt logic ở đây.
 * Controller: app/Controllers/Admin/FlightRequestsController.php
 */
require __DIR__ . '/app/paths.php';
require CONTROLLER_PATH . '/Admin/FlightRequestsController.php';
