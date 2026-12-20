<?php
/**
 * app/paths.php — Hằng số đường dẫn dùng chung cho toàn bộ ứng dụng.
 * Mọi tệp trong app/ dùng các hằng này thay cho __DIR__ tương đối, nên di chuyển tệp không làm gãy include.
 * Các tệp điểm vào ở thư mục gốc (index.php, detail.php, ...) chỉ nạp tệp này rồi giao cho Controller.
 */
if (!defined('BASE_PATH')) {
    define('BASE_PATH', str_replace('\\', '/', dirname(__DIR__)));            // thư mục gốc website
    define('APP_PATH', BASE_PATH . '/app');
    define('CONTROLLER_PATH', APP_PATH . '/Controllers');
    define('VIEW_PATH', APP_PATH . '/Views');
}
