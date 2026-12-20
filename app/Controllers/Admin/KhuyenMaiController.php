<?php
/**
 * admin_khuyen_mai.php — Khuyến mãi: (1) Banner "Deal hot" hiển thị slider trang chủ, (2) Mã giảm giá (voucher).
 * Kiểm tra ở server: banner (tiêu đề ≤150, ảnh http/https, liên kết nội bộ hoặc http/https, giờ kết thúc sau giờ bắt đầu);
 * voucher (mã chữ HOA + số 4–20 ký tự, không trùng; phần trăm 1–90; số tiền 1.000–50.000.000đ; số lượng không nhỏ hơn lượt đã dùng).
 * Voucher đã được dùng/tặng thì không xóa (chỉ tắt) và không đổi mã; mã WELCOME (quà đăng ký) không xóa được.
 */
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_admin();

$pdo = pdo();
$tab = (($_GET['tab'] ?? $_POST['tab'] ?? '') === 'voucher') ? 'voucher' : 'banner';
$errors = [];
$old = [];
$mo_modal = '';   // 'banner' | 'voucher' khi cần mở lại hộp có lỗi

/** datetime-local / 'Y-m-d H:i' -> 'Y-m-d H:i:s' hoặc null nếu để trống. */
$dt_nhap = function (string $k, Validator $v) {
    if (trim((string)($_POST[$k] ?? '')) === '') { return null; }
    return $v->datetime($k, $k) ? $v->value($k) : null;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quay_lai = 'admin_khuyen_mai.php?tab=' . $tab;
    if (!csrf_ok()) { flash_set('danger', MSG_CSRF_ERROR); header('Location: ' . $quay_lai); exit(); }
    $action = (string)($_POST['action'] ?? '');
    try {
        /* ───────── BANNER ───────── */
        if ($action === 'banner_luu') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            $v = new Validator($_POST);
            $v->text('tieu_de', 'Tiêu đề', 3, 150);
            $v->text('phu_de', 'Phụ đề', 0, 255, false);
            $v->image('anh', 'Ảnh banner', true);
            $v->text('nhan_nut', 'Chữ trên nút', 0, 60, false);
            $v->intRange('thu_tu', 'Thứ tự', 0, 999);
            // Đích đến chọn từ danh sách; URL do hệ thống tự sinh và đối chiếu dữ liệu thật (tour/điểm đến/nhóm có tồn tại)
            $loai_dich = (string)($_POST['loai_dich'] ?? '');
            $khoa_gt = ['mien' => 'dich_mien', 'diem_den' => 'dich_diem_den', 'nhom' => 'dich_nhom', 'tour' => 'dich_tour', 'tuy_chinh' => 'dich_tuy_chinh'];
            $lk = banner_lien_ket_tao($loai_dich, (string)($_POST[$khoa_gt[$loai_dich] ?? ''] ?? ''), $loi_dich);
            if ($lk === null) { $v->addError($khoa_gt[$loai_dich] ?? 'loai_dich', (string)$loi_dich); }
            $bd = $dt_nhap('ngay_bat_dau', $v); $kt = $dt_nhap('ngay_ket_thuc', $v);
            if ($bd && $kt && $kt <= $bd) { $v->addError('ngay_ket_thuc', 'Thời gian kết thúc phải sau thời gian bắt đầu.'); }
            $errors = $v->errors(); $old = $_POST; $mo_modal = $errors ? 'banner' : '';
            if (!$errors) {
                $tt = !empty($_POST['trang_thai']) ? 1 : 0;
                $anh_banner = anh_noi_bo_hoa((string)$v->value('anh'), 'banner');   // dán link ngoài thì tự tải ảnh về thư mục image/
                if ($id > 0) {
                    $pdo->prepare('UPDATE banner SET tieu_de=?, phu_de=?, anh=?, duong_dan=?, nhan_nut=?, thu_tu=?, ngay_bat_dau=?, ngay_ket_thuc=?, trang_thai=? WHERE ma_banner=?')
                        ->execute([$v->value('tieu_de'), $v->value('phu_de') ?: null, $anh_banner, $lk ?: null, $v->value('nhan_nut') ?: null, (int)$v->value('thu_tu'), $bd, $kt, $tt, $id]);
                    ghi_nhat_ky('sua_banner', 'banner', $id, null, ['tieu_de' => $v->value('tieu_de'), 'trang_thai' => $tt]);
                } else {
                    $pdo->prepare('INSERT INTO banner (tieu_de, phu_de, anh, duong_dan, nhan_nut, thu_tu, ngay_bat_dau, ngay_ket_thuc, trang_thai) VALUES (?,?,?,?,?,?,?,?,?)')
                        ->execute([$v->value('tieu_de'), $v->value('phu_de') ?: null, $anh_banner, $lk ?: null, $v->value('nhan_nut') ?: null, (int)$v->value('thu_tu'), $bd, $kt, $tt]);
                    ghi_nhat_ky('them_banner', 'banner', (int)$pdo->lastInsertId(), null, ['tieu_de' => $v->value('tieu_de')]);
                }
                flash_set('success', 'Đã lưu banner.');
                header('Location: ' . $quay_lai); exit();
            }
        } elseif ($action === 'banner_xoa') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare('DELETE FROM banner WHERE ma_banner = ?')->execute([$id]);
            ghi_nhat_ky('xoa_banner', 'banner', $id);
            flash_set('success', 'Đã xóa banner.');
            header('Location: ' . $quay_lai); exit();
        }

        /* ───────── VOUCHER ───────── */
        elseif ($action === 'voucher_luu') {
            $id = max(0, (int)($_POST['id'] ?? 0));
            $cu = null;
            if ($id > 0) { $s = $pdo->prepare('SELECT * FROM ma_giam_gia WHERE ma_giam_gia = ?'); $s->execute([$id]); $cu = $s->fetch() ?: null; if (!$cu) { flash_set('warning', 'Không tìm thấy mã giảm giá.'); header('Location: ' . $quay_lai); exit(); } }
            $v = new Validator($_POST);
            if ($cu) { $ma_so = $cu['ma_so']; }            // không đổi mã sau khi tạo
            else { $v->couponCode('ma_so', 'Mã giảm giá', true); $ma_so = (string)$v->value('ma_so'); }
            $v->text('ten_ma', 'Tên chương trình', 3, 100);
            $v->choice('loai_giam', 'Loại giảm', ['phan_tram', 'so_tien']);
            $loai = (string)$v->value('loai_giam');
            if ($loai === 'phan_tram') { $v->intRange('gia_tri', 'Phần trăm giảm', 1, 90); }
            else { $v->intRange('gia_tri', 'Số tiền giảm', 1000, 50000000); }
            $v->intRange('don_toi_thieu', 'Đơn tối thiểu', 0, 1000000000);
            $v->intRange('so_luong', 'Số lượng mã', max(1, $cu ? (int)$cu['da_dung'] : 1), 1000000);
            $v->datetime('ngay_bat_dau', 'Bắt đầu'); $v->datetime('ngay_ket_thuc', 'Kết thúc');
            $v->datetimeAfter('ngay_ket_thuc', 'ngay_bat_dau', 'Thời gian kết thúc');
            if (!$cu && !$v->fails() && $ma_so !== '') {
                $s = $pdo->prepare('SELECT 1 FROM ma_giam_gia WHERE ma_so = ?'); $s->execute([$ma_so]);
                if ($s->fetchColumn()) { $v->addError('ma_so', 'Mã này đã tồn tại.'); }
            }
            $errors = $v->errors(); $old = $_POST; $mo_modal = $errors ? 'voucher' : '';
            if (!$errors) {
                $tt = !empty($_POST['trang_thai']) ? 1 : 0;
                $ck = !empty($_POST['cong_khai']) ? 1 : 0;   // 1 = hiện thông báo mời khách lưu mã vào ví
                $dl = [$v->value('ten_ma'), $loai, (int)$v->value('gia_tri'), (int)$v->value('don_toi_thieu'), (int)$v->value('so_luong'), $v->value('ngay_bat_dau'), $v->value('ngay_ket_thuc'), $tt, $ck];
                if ($cu) {
                    $pdo->prepare('UPDATE ma_giam_gia SET ten_ma=?, loai_giam=?, gia_tri=?, don_toi_thieu=?, so_luong=?, ngay_bat_dau=?, ngay_ket_thuc=?, trang_thai=?, cong_khai=? WHERE ma_giam_gia=?')->execute([...$dl, $id]);
                    ghi_nhat_ky('sua_voucher', 'ma_giam_gia', $id, ['gia_tri' => $cu['gia_tri'], 'trang_thai' => $cu['trang_thai']], ['gia_tri' => (int)$v->value('gia_tri'), 'trang_thai' => $tt]);
                } else {
                    $pdo->prepare('INSERT INTO ma_giam_gia (ten_ma, loai_giam, gia_tri, don_toi_thieu, so_luong, ngay_bat_dau, ngay_ket_thuc, trang_thai, cong_khai, ma_so) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([...$dl, $ma_so]);
                    ghi_nhat_ky('them_voucher', 'ma_giam_gia', (int)$pdo->lastInsertId(), null, ['ma_so' => $ma_so]);
                }
                flash_set('success', 'Đã lưu mã giảm giá ' . $ma_so . '.');
                header('Location: ' . $quay_lai); exit();
            }
        } elseif ($action === 'voucher_xoa') {
            $id = (int)($_POST['id'] ?? 0);
            $s = $pdo->prepare('SELECT ma_so, da_dung, (SELECT COUNT(*) FROM phieu_giam_gia_nguoi_dung p WHERE p.ma_giam_gia = v.ma_giam_gia) AS so_phieu, (SELECT COUNT(*) FROM don_dat_tour d WHERE d.ma_giam_gia = v.ma_giam_gia) AS so_don FROM ma_giam_gia v WHERE ma_giam_gia = ?');
            $s->execute([$id]); $r = $s->fetch();
            if (!$r) { flash_set('warning', 'Không tìm thấy mã giảm giá.'); }
            elseif ($r['ma_so'] === 'WELCOME') { flash_set('danger', 'Mã WELCOME là quà chào mừng thành viên mới, không thể xóa. Bạn có thể tắt mã này.'); }
            elseif ((int)$r['da_dung'] > 0 || (int)$r['so_phieu'] > 0 || (int)$r['so_don'] > 0) { flash_set('danger', 'Mã ' . $r['ma_so'] . ' đã được tặng hoặc sử dụng nên không thể xóa. Hãy tắt mã thay vì xóa.'); }
            else {
                $pdo->prepare('DELETE FROM ma_giam_gia WHERE ma_giam_gia = ?')->execute([$id]);
                ghi_nhat_ky('xoa_voucher', 'ma_giam_gia', $id, ['ma_so' => $r['ma_so']]);
                flash_set('success', 'Đã xóa mã ' . $r['ma_so'] . '.');
            }
            header('Location: ' . $quay_lai); exit();
        }
    } catch (Throwable $e) {
        error_log('[admin_khuyen_mai] ' . $e->getMessage());
        $errors['_form'] = MSG_SYSTEM_ERROR; $mo_modal = $mo_modal ?: $tab;
    }
}

$banner = $pdo->query('SELECT * FROM banner ORDER BY thu_tu ASC, ma_banner ASC')->fetchAll();
$voucher = $pdo->query('SELECT v.*, (SELECT COUNT(*) FROM phieu_giam_gia_nguoi_dung p WHERE p.ma_giam_gia = v.ma_giam_gia) AS so_phieu FROM ma_giam_gia v ORDER BY v.ma_giam_gia DESC')->fetchAll();
// Dữ liệu thật cho các ô chọn đích đến của banner (điểm đến đang bật, nhóm tour đang bật, mọi tour)
$ds_diem_den = $pdo->query('SELECT ma_diem_den, ten_diem_den, mien FROM diem_den WHERE trang_thai = 1 ORDER BY mien, ten_diem_den')->fetchAll();
$ds_nhom = $pdo->query('SELECT ma_ngan, ten_nhom FROM nhom_tour WHERE trang_thai = 1 ORDER BY thu_tu, ma_nhom_tour')->fetchAll();
$ds_tour = $pdo->query('SELECT ma_tour, ten_tour FROM tours ORDER BY ten_tour')->fetchAll();
/** Nhãn dễ hiểu của liên kết đã lưu + còn hợp lệ hay không (đích đã bị xóa/tắt, trang không tồn tại... thì báo lỗi). */
$nhan_dich = function (?string $url) use ($ds_diem_den, $ds_nhom, $ds_tour): array {
    $p = banner_lien_ket_phan_tich($url);
    $tim = function (array $ds, string $khoa, string $gt, string $cot) { foreach ($ds as $r) { if ((string)$r[$khoa] === $gt) { return (string)$r[$cot]; } } return null; };
    switch ($p['loai']) {
        case '': return ['Chưa gắn liên kết (cần chọn lại)', false];
        case 'mien': return ['Tour miền ' . $p['gia_tri'], true];
        case 'diem_den': $t = $tim($ds_diem_den, 'ma_diem_den', $p['gia_tri'], 'ten_diem_den'); return $t !== null ? ['Điểm đến: ' . $t, true] : ['Điểm đến đã bị tắt hoặc xóa', false];
        case 'nhom': $t = $tim($ds_nhom, 'ma_ngan', $p['gia_tri'], 'ten_nhom'); return $t !== null ? ['Nhóm tour: ' . $t, true] : ['Nhóm tour đã bị tắt hoặc xóa', false];
        case 'tour': $t = $tim($ds_tour, 'ma_tour', $p['gia_tri'], 'ten_tour'); return $t !== null ? ['Chi tiết tour: ' . $t, true] : ['Tour đã bị xóa', false];
        case 'tuy_chinh': return [$p['gia_tri'], banner_url_tuy_chinh($p['gia_tri']) !== null];
    }
    return [BANNER_DICH[$p['loai']] ?? $p['loai'], true];
};
$o = fn(string $k, $mac = '') => e((string)($old[$k] ?? $mac));
$loi = fn(string $k) => isset($errors[$k]) ? '<div class="adm-field-error">' . e($errors[$k]) . '</div>' : '';
$dt_local = fn($s) => $s ? date('Y-m-d\TH:i', strtotime($s)) : '';

// Giao diện: Views/admin/khuyen_mai.php
require VIEW_PATH . '/admin/khuyen_mai.php';
