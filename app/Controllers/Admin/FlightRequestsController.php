<?php
/*
 * admin_flight_requests.php - Yêu cầu tư vấn / báo giá vé máy bay (admin).
 * Website CHƯA kết nối hãng bay hay hệ thống đặt vé: đây chỉ là yêu cầu khách gửi từ trang flights.php.
 * Nhân viên tự báo giá (EstimatedPrice) và tự xuất vé qua hãng/đại lý; hệ thống không phát hành vé.
 *   (mặc định) : danh sách + lọc + phân trang
 *   ?view=ID   : chi tiết + thao tác
 * Ghi dữ liệu: POST + CSRF + prepared statements (do = status | quote | payment | note | delete).
 */
include APP_PATH . '/bootstrap.php';
if (session_status() === PHP_SESSION_NONE) { require_once APP_PATH . '/Core/session_boot.php'; }
if (!isset($_SESSION['ma_quan_tri'])) {
    header('Location: login_admin.php');
    exit;
}

$SELF = 'admin_flight_requests.php';
$PER_PAGE = 10;
$FR_STATUS = [
    'Chờ thanh toán' => ['info', 'bi-credit-card'],
    'Chờ báo giá' => ['warning', 'bi-hourglass-split'],
    'Chờ xác nhận' => ['warning', 'bi-hourglass-split'],
    'Đã xác nhận' => ['primary', 'bi-check-circle'],
    'Đã xuất vé' => ['success', 'bi-ticket-perforated'],
    'Đã hủy' => ['danger', 'bi-x-circle'],
];
// Luồng chuyển trạng thái hợp lệ
$FR_FLOW = [
    'Chờ thanh toán' => ['Đã hủy'],
    'Chờ báo giá' => ['Đã xác nhận', 'Đã hủy'],
    'Chờ xác nhận' => ['Đã xác nhận', 'Đã hủy'],
    'Đã xác nhận' => ['Đã xuất vé', 'Đã hủy'],
    'Đã xuất vé' => [],
    'Đã hủy' => [],
];
$FR_PAY = [
    'Chưa thanh toán' => ['muted', 'bi-dash-circle'],
    'Chờ xác nhận thanh toán' => ['warning', 'bi-bank'],
    'Thanh toán không hợp lệ' => ['danger', 'bi-exclamation-triangle-fill'],
    'Đã thanh toán' => ['success', 'bi-cash-coin'],
    'Hoàn tiền' => ['info', 'bi-arrow-counterclockwise'],
];
$FR_TRIP = ['oneway' => 'Một chiều', 'roundtrip' => 'Khứ hồi'];
$FR_SEAT = ['ECONOMY' => 'Phổ thông', 'PREMIUM_ECONOMY' => 'Phổ thông đặc biệt', 'BUSINESS' => 'Thương gia'];

/* ───────── Hàm tiện ích ───────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($v): string { return number_format((float)$v, 0, ',', '.') . ' ₫'; }
function dmy($d): string { $t = $d ? strtotime((string)$d) : false; return $t ? date('d/m/Y', $t) : '—'; }
function dmyhi($d): string { $t = $d ? strtotime((string)$d) : false; return $t ? date('d/m/Y H:i', $t) : '—'; }
function valid_date($s): bool { $d = DateTime::createFromFormat('Y-m-d', (string)$s); return $d && $d->format('Y-m-d') === $s; }
function like_escape(string $s): string { return '%' . addcslashes($s, '%_\\') . '%'; }

function q_exec(mysqli $c, string $sql, string $types = '', array $params = []): mysqli_stmt
{
    $st = mysqli_prepare($c, $sql);
    if ($types !== '') { mysqli_stmt_bind_param($st, $types, ...$params); }
    mysqli_stmt_execute($st);
    return $st;
}
function q_all(mysqli $c, string $sql, string $types = '', array $params = []): array
{
    $st = q_exec($c, $sql, $types, $params);
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($st), MYSQLI_ASSOC);
    mysqli_stmt_close($st);
    return $rows;
}
function q_row(mysqli $c, string $sql, string $types = '', array $params = []): ?array
{
    $rows = q_all($c, $sql, $types, $params);
    return $rows[0] ?? null;
}
function q_val(mysqli $c, string $sql, string $types = '', array $params = [])
{
    $r = q_row($c, $sql, $types, $params);
    return $r ? array_values($r)[0] : null;
}

/** Giữ lại các tham số lọc hợp lệ. */
function list_params(array $src, array $STATUSES, array $TRIPS): array
{
    $p = [];
    foreach (['q', 'status', 'trip', 'from', 'to'] as $k) {
        if (isset($src[$k]) && is_string($src[$k]) && trim($src[$k]) !== '') { $p[$k] = trim($src[$k]); }
    }
    if (isset($p['status']) && !isset($STATUSES[$p['status']])) { unset($p['status']); }
    if (isset($p['trip']) && !isset($TRIPS[$p['trip']])) { unset($p['trip']); }
    foreach (['from', 'to'] as $k) { if (isset($p[$k]) && !valid_date($p[$k])) { unset($p[$k]); } }
    if (isset($p['from'], $p['to']) && $p['from'] > $p['to']) { [$p['from'], $p['to']] = [$p['to'], $p['from']]; }
    return $p;
}
function list_url(string $self, array $params, int $page = 1): string
{
    if ($page > 1) { $params['page'] = $page; }
    return $self . ($params ? '?' . http_build_query($params) : '');
}

/* ───────── Xử lý POST (trước khi xuất HTML) ───────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = (string)($_POST['do'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $back = [];
    if (!empty($_POST['back']) && is_string($_POST['back'])) { parse_str($_POST['back'], $b); $back = list_params(is_array($b) ? $b : [], $FR_STATUS, $FR_TRIP); }
    $back_page = isset($_POST['back_page']) ? max(1, (int)$_POST['back_page']) : 1;
    $list_dest = list_url($SELF, $back, $back_page);
    $detail_dest = $SELF . '?view=' . $id;

    if (!csrf_check($_POST['csrf_token'] ?? null)) {
        flash_set('danger', 'Yêu cầu không hợp lệ hoặc phiên làm việc đã hết hạn. Vui lòng thử lại.');
        header('Location: ' . $SELF);
        exit;
    }

    // ── Bảng giá vé: giá 1 chiều theo chặng + hạng ghế, áp dụng cho mọi ngày bay. Chặng có giá thì khách đặt vé và thanh toán trực tuyến ──
    if (strpos($do, 'fare_') === 0) {
        $tab_dest = $SELF . '?tab=bang_gia';
        $fid = (int)($_POST['fid'] ?? 0);
        try {
            if ($do === 'fare_delete' || $do === 'fare_toggle') {
                $r = $fid > 0 ? q_row($conn, 'SELECT san_bay_di, san_bay_den, hang_ghe, trang_thai FROM gia_ve_may_bay WHERE ma_gia = ?', 'i', [$fid]) : null;
                if (!$r) {
                    flash_set('danger', 'Không tìm thấy dòng giá.');
                } elseif ($do === 'fare_delete') {
                    q_exec($conn, 'DELETE FROM gia_ve_may_bay WHERE ma_gia = ?', 'i', [$fid]);
                    ghi_nhat_ky('xoa_gia_ve', 'gia_ve_may_bay', $fid, $r, null);
                    flash_set('success', 'Đã xóa giá ' . $r['san_bay_di'] . ' → ' . $r['san_bay_den'] . ' (' . ($FR_SEAT[$r['hang_ghe']] ?? $r['hang_ghe']) . '). Chặng này quay về chế độ gửi yêu cầu báo giá.');
                } else {
                    $moi = ($r['trang_thai'] === 'Active') ? 'Inactive' : 'Active';
                    q_exec($conn, 'UPDATE gia_ve_may_bay SET trang_thai = ? WHERE ma_gia = ?', 'si', [$moi, $fid]);
                    ghi_nhat_ky($moi === 'Active' ? 'bat_gia_ve' : 'tat_gia_ve', 'gia_ve_may_bay', $fid, ['trang_thai' => $r['trang_thai']], ['trang_thai' => $moi]);
                    flash_set('success', ($moi === 'Active' ? 'Đã bật' : 'Đã tắt') . ' giá ' . $r['san_bay_di'] . ' → ' . $r['san_bay_den'] . ' (' . ($FR_SEAT[$r['hang_ghe']] ?? $r['hang_ghe']) . ').');
                }
                header('Location: ' . $tab_dest); exit;
            }
            if ($do === 'fare_save') {
                $v_di = strtoupper(trim((string)($_POST['san_bay_di'] ?? '')));
                $v_den = strtoupper(trim((string)($_POST['san_bay_den'] ?? '')));
                $v_hang = (string)($_POST['hang_ghe'] ?? '');
                $v_gia_raw = preg_replace('/[\s.,₫đ]/u', '', trim((string)($_POST['gia_nguoi_lon'] ?? '')));
                $v_te = trim((string)($_POST['phan_tram_tre_em'] ?? ''));
                $v_eb = trim((string)($_POST['phan_tram_em_be'] ?? ''));
                $v_hien = (($_POST['trang_thai'] ?? '1') === '1') ? 'Active' : 'Inactive';
                $v_nguoc = !empty($_POST['nguoc']);
                $loi = [];
                $ok_sb = array_column(q_all($conn, "SELECT ma_san_bay FROM san_bay WHERE trang_thai = 'Active'"), 'ma_san_bay');
                if (!in_array($v_di, $ok_sb, true)) { $loi[] = 'Sân bay đi không hợp lệ.'; }
                if (!in_array($v_den, $ok_sb, true)) { $loi[] = 'Sân bay đến không hợp lệ.'; }
                if ($v_di !== '' && $v_di === $v_den) { $loi[] = 'Sân bay đến phải khác sân bay đi.'; }
                if (!isset($FR_SEAT[$v_hang])) { $loi[] = 'Hạng ghế không hợp lệ.'; }
                if (!preg_match('/^\d{1,12}$/', $v_gia_raw) || (int)$v_gia_raw < 10000 || (int)$v_gia_raw > 100000000) { $loi[] = 'Giá người lớn phải là số nguyên từ 10.000 đến 100.000.000 (VNĐ).'; }
                if (!preg_match('/^\d{1,3}$/', $v_te) || (int)$v_te > 100) { $loi[] = 'Giá trẻ em là phần trăm từ 0 đến 100.'; }
                if (!preg_match('/^\d{1,3}$/', $v_eb) || (int)$v_eb > 100) { $loi[] = 'Giá em bé là phần trăm từ 0 đến 100.'; }
                if ($loi) {
                    $_SESSION['fare_old'] = ['san_bay_di' => $v_di, 'san_bay_den' => $v_den, 'hang_ghe' => $v_hang, 'gia_nguoi_lon' => (string)($_POST['gia_nguoi_lon'] ?? ''), 'phan_tram_tre_em' => $v_te, 'phan_tram_em_be' => $v_eb, 'trang_thai' => $v_hien === 'Active' ? '1' : '0', 'loi' => $loi];
                    header('Location: ' . $tab_dest . ($fid > 0 ? '&edit=' . $fid : '&add=1')); exit;
                }
                $gia = (float)$v_gia_raw;
                if ($fid > 0) {
                    $cu = q_row($conn, 'SELECT san_bay_di, san_bay_den, hang_ghe, gia_nguoi_lon, trang_thai FROM gia_ve_may_bay WHERE ma_gia = ?', 'i', [$fid]);
                    if (!$cu) { flash_set('danger', 'Không tìm thấy dòng giá cần sửa.'); header('Location: ' . $tab_dest); exit; }
                    q_exec($conn, 'UPDATE gia_ve_may_bay SET san_bay_di = ?, san_bay_den = ?, hang_ghe = ?, gia_nguoi_lon = ?, phan_tram_tre_em = ?, phan_tram_em_be = ?, trang_thai = ? WHERE ma_gia = ?',
                        'sssdiisi', [$v_di, $v_den, $v_hang, $gia, (int)$v_te, (int)$v_eb, $v_hien, $fid]);
                    ghi_nhat_ky('sua_gia_ve', 'gia_ve_may_bay', $fid, $cu, ['san_bay_di' => $v_di, 'san_bay_den' => $v_den, 'hang_ghe' => $v_hang, 'gia_nguoi_lon' => (int)$gia, 'trang_thai' => $v_hien]);
                    flash_set('success', 'Đã lưu giá ' . $v_di . ' → ' . $v_den . ' (' . $FR_SEAT[$v_hang] . ').');
                } else {
                    $st = q_exec($conn, 'INSERT INTO gia_ve_may_bay (san_bay_di, san_bay_den, hang_ghe, gia_nguoi_lon, phan_tram_tre_em, phan_tram_em_be, trang_thai) VALUES (?,?,?,?,?,?,?)',
                        'sssdiis', [$v_di, $v_den, $v_hang, $gia, (int)$v_te, (int)$v_eb, $v_hien]);
                    ghi_nhat_ky('them_gia_ve', 'gia_ve_may_bay', (int)mysqli_stmt_insert_id($st), null, ['san_bay_di' => $v_di, 'san_bay_den' => $v_den, 'hang_ghe' => $v_hang, 'gia_nguoi_lon' => (int)$gia]);
                    flash_set('success', 'Đã thêm giá ' . $v_di . ' → ' . $v_den . ' (' . $FR_SEAT[$v_hang] . ').');
                }
                if ($v_nguoc) {
                    // Chiều ngược lại: thêm mới hoặc cập nhật cùng mức giá
                    q_exec($conn, 'INSERT INTO gia_ve_may_bay (san_bay_di, san_bay_den, hang_ghe, gia_nguoi_lon, phan_tram_tre_em, phan_tram_em_be, trang_thai) VALUES (?,?,?,?,?,?,?)
                                   ON DUPLICATE KEY UPDATE gia_nguoi_lon = VALUES(gia_nguoi_lon), phan_tram_tre_em = VALUES(phan_tram_tre_em), phan_tram_em_be = VALUES(phan_tram_em_be), trang_thai = VALUES(trang_thai)',
                        'sssdiis', [$v_den, $v_di, $v_hang, $gia, (int)$v_te, (int)$v_eb, $v_hien]);
                }
                header('Location: ' . $tab_dest); exit;
            }
        } catch (mysqli_sql_exception $e) {
            if ((int)$e->getCode() === 1062) {
                flash_set('danger', 'Chặng và hạng ghế này đã có giá. Hãy sửa dòng có sẵn thay vì thêm mới.');
            } else {
                error_log('admin_flight_requests.php (bang gia): ' . $e->getMessage());
                flash_set('danger', 'Không thể lưu bảng giá do lỗi hệ thống. Vui lòng thử lại sau.');
            }
            header('Location: ' . $tab_dest); exit;
        }
        flash_set('danger', 'Thao tác không hợp lệ.');
        header('Location: ' . $tab_dest); exit;
    }
    // ── Quản lý "Chặng bay nổi bật" (hiện ở trang flights.php). Giá do nhân viên nhập tay, chỉ để tham khảo ──
    if (strpos($do, 'route_') === 0) {
        $tab_dest = $SELF . '?tab=chang_bay';
        $rid = (int)($_POST['rid'] ?? 0);
        try {
            if ($do === 'route_delete' || $do === 'route_toggle') {
                $r = $rid > 0 ? q_row($conn, 'SELECT san_bay_di, san_bay_den, trang_thai FROM chang_bay_noi_bat WHERE ma_chang_bay = ?', 'i', [$rid]) : null;
                if (!$r) {
                    flash_set('danger', 'Không tìm thấy chặng bay.');
                } elseif ($do === 'route_delete') {
                    q_exec($conn, 'DELETE FROM chang_bay_noi_bat WHERE ma_chang_bay = ?', 'i', [$rid]);
                    ghi_nhat_ky('xoa_chang_bay', 'chang_bay_noi_bat', $rid, $r, null);
                    flash_set('success', 'Đã xóa chặng ' . $r['san_bay_di'] . ' → ' . $r['san_bay_den'] . '.');
                } else {
                    $moi = ($r['trang_thai'] === 'Active') ? 'Inactive' : 'Active';
                    q_exec($conn, 'UPDATE chang_bay_noi_bat SET trang_thai = ? WHERE ma_chang_bay = ?', 'si', [$moi, $rid]);
                    ghi_nhat_ky($moi === 'Active' ? 'hien_chang_bay' : 'an_chang_bay', 'chang_bay_noi_bat', $rid, ['trang_thai' => $r['trang_thai']], ['trang_thai' => $moi]);
                    flash_set('success', ($moi === 'Active' ? 'Đã hiện' : 'Đã ẩn') . ' chặng ' . $r['san_bay_di'] . ' → ' . $r['san_bay_den'] . ' trên trang Vé máy bay.');
                }
                header('Location: ' . $tab_dest); exit;
            }
            if ($do === 'route_save') {
                $v_di = strtoupper(trim((string)($_POST['san_bay_di'] ?? '')));
                $v_den = strtoupper(trim((string)($_POST['san_bay_den'] ?? '')));
                $v_ngay = trim((string)($_POST['ngay_di'] ?? ''));
                $v_gia_raw = preg_replace('/[\s.,₫đ]/u', '', trim((string)($_POST['gia_tu'] ?? '')));
                $v_nhan = trim((string)($_POST['nhan'] ?? ''));
                $v_anh = trim((string)($_POST['anh'] ?? ''));
                $v_tt = trim((string)($_POST['thu_tu'] ?? '0'));
                $v_hien = (($_POST['trang_thai'] ?? '1') === '1') ? 'Active' : 'Inactive';
                $loi = [];
                $ok_sb = array_column(q_all($conn, "SELECT ma_san_bay FROM san_bay WHERE trang_thai = 'Active'"), 'ma_san_bay');
                if (!in_array($v_di, $ok_sb, true)) { $loi[] = 'Sân bay đi không hợp lệ.'; }
                if (!in_array($v_den, $ok_sb, true)) { $loi[] = 'Sân bay đến không hợp lệ.'; }
                if ($v_di !== '' && $v_di === $v_den) { $loi[] = 'Sân bay đến phải khác sân bay đi.'; }
                if (!valid_date($v_ngay)) { $loi[] = 'Ngày đi không hợp lệ.'; }
                elseif ($v_ngay < date('Y-m-d')) { $loi[] = 'Ngày đi không được ở quá khứ.'; }
                if (!preg_match('/^\d{1,12}$/', $v_gia_raw) || (int)$v_gia_raw < 10000 || (int)$v_gia_raw > 100000000) { $loi[] = 'Giá từ phải là số nguyên từ 10.000 đến 100.000.000 (VNĐ).'; }
                if (mb_strlen($v_nhan) > 60) { $loi[] = 'Nhãn tối đa 60 ký tự.'; }
                if ($v_anh !== '' && !anh_url_hop_le($v_anh)) { $loi[] = 'Link ảnh phải là URL http:// hoặc https:// hợp lệ (tối đa 500 ký tự), hoặc đường dẫn ảnh trong thư mục image/.'; }
                if (!preg_match('/^\d{1,3}$/', $v_tt)) { $loi[] = 'Thứ tự là số nguyên từ 0 đến 999.'; }
                if ($loi) {
                    $_SESSION['route_old'] = ['san_bay_di' => $v_di, 'san_bay_den' => $v_den, 'ngay_di' => $v_ngay, 'gia_tu' => (string)($_POST['gia_tu'] ?? ''), 'nhan' => $v_nhan, 'anh' => $v_anh, 'thu_tu' => $v_tt, 'trang_thai' => $v_hien === 'Active' ? '1' : '0', 'loi' => $loi];
                    header('Location: ' . $tab_dest . ($rid > 0 ? '&edit=' . $rid : '&add=1')); exit;
                }
                $v_anh_db = $v_anh !== '' ? anh_noi_bo_hoa($v_anh, 'chang-bay') : null;   // dán link ngoài thì tự tải về thư mục image/
                $v_nhan_db = $v_nhan !== '' ? $v_nhan : null;
                if ($rid > 0) {
                    $cu = q_row($conn, 'SELECT san_bay_di, san_bay_den, ngay_di, gia_tu, trang_thai FROM chang_bay_noi_bat WHERE ma_chang_bay = ?', 'i', [$rid]);
                    if (!$cu) { flash_set('danger', 'Không tìm thấy chặng bay cần sửa.'); header('Location: ' . $tab_dest); exit; }
                    q_exec($conn, 'UPDATE chang_bay_noi_bat SET san_bay_di = ?, san_bay_den = ?, ngay_di = ?, gia_tu = ?, nhan = ?, anh = ?, thu_tu = ?, trang_thai = ? WHERE ma_chang_bay = ?',
                        'sssdssisi', [$v_di, $v_den, $v_ngay, (float)$v_gia_raw, $v_nhan_db, $v_anh_db, (int)$v_tt, $v_hien, $rid]);
                    ghi_nhat_ky('sua_chang_bay', 'chang_bay_noi_bat', $rid, $cu, ['san_bay_di' => $v_di, 'san_bay_den' => $v_den, 'ngay_di' => $v_ngay, 'gia_tu' => (int)$v_gia_raw, 'trang_thai' => $v_hien]);
                    flash_set('success', 'Đã lưu chặng ' . $v_di . ' → ' . $v_den . '.');
                } else {
                    $st = q_exec($conn, 'INSERT INTO chang_bay_noi_bat (san_bay_di, san_bay_den, ngay_di, gia_tu, nhan, anh, thu_tu, trang_thai) VALUES (?,?,?,?,?,?,?,?)',
                        'sssdssis', [$v_di, $v_den, $v_ngay, (float)$v_gia_raw, $v_nhan_db, $v_anh_db, (int)$v_tt, $v_hien]);
                    ghi_nhat_ky('them_chang_bay', 'chang_bay_noi_bat', (int)mysqli_stmt_insert_id($st), null, ['san_bay_di' => $v_di, 'san_bay_den' => $v_den, 'ngay_di' => $v_ngay, 'gia_tu' => (int)$v_gia_raw]);
                    flash_set('success', 'Đã thêm chặng ' . $v_di . ' → ' . $v_den . '.');
                }
                header('Location: ' . $tab_dest); exit;
            }
        } catch (mysqli_sql_exception $e) {
            error_log('admin_flight_requests.php (chang bay): ' . $e->getMessage());
            flash_set('danger', 'Không thể lưu chặng bay do lỗi hệ thống. Vui lòng thử lại sau.');
            header('Location: ' . $tab_dest); exit;
        }
        flash_set('danger', 'Thao tác không hợp lệ.');
        header('Location: ' . $tab_dest); exit;
    }

    try {
        $fb = $id > 0 ? q_row($conn, 'SELECT ma_don_ve_may_bay, ma_dat_cho, trang_thai, trang_thai_thanh_toan, tong_tien FROM don_ve_may_bay WHERE ma_don_ve_may_bay = ?', 'i', [$id]) : null;
        if (!$fb) {
            flash_set('danger', 'Không tìm thấy yêu cầu vé máy bay.');
            header('Location: ' . $list_dest); exit;
        }

        if ($do === 'status') {
            $to = (string)($_POST['to'] ?? '');
            $allowed = $FR_FLOW[$fb['trang_thai']] ?? [];
            if (!in_array($to, $allowed, true)) {
                flash_set('danger', 'Không thể chuyển yêu cầu ' . $fb['ma_dat_cho'] . ' từ “' . $fb['trang_thai'] . '” sang “' . $to . '”.' . (!$allowed ? ' Yêu cầu này đã ở trạng thái cuối.' : ''));
            } elseif ($to === 'Đã xuất vé' && (float)($fb['tong_tien'] ?? 0) > 0 && $fb['trang_thai_thanh_toan'] !== 'Đã thanh toán') {
                flash_set('danger', 'Chỉ xuất vé khi đơn đã thu tiền. Hãy xác nhận đã thu tiền trước.');
            } elseif ($to === 'Đã hủy' && $fb['trang_thai_thanh_toan'] === 'Đã thanh toán') {
                // Đơn đã thu tiền: hủy phải kèm quyết định hoàn tiền + email cho khách nên chuyển sang trang "Hủy đơn & hoàn tiền"
                flash_set('warning', 'Yêu cầu ' . $fb['ma_dat_cho'] . ' đã thanh toán nên cần hủy kèm hoàn tiền. Hãy xử lý ở trang này.');
                header('Location: admin_hoan_tien.php?loai=ve&don=' . $id); exit;
            } elseif ($to === 'Đã hủy') {
                // Hủy: đặt trạng thái và hủy giao dịch đang chờ (hàm dùng chung)
                if (huy_don_dich_vu('ve', $id, 'Quản trị hủy đơn')) {
                    flash_set('success', 'Đã hủy yêu cầu ' . $fb['ma_dat_cho'] . '.' . ($fb['trang_thai_thanh_toan'] === 'Đã thanh toán' ? ' Lưu ý: đơn này đã thanh toán, hệ thống không tự hoàn tiền; hãy hoàn tiền cho khách rồi bấm “Ghi nhận đã hoàn tiền”.' : ''));
                } else {
                    flash_set('warning', 'Yêu cầu ' . $fb['ma_dat_cho'] . ' vừa được người khác cập nhật. Vui lòng kiểm tra lại trạng thái.');
                }
            } else {
                $st = q_exec($conn, 'UPDATE don_ve_may_bay SET trang_thai = ? WHERE ma_don_ve_may_bay = ? AND trang_thai = ?', 'sis', [$to, $id, $fb['trang_thai']]);
                if (mysqli_stmt_affected_rows($st) === 1) {
                    flash_set('success', 'Đã chuyển yêu cầu ' . $fb['ma_dat_cho'] . ' sang “' . $to . '”.');
                } else {
                    flash_set('warning', 'Yêu cầu ' . $fb['ma_dat_cho'] . ' vừa được người khác cập nhật. Vui lòng kiểm tra lại trạng thái.');
                }
            }
            header('Location: ' . $detail_dest); exit;
        }

        if ($do === 'quote') {
            if (!in_array($fb['trang_thai'], ['Chờ báo giá', 'Đã xác nhận'], true)) {
                flash_set('danger', 'Chỉ nhập/sửa giá báo khi yêu cầu đang “Chờ báo giá” hoặc “Đã xác nhận”.');
                header('Location: ' . $detail_dest); exit;
            }
            if ($fb['trang_thai_thanh_toan'] === 'Đã thanh toán') {
                flash_set('danger', 'Yêu cầu ' . $fb['ma_dat_cho'] . ' đã thu tiền nên không sửa giá báo.');
                header('Location: ' . $detail_dest); exit;
            }
            $raw = trim((string)($_POST['price'] ?? ''));
            $raw = preg_replace('/[\s.,₫đ]/u', '', $raw);
            if ($raw !== '' && !preg_match('/^\d{1,12}$/', $raw)) {
                flash_set('danger', 'Giá báo phải là số nguyên không âm (VNĐ), tối đa 12 chữ số.');
                header('Location: ' . $detail_dest); exit;
            }
            // Giá báo cũng là số tiền khách phải trả (tong_tien); giao dịch đang chờ cũ không còn đúng số tiền nên hủy
            $gia_moi = ($raw === '') ? null : (float)$raw;
            q_exec($conn, "UPDATE don_ve_may_bay SET gia_du_kien = ?, tong_tien = ? WHERE ma_don_ve_may_bay = ? AND trang_thai_thanh_toan <> 'Đã thanh toán'", 'ddi', [$gia_moi, $gia_moi, $id]);
            q_exec($conn, "UPDATE thanh_toan SET trang_thai = 'Cancelled', ngay_cap_nhat = NOW() WHERE ma_don_ve_may_bay = ? AND trang_thai = 'Pending'", 'i', [$id]);
            flash_set('success', $gia_moi === null ? 'Đã xóa giá báo của yêu cầu ' . $fb['ma_dat_cho'] . '.' : 'Đã lưu giá báo ' . money($gia_moi) . ' cho yêu cầu ' . $fb['ma_dat_cho'] . '.');
            header('Location: ' . $detail_dest); exit;
        }

        if ($do === 'restore_collect') {
            // Đơn đã tự hủy vì quá hạn chờ xác nhận nhưng khách đã báo chuyển khoản: nhân viên tìm thấy tiền -> ghi nhận thu + khôi phục nếu còn chỗ
            $kq_kp = khoi_phuc_va_thu_tien('ve', $id, (int)$_SESSION['ma_quan_tri']);
            if ($kq_kp['ma'] === 'ok') {
                ghi_nhat_ky('thu_tien_khoi_phuc', 'don_ve', $id, null, ['so_tien' => $kq_kp['so_tien']]);
                flash_set('success', 'Đã ghi nhận thu ' . money($kq_kp['so_tien']) . ' và khôi phục đơn #' . $id . '.');
            } elseif ($kq_kp['ma'] === 'het_cho') {
                flash_set('warning', 'Đã ghi nhận thu ' . money($kq_kp['so_tien']) . ' nhưng đã hết chỗ nên chưa khôi phục được đơn #' . $id . '. Hãy liên hệ khách để xếp lại hoặc hoàn tiền.');
            } elseif ($kq_kp['ma'] === 'khong_hop_le') {
                flash_set('warning', 'Đơn #' . $id . ' không thuộc trường hợp tự hủy do quá hạn chờ xác nhận, hoặc đã được xử lý.');
            } else {
                flash_set('danger', 'Không khôi phục được do lỗi hệ thống. Đơn được giữ nguyên.');
            }
            header('Location: ' . $detail_dest); exit;
        }
        if ($do === 'payment') {
            $pay = (string)($_POST['payment'] ?? '');
            if (!isset($FR_PAY[$pay])) {
                flash_set('danger', 'Trạng thái thanh toán không hợp lệ.');
            } elseif ($pay === $fb['trang_thai_thanh_toan']) {
                flash_set('info', 'Trạng thái thanh toán không thay đổi.');
            } elseif ($pay === 'Đã thanh toán') {
                // Ghi sổ giao dịch + đặt đơn "Đã thanh toán" trong một transaction (hàm dùng chung với đơn tour / khách sạn)
                $kq = ghi_nhan_thu_tien('ve', $id, (int)$_SESSION['ma_quan_tri']);
                if ($kq['ma'] === 'ok') {
                    ghi_nhat_ky('thu_tien', 'don_ve_may_bay', $id, null, ['phuong_thuc' => $kq['phuong_thuc'], 'so_tien' => $kq['so_tien']]);
                    flash_set('success', 'Đã ghi nhận thu ' . money($kq['so_tien']) . ' (' . $kq['phuong_thuc'] . ') cho yêu cầu ' . $fb['ma_dat_cho'] . '.');
                } elseif ($kq['ma'] === 'pt') {
                    flash_set('danger', 'Đơn thanh toán qua “' . $kq['phuong_thuc'] . '” nên không xác nhận tay. Đơn VNPay được ghi nhận tự động khi VNPay xác nhận giao dịch.');
                } elseif ($kq['ma'] === 'huy') {
                    flash_set('warning', 'Yêu cầu ' . $fb['ma_dat_cho'] . ' đã hủy nên không thể ghi nhận thu tiền.');
                } elseif ($kq['ma'] === 'chua_co_gia') {
                    flash_set('danger', 'Yêu cầu chưa có giá. Hãy nhập “Giá báo” trước khi ghi nhận thu tiền.');
                } elseif ($kq['ma'] === 'doi') {
                    flash_set('warning', 'Yêu cầu ' . $fb['ma_dat_cho'] . ' đã được ghi nhận thanh toán hoặc vừa bị thay đổi. Vui lòng tải lại trang.');
                } else {
                    flash_set('danger', 'Không ghi nhận được thu tiền do lỗi hệ thống. Yêu cầu được giữ nguyên.');
                }
            } elseif ($pay === TT_TT_KHONG_HOP_LE) {
                // Từ chối xác nhận chuyển khoản mà khách đã báo (hàm dùng chung, có transaction); KHÔNG đánh dấu đã thanh toán
                $kq_tc = tu_choi_thanh_toan('ve', $id, (int)$_SESSION['ma_quan_tri'], 'Chưa nhận được khoản chuyển khoản hoặc sai số tiền / nội dung');
                if ($kq_tc === 'ok') {
                    flash_set('success', 'Đã đánh dấu thanh toán không hợp lệ cho ' . 'Yêu cầu ' . $fb['ma_dat_cho'] . '. Khách có thể chuyển khoản lại trong thời gian giữ chỗ.');
                } else {
                    flash_set('warning', 'Chỉ từ chối được đơn đang ở trạng thái “Chờ xác nhận thanh toán” và chưa hủy. Vui lòng tải lại trang.');
                }
            } elseif ($pay === TT_TT_CHO_XAC_NHAN) {
                flash_set('danger', 'Trạng thái “Chờ xác nhận thanh toán” do khách bấm “Tôi đã chuyển khoản”, không đặt thủ công.');
            } elseif ($pay === 'Hoàn tiền') {
                // Hoàn tiền đi qua quy trình đầy đủ (quyết định số tiền, hình thức, mã giao dịch, email cho khách)
                flash_set('info', 'Hoàn tiền được xử lý ở trang "Hủy đơn & hoàn tiền".');
                header('Location: admin_hoan_tien.php?loai=ve&don=' . $id); exit;
            } else {
                flash_set('danger', 'Không đặt lại về “Chưa thanh toán” vì khoản tiền đã được ghi vào sổ giao dịch.');
            }
            header('Location: ' . $detail_dest); exit;
        }

        if ($do === 'note') {
            $note = trim(str_replace("\r\n", "\n", (string)($_POST['note'] ?? '')));
            if (mb_strlen($note) > 5000) {
                flash_set('danger', 'Ghi chú tối đa 5000 ký tự.');
            } else {
                $val = $note !== '' ? $note : null;
                q_exec($conn, 'UPDATE don_ve_may_bay SET ghi_chu = ? WHERE ma_don_ve_may_bay = ?', 'si', [$val, $id]);
                flash_set('success', 'Đã lưu ghi chú cho yêu cầu ' . $fb['ma_dat_cho'] . '.');
            }
            header('Location: ' . $detail_dest); exit;
        }

        if ($do === 'delete') {
            if ($fb['trang_thai'] !== 'Đã hủy') {
                flash_set('danger', 'Chỉ được xóa yêu cầu ở trạng thái “Đã hủy”. Yêu cầu ' . $fb['ma_dat_cho'] . ' đang ở trạng thái “' . $fb['trang_thai'] . '”.');
                header('Location: ' . (($_POST['from'] ?? '') === 'detail' ? $detail_dest : $list_dest)); exit;
            }
            $st = q_exec($conn, "DELETE FROM don_ve_may_bay WHERE ma_don_ve_may_bay = ? AND trang_thai = 'Đã hủy'", 'i', [$id]);
            if (mysqli_stmt_affected_rows($st) > 0) { flash_set('success', 'Đã xóa yêu cầu vé máy bay ' . $fb['ma_dat_cho'] . '.'); }
            else { flash_set('danger', 'Không xóa được yêu cầu ' . $fb['ma_dat_cho'] . '.'); }
            header('Location: ' . $list_dest); exit;
        }

        flash_set('danger', 'Thao tác không hợp lệ.');
        header('Location: ' . $list_dest); exit;
    } catch (mysqli_sql_exception $e) {
        error_log('admin_flight_requests.php: ' . $e->getMessage());
        flash_set('danger', 'Không thể lưu dữ liệu do lỗi hệ thống. Vui lòng thử lại sau.');
        header('Location: ' . ($id > 0 ? $SELF . '?view=' . $id : $SELF)); exit;
    }
}

/* ───────── Nạp dữ liệu hiển thị ───────── */
$detail = null;
$detail_gd = [];
$rows = [];
$params = [];
$total = 0;
$total_pages = 1;
$page = 1;
$counts = [];

$SELECT_BASE = 'SELECT b.*, d.ten_san_bay AS DepName, d.thanh_pho AS DepCity, a.ten_san_bay AS ArrName, a.thanh_pho AS ArrCity
                FROM don_ve_may_bay b
                LEFT JOIN san_bay d ON d.ma_san_bay = b.san_bay_di
                LEFT JOIN san_bay a ON a.ma_san_bay = b.san_bay_den';

try {
    if (isset($_GET['view'])) {
        $view_id = (int)$_GET['view'];
        $detail = $view_id > 0 ? q_row($conn, $SELECT_BASE . ' WHERE b.ma_don_ve_may_bay = ?', 'i', [$view_id]) : null;
        if (!$detail) {
            flash_set('danger', 'Không tìm thấy yêu cầu vé máy bay được yêu cầu.');
            header('Location: ' . $SELF); exit;
        }
        $detail_gd = q_all($conn, 'SELECT ma_don_hang, so_tien, trang_thai, thoi_gian_thanh_toan, ngay_tao FROM thanh_toan WHERE ma_don_ve_may_bay = ? ORDER BY ma_thanh_toan DESC', 'i', [$view_id]);
    } else {
        $params = list_params($_GET, $FR_STATUS, $FR_TRIP);
        $where = [($params['status'] ?? '') === 'Chờ thanh toán' ? '1=1' : "b.trang_thai <> 'Chờ thanh toán'"];   // mặc định ẩn yêu cầu chờ thanh toán
        $types = '';
        $args = [];
        if (isset($params['q'])) {
            $like = like_escape($params['q']);
            $where[] = '(b.ma_dat_cho LIKE ? OR b.ten_khach_hang LIKE ? OR b.so_dien_thoai LIKE ? OR b.email LIKE ? OR b.san_bay_di LIKE ? OR b.san_bay_den LIKE ?)';
            $types .= 'ssssss'; array_push($args, $like, $like, $like, $like, $like, $like);
        }
        if (isset($params['status'])) { $where[] = 'b.trang_thai = ?'; $types .= 's'; $args[] = $params['status']; }
        if (isset($params['trip'])) { $where[] = 'b.loai_hanh_trinh = ?'; $types .= 's'; $args[] = $params['trip']; }
        if (isset($params['from'])) { $where[] = 'b.ngay_tao >= ?'; $types .= 's'; $args[] = $params['from'] . ' 00:00:00'; }
        if (isset($params['to'])) { $where[] = 'b.ngay_tao < ?'; $types .= 's'; $args[] = date('Y-m-d', strtotime($params['to'] . ' +1 day')) . ' 00:00:00'; }
        $wsql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int)q_val($conn, 'SELECT COUNT(*) FROM don_ve_may_bay b' . $wsql, $types, $args);
        $total_pages = max(1, (int)ceil($total / $PER_PAGE));
        $page = min(max(1, (int)($_GET['page'] ?? 1)), $total_pages);
        $rows = q_all($conn, $SELECT_BASE . $wsql . ' ORDER BY b.ngay_tao DESC, b.ma_don_ve_may_bay DESC LIMIT ? OFFSET ?', $types . 'ii', array_merge($args, [$PER_PAGE, ($page - 1) * $PER_PAGE]));
        foreach (q_all($conn, 'SELECT trang_thai, COUNT(*) AS c FROM don_ve_may_bay GROUP BY trang_thai') as $r) { $counts[$r['trang_thai']] = (int)$r['c']; }
    }
} catch (mysqli_sql_exception $e) {
    error_log('admin_flight_requests.php (load): ' . $e->getMessage());
    flash_set('danger', 'Không tải được dữ liệu. Vui lòng thử lại sau.');
    $rows = [];
}

/* ───────── Tab "Chặng bay nổi bật" (dữ liệu hiển thị ở flights.php) ───────── */
$tab = 'yeu_cau';
if (!isset($_GET['view']) && in_array((string)($_GET['tab'] ?? ''), ['chang_bay', 'bang_gia'], true)) { $tab = (string)$_GET['tab']; }
$routes = []; $airports_ad = []; $route_edit = null; $route_old = null;
if ($tab === 'chang_bay') {
    try {
        $airports_ad = q_all($conn, "SELECT ma_san_bay, thanh_pho, ten_san_bay FROM san_bay WHERE trang_thai = 'Active' ORDER BY thanh_pho ASC, ten_san_bay ASC");
        $routes = q_all($conn, "SELECT c.*, d.thanh_pho AS tp_di, a.thanh_pho AS tp_den FROM chang_bay_noi_bat c
                                LEFT JOIN san_bay d ON d.ma_san_bay = c.san_bay_di LEFT JOIN san_bay a ON a.ma_san_bay = c.san_bay_den
                                ORDER BY (c.trang_thai = 'Active') DESC, c.thu_tu ASC, c.ngay_di ASC, c.ma_chang_bay ASC");
        $edit_id = (int)($_GET['edit'] ?? 0);
        if ($edit_id > 0) {
            $route_edit = q_row($conn, 'SELECT * FROM chang_bay_noi_bat WHERE ma_chang_bay = ?', 'i', [$edit_id]);
            if (!$route_edit) { flash_set('danger', 'Không tìm thấy chặng bay cần sửa.'); header('Location: ' . $SELF . '?tab=chang_bay'); exit; }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_flight_requests.php (tab chang bay): ' . $e->getMessage());
        flash_set('danger', 'Không tải được danh sách chặng bay. Hãy chạy migration chang_bay_noi_bat trong web_du_lich.sql.');
    }
    $route_old = $_SESSION['route_old'] ?? null;
    unset($_SESSION['route_old']);
}


/* ───────── Tab "Bảng giá vé" (giá để khách đặt vé và thanh toán ở flights.php) ───────── */
$fares = []; $fare_edit = null; $fare_old = null;
if ($tab === 'bang_gia') {
    $fare_old = $_SESSION['fare_old'] ?? null; unset($_SESSION['fare_old']);
    try {
        $airports_ad = q_all($conn, "SELECT ma_san_bay, thanh_pho, ten_san_bay FROM san_bay WHERE trang_thai = 'Active' ORDER BY thanh_pho ASC, ten_san_bay ASC");
        $fares = q_all($conn, 'SELECT g.*, d.thanh_pho AS tp_di, a.thanh_pho AS tp_den FROM gia_ve_may_bay g
                               LEFT JOIN san_bay d ON d.ma_san_bay = g.san_bay_di LEFT JOIN san_bay a ON a.ma_san_bay = g.san_bay_den
                               ORDER BY g.san_bay_di ASC, g.san_bay_den ASC, g.hang_ghe ASC');
        $fare_edit_id = (int)($_GET['edit'] ?? 0);
        if ($fare_edit_id > 0) {
            $fare_edit = q_row($conn, 'SELECT * FROM gia_ve_may_bay WHERE ma_gia = ?', 'i', [$fare_edit_id]);
            if (!$fare_edit) { flash_set('danger', 'Không tìm thấy dòng giá cần sửa.'); header('Location: ' . $SELF . '?tab=bang_gia'); exit; }
        }
    } catch (mysqli_sql_exception $e) {
        error_log('admin_flight_requests.php (bang gia load): ' . $e->getMessage());
        flash_set('danger', 'Không tải được bảng giá. Vui lòng thử lại sau.');
    }
}
$adm_title = $tab === 'bang_gia' ? 'Bảng giá vé máy bay' : ($tab === 'chang_bay' ? 'Chặng bay nổi bật' : ($detail ? 'Chi tiết yêu cầu vé máy bay' : 'Yêu cầu vé máy bay'));
$adm_crumbs = $detail ? ['Yêu cầu vé máy bay' => $SELF] : [];
$csrf = csrf_token();
$back_q = http_build_query($params);

// Giao diện: Views/admin/flight_requests.php
require VIEW_PATH . '/admin/flight_requests.php';
