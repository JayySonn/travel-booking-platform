<?php
/**
 * chat_ai.php — Điểm vào (front controller). Chỉ nạp đường dẫn rồi giao cho Controller; không đặt logic ở đây.
 * Controller: app/Controllers/Api/ChatAiController.php
 */
require __DIR__ . '/app/paths.php';
require CONTROLLER_PATH . '/Api/ChatAiController.php';
