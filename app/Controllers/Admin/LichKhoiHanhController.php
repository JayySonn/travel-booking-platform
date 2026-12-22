<?php
/**
 * admin_lich_khoi_hanh.php — Quản lý lịch khởi hành CHÍNH THỨC của từng tour.
 *  - Tạo hàng loạt: chọn các thứ trong tuần + khoảng ngày + số chỗ (+ giá riêng cho ngày, nếu có).
 *  - Sửa số chỗ / giá riêng / trạng thái từng ngày; hủy ngày (chỉ khi chưa có khách đặt).
 * Quy tắc dữ liệu (kiểm tra ở server): ngày khởi hành >= hôm nay; số chỗ 0–1000 và không nhỏ hơn số chỗ đã đặt; giá riêng > 0 (hoặc để trống = lấy giá tour);
 * mọi thao tác đổi chỗ khóa dòng tour -> dòng lịch (cùng thứ tự với process_booking.php) để không xung đột với khách đang đặt.
 */
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_admin();

const LKH_TOI_DA_NGAY = 366;      // một lần tạo hàng loạt tối đa 1 năm
const LKH_CHO_TOI_DA = 1000;

$pdo = pdo();
$ma_tour = max(0, (int)($_GET['tour'] ?? $_POST['tour'] ?? 0));
$xem_qua_khu = !empty($_GET['qua_khu']);
$errors = [];
$old = ['thu' => [], 'tu_ngay' => '', 'den_ngay' => '', 'so_cho' => '', 'gia' => ''];
$THU = [1 => 'Thứ 2', 2 => 'Thứ 3', 3 => 'Thứ 4', 4 => 'Thứ 5', 5 => 'Thứ 6', 6 => 'Thứ 7', 7 => 'Chủ nhật'];

$tour = null;
if ($ma_tour > 0) {
    $st = $pdo->prepare('SELECT ma_tour, ten_tour, gia, so_cho_toi_da FROM tours WHERE ma_tour = ?');
    $st->execute([$ma_tour]);
    $tour = $st->fetch() ?: null;
    if (!$tour) { $ma_tour = 0; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        flash_set('danger', MSG_CSRF_ERROR);
        header('Location: admin_lich_khoi_hanh.php' . ($ma_tour ? '?tour=' . $ma_tour : ''));
        exit();
    }
    if (!$tour) {
        flash_set('warning', 'Vui lòng chọn tour trước.');
        header('Location: admin_lich_khoi_hanh.php');
        exit();
    }
    $action = (string)($_POST['action'] ?? '');
    $quay_lai = 'admin_lich_khoi_hanh.php?tour=' . $ma_tour;
    try {
        /* ─────────── Tạo hàng loạt ─────────── */
        if ($action === 'tao_hang_loat') {
            $v = new Validator($_POST);
            $v->date('tu_ngay', 'Từ ngày', 'today');
            $v->date('den_ngay', 'Đến ngày', 'today');
            $v->dateAfter('den_ngay', 'tu_ngay', 'Đến ngày', true);
            $v->intRange('so_cho', 'Số chỗ mỗi ngày', 1, LKH_CHO_TOI_DA);
            $gia = null;
            if (trim((string)($_POST['gia'] ?? '')) !== '') {
                if ($v->budget('gia', 'Giá riêng') && $v->value('gia') !== null) {
                    $gia = (int)$v->value('gia');
                    if ($gia <= 0 || $gia > VRules::PRICE_MAX) { $v->addError('gia', 'Giá riêng phải lớn hơn 0 và không vượt quá ' . number_format(VRules::PRICE_MAX, 0, ',', '.') . 'đ.'); }
                }
            }
            $thu = [];
            foreach ((array)($_POST['thu'] ?? []) as $t) { if (is_scalar($t) && isset($THU[(int)$t])) { $thu[(int)$t] = true; } }
            if (!$thu) { $v->addError('thu', 'Chọn ít nhất một ngày trong tuần.'); }
            $old = ['thu' => array_keys($thu), 'tu_ngay' => (string)($_POST['tu_ngay'] ?? ''), 'den_ngay' => (string)($_POST['den_ngay'] ?? ''), 'so_cho' => (string)($_POST['so_cho'] ?? ''), 'gia' => (string)($_POST['gia'] ?? '')];
            $errors = $v->errors();
            if (!$v->fails()) {
                $tu = new DateTimeImmutable($v->value('tu_ngay'));
                $den = new DateTimeImmutable($v->value('den_ngay'));
                if ($tu->diff($den)->days > LKH_TOI_DA_NGAY) { $errors['den_ngay'] = 'Khoảng ngày tối đa ' . LKH_TOI_DA_NGAY . ' ngày cho mỗi lần tạo.'; }
            }
            if (!$errors) {
                $so_cho = (int)$v->value('so_cho');
                $tao = $nang = $bo_qua = 0;
                $pdo->beginTransaction();
                $pdo->prepare('SELECT ma_tour FROM tours WHERE ma_tour = ? FOR UPDATE')->execute([$ma_tour]);
                $sel = $pdo->prepare('SELECT ma_lich_khoi_hanh, da_dat, do_quan_tri, trang_thai FROM lich_khoi_hanh WHERE ma_tour = ? AND ngay_khoi_hanh = ? AND ma_diem_khoi_hanh IS NULL FOR UPDATE');
                $ins = $pdo->prepare('INSERT INTO lich_khoi_hanh (ma_tour, ngay_khoi_hanh, so_cho, da_dat, gia_nguoi_lon, do_quan_tri) VALUES (?, ?, ?, 0, ?, 1)');
                $upg = $pdo->prepare("UPDATE lich_khoi_hanh SET do_quan_tri = 1, so_cho = GREATEST(?, da_dat), gia_nguoi_lon = ? WHERE ma_lich_khoi_hanh = ?");
                for ($d = $tu; $d <= $den; $d = $d->modify('+1 day')) {
                    if (!isset($thu[(int)$d->format('N')])) { continue; }
                    $ngay = $d->format('Y-m-d');
                    $sel->execute([$ma_tour, $ngay]);
                    $ex = $sel->fetch();
                    if (!$ex) { $ins->execute([$ma_tour, $ngay, $so_cho, $gia]); $tao++; }
                    elseif ((int)$ex['do_quan_tri'] === 0 && $ex['trang_thai'] === 'hoat_dong') { $upg->execute([$so_cho, $gia, $ex['ma_lich_khoi_hanh']]); $nang++; }   // ngày do khách đặt tự sinh -> chuyển thành lịch chính thức
                    else { $bo_qua++; }
                }
                $pdo->commit();
                ghi_nhat_ky('tao_lich_khoi_hang_loat', 'tour', $ma_tour, null, ['tu' => $v->value('tu_ngay'), 'den' => $v->value('den_ngay'), 'thu' => array_keys($thu), 'so_cho' => $so_cho, 'gia' => $gia, 'tao' => $tao, 'nang_cap' => $nang, 'bo_qua' => $bo_qua]);
                flash_set($tao + $nang > 0 ? 'success' : 'warning', "Đã tạo $tao ngày khởi hành mới" . ($nang ? ", chuyển $nang ngày sẵn có thành lịch chính thức" : '') . ($bo_qua ? ", bỏ qua $bo_qua ngày đã có" : '') . '.');
                header('Location: ' . $quay_lai);
                exit();
            }
        }

        /* ─────────── Sửa một ngày ─────────── */
        elseif ($action === 'sua') {
            $ma_lich = (int)($_POST['ma_lich'] ?? 0);
            $v = new Validator($_POST);
            $v->intRange('so_cho', 'Số chỗ', 0, LKH_CHO_TOI_DA);
            $v->choice('trang_thai', 'Trạng thái', ['hoat_dong', 'da_huy']);
            $gia = null;
            if (trim((string)($_POST['gia'] ?? '')) !== '') {
                if ($v->budget('gia', 'Giá riêng') && $v->value('gia') !== null) {
                    $gia = (int)$v->value('gia');
                    if ($gia <= 0 || $gia > VRules::PRICE_MAX) { $v->addError('gia', 'Giá riêng phải lớn hơn 0 và không vượt quá ' . number_format(VRules::PRICE_MAX, 0, ',', '.') . 'đ.'); }
                }
            }
            if ($v->fails()) {
                flash_set('danger', implode(' ', $v->errors()));
            } else {
                $pdo->beginTransaction();
                $pdo->prepare('SELECT ma_tour FROM tours WHERE ma_tour = ? FOR UPDATE')->execute([$ma_tour]);
                $st = $pdo->prepare('SELECT * FROM lich_khoi_hanh WHERE ma_lich_khoi_hanh = ? AND ma_tour = ? FOR UPDATE');
                $st->execute([$ma_lich, $ma_tour]);
                $cu = $st->fetch();
                $so_cho = (int)$v->value('so_cho');
                if (!$cu) { $pdo->rollBack(); flash_set('warning', 'Không tìm thấy ngày khởi hành.'); }
                elseif ($so_cho < (int)$cu['da_dat']) { $pdo->rollBack(); flash_set('danger', 'Số chỗ không thể nhỏ hơn số chỗ đã đặt (' . (int)$cu['da_dat'] . ').'); }
                elseif ($v->value('trang_thai') === 'da_huy' && (int)$cu['da_dat'] > 0) { $pdo->rollBack(); flash_set('danger', 'Ngày này đã có ' . (int)$cu['da_dat'] . ' chỗ được đặt. Hãy hủy hoặc chuyển ngày các đơn liên quan trước khi hủy lịch.'); }
                elseif ($cu['ngay_khoi_hanh'] < date('Y-m-d') && $v->value('trang_thai') === 'hoat_dong' && $cu['trang_thai'] !== 'hoat_dong') { $pdo->rollBack(); flash_set('danger', 'Không thể mở lại ngày khởi hành đã qua.'); }
                else {
                    $pdo->prepare('UPDATE lich_khoi_hanh SET so_cho = ?, gia_nguoi_lon = ?, trang_thai = ? WHERE ma_lich_khoi_hanh = ?')->execute([$so_cho, $gia, $v->value('trang_thai'), $ma_lich]);
                    $pdo->commit();
                    ghi_nhat_ky('sua_lich_khoi_hanh', 'lich_khoi_hanh', $ma_lich, ['so_cho' => (int)$cu['so_cho'], 'gia' => $cu['gia_nguoi_lon'], 'trang_thai' => $cu['trang_thai']], ['so_cho' => $so_cho, 'gia' => $gia, 'trang_thai' => $v->value('trang_thai')]);
                    flash_set('success', 'Đã cập nhật ngày ' . date('d/m/Y', strtotime($cu['ngay_khoi_hanh'])) . '.');
                }
            }
           header('Location: ' . $quay_lai);
            exit();
        }

        /* ─────────── Xóa một ngày (chỉ khi chưa có khách đặt / tham chiếu) ─────────── */
        elseif ($action === 'xoa') {
            $ma_lich = (int)($_POST['ma_lich'] ?? 0);
            $pdo->beginTransaction();
            $pdo->prepare('SELECT ma_tour FROM tours WHERE ma_tour = ? FOR UPDATE')->execute([$ma_tour]);
            $st = $pdo->prepare('SELECT * FROM lich_khoi_hanh WHERE ma_lich_khoi_hanh = ? AND ma_tour = ? FOR UPDATE');
            $st->execute([$ma_lich, $ma_tour]);
            $cu = $st->fetch();
            if (!$cu) {
                $pdo->rollBack();
                flash_set('warning', 'Không tìm thấy ngày khởi hành.');
            } elseif ((int)$cu['da_dat'] > 0) {
                $pdo->rollBack();
                flash_set('danger', 'Ngày này đã có ' . (int)$cu['da_dat'] . ' chỗ được đặt, không thể xóa.');
            } else {
                $c_don = $pdo->prepare('SELECT COUNT(*) FROM don_dat_tour WHERE ma_lich_khoi_hanh = ?');
                $c_don->execute([$ma_lich]);
                $c_gio = $pdo->prepare('SELECT COUNT(*) FROM gio_tour WHERE ma_lich_khoi_hanh = ?');
                $c_gio->execute([$ma_lich]);
                $c_fs = $pdo->prepare('SELECT COUNT(*) FROM tour_gio_chot WHERE ma_lich_khoi_hanh = ?');
                $c_fs->execute([$ma_lich]);
               if ((int)$c_don->fetchColumn() > 0 || (int)$c_gio->fetchColumn() > 0 || (int)$c_fs->fetchColumn() > 0) {
    $pdo->rollBack();
    flash_set('danger', 'Ngày này đang gắn với đơn đặt (kể cả đã hủy), giỏ tour hoặc Flash Sale (tour giờ chót). Hãy bấm Sửa và chọn "Hủy ngày này" thay vì xóa.');
                } else {
                    $pdo->prepare('DELETE FROM lich_khoi_hanh WHERE ma_lich_khoi_hanh = ? AND ma_tour = ?')->execute([$ma_lich, $ma_tour]);
                    $pdo->commit();
                   ghi_nhat_ky('xoa_lich_khoi_hanh', 'lich_khoi_hanh', $ma_lich, ['ngay' => $cu['ngay_khoi_hanh'], 'so_cho' => (int)$cu['so_cho'], 'gia' => $cu['gia_nguoi_lon'], 'trang_thai' => $cu['trang_thai']], null);
                    flash_set('success', 'Đã xóa ngày ' . date('d/m/Y', strtotime($cu['ngay_khoi_hanh'])) . '.');
                }
            }
            header('Location: ' . $quay_lai);
            exit();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[admin_lich_khoi_hanh] ' . $e->getMessage());
        $errors['_form'] = MSG_SYSTEM_ERROR;
    }
}

// Danh sách tour để chọn
$ds_tour = $pdo->query('SELECT ma_tour, ten_tour FROM tours ORDER BY ten_tour ASC')->fetchAll();

// Danh sách ngày khởi hành của tour đang chọn
$lich = [];
if ($tour) {
    $st = $pdo->prepare("SELECT * FROM lich_khoi_hanh WHERE ma_tour = ? AND do_quan_tri = 1 AND " . ($xem_qua_khu ? 'ngay_khoi_hanh < CURDATE()' : 'ngay_khoi_hanh >= CURDATE()') . ' ORDER BY ngay_khoi_hanh ' . ($xem_qua_khu ? 'DESC' : 'ASC') . ' LIMIT 400');
    $st->execute([$ma_tour]);
    $lich = $st->fetchAll();
}
$THU_NGAN = [1 => 'T2', 2 => 'T3', 3 => 'T4', 4 => 'T5', 5 => 'T6', 6 => 'T7', 7 => 'CN'];

// Giao diện: Views/admin/lich_khoi_hanh.php
require VIEW_PATH . '/admin/lich_khoi_hanh.php';
