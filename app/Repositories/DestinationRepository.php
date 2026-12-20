<?php
/**
 * app/Repositories/DestinationRepository.php — TẦNG DỮ LIỆU — ảnh nền điểm đến.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/**
 * Ảnh nền dùng cho các đầu trang (đăng nhập quản trị, Đơn của tôi): chọn ảnh điểm đến CÓ ĐỘ PHÂN GIẢI CAO NHẤT trong các ảnh
 * đang dùng trên website (ảnh nhỏ phóng to sẽ bị mờ). Kết quả nhớ 1 ngày (lỗi mạng thì nhớ 1 giờ) trong thư mục tạm.
 * @return string URL ảnh đã lọc ký tự an toàn để đặt trong CSS url('...'); chuỗi rỗng nếu không có.
 */
function anh_nen_diem_den(): string
{
    $cache = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mtt_login_nen.json';
    $c = is_file($cache) ? json_decode((string)@file_get_contents($cache), true) : null;
    if (is_array($c) && (int)($c['het_han'] ?? 0) > time()) {
        $url = (string)($c['url'] ?? '');
    } else {
        $ds = [];
        try {
            $ds = pdo()->query("SELECT anh_dai_dien FROM diem_den WHERE trang_thai = 1 AND anh_dai_dien <> '' ORDER BY thu_tu ASC, ma_diem_den ASC LIMIT 8")->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) { /* chỉ là hình trang trí */ }
        $url = ''; $rong_max = 0; $do_duoc = false;
        stream_context_set_default(['http' => ['timeout' => 2], 'ssl' => ['verify_peer' => true]]);
        foreach ($ds as $u) {
            $u = trim((string)$u);
            $kt = anh_la_noi_bo($u) ? @getimagesize(anh_thu_muc_goc() . '/' . $u) : @getimagesize($u);   // ảnh nội bộ đọc thẳng từ đĩa
            if ($kt) { $do_duoc = true; if ($kt[0] > $rong_max) { $rong_max = $kt[0]; $url = $u; } }
        }
        if ($url === '' && $ds) { $url = trim((string)$ds[0]); }   // không đo được kích thước: dùng ảnh đầu tiên
        @file_put_contents($cache, json_encode(['url' => $url, 'het_han' => time() + ($do_duoc ? 86400 : 3600)]));
    }
    // Chỉ nhận đường dẫn không chứa ký tự có thể thoát khỏi url('...') trong CSS
    if ($url !== '' && !preg_match('~^(https?://|[A-Za-z0-9_][A-Za-z0-9_/.-]*$)[A-Za-z0-9:/._%?=&@+,;!$*-]*$~', $url)) { return ''; }
    return $url;
}
