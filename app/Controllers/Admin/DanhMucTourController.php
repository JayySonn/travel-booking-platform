<?php
/**
 * admin_danh_muc_tour.php — Dữ liệu dùng cho menu, bộ lọc và trang chủ:
 *   • Điểm đến (mega menu "Tour", khối "Khám phá điểm đến", ô tìm kiếm)
 *   • Điểm khởi hành (ô lọc, thẻ tour)
 *   • Nhóm tour / nhãn nổi bật (Tour giá tốt, Báo hiếu, Hành hương, Theo mùa, Tour Tết...) + gắn tour vào nhóm
 * Xóa chỉ được khi chưa có tour/đơn nào tham chiếu; tên điểm được đồng bộ sang cột chữ cũ của bảng tours để các trang cũ vẫn hiển thị đúng.
 */
require_once APP_PATH . '/Core/session_boot.php';
include APP_PATH . '/bootstrap.php';
require_admin();

$pdo = pdo();
$TABS = ['diem_den' => 'Điểm đến', 'diem_khoi_hanh' => 'Điểm khởi hành', 'nhom' => 'Nhóm tour & nhãn'];
$tab = $_GET['tab'] ?? $_POST['tab'] ?? 'diem_den';
if (!isset($TABS[$tab])) { $tab = 'diem_den'; }
$errors = []; $old = []; $mo_modal = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quay_lai = 'admin_danh_muc_tour.php?tab=' . $tab;
    if (!csrf_ok()) { flash_set('danger', MSG_CSRF_ERROR); header('Location: ' . $quay_lai); exit(); }
    $action = (string)($_POST['action'] ?? '');
    $id = max(0, (int)($_POST['id'] ?? 0));
    try {
        /* ───────── ĐIỂM ĐẾN ───────── */
        if ($action === 'dd_luu') {
            $v = new Validator($_POST);
            $v->text('ten', 'Tên điểm đến', 2, 100, true, false);
            $v->choice('mien', 'Miền', ['Bắc', 'Trung', 'Nam']);
            $v->image('anh', 'Ảnh đại diện', false);
            $v->text('mo_ta', 'Mô tả', 0, 500, false, false);
            $v->intRange('thu_tu', 'Thứ tự', 0, 999);
            if (!$v->fails()) {
                $s = $pdo->prepare('SELECT 1 FROM diem_den WHERE ten_diem_den = ? AND ma_diem_den <> ?'); $s->execute([$v->value('ten'), $id]);
                if ($s->fetchColumn()) { $v->addError('ten', 'Điểm đến này đã tồn tại.'); }
            }
            $errors = $v->errors(); $old = $_POST; $mo_modal = (bool)$errors;
            if (!$errors) {
                $anh_luu = anh_noi_bo_hoa((string)$v->value('anh'), 'diem-den');   // dán link ngoài thì tự tải ảnh về thư mục image/
                $d = [$v->value('ten'), $v->value('mien'), $anh_luu ?: null, $v->value('mo_ta') ?: null, !empty($_POST['noi_bat']) ? 1 : 0, (int)$v->value('thu_tu'), !empty($_POST['trang_thai']) ? 1 : 0];
                $pdo->beginTransaction();
                if ($id > 0) {
                    $pdo->prepare('UPDATE diem_den SET ten_diem_den=?, mien=?, anh_dai_dien=?, mo_ta=?, noi_bat=?, thu_tu=?, trang_thai=? WHERE ma_diem_den=?')->execute([...$d, $id]);
                    // Đồng bộ cột chữ cũ của tour thuộc điểm đến này
                    $pdo->prepare('UPDATE tours SET diem_den = ?, mien = ? WHERE ma_diem_den = ?')->execute([$v->value('ten'), $v->value('mien'), $id]);
                } else {
                    $pdo->prepare('INSERT INTO diem_den (ten_diem_den, mien, anh_dai_dien, mo_ta, noi_bat, thu_tu, trang_thai) VALUES (?,?,?,?,?,?,?)')->execute($d);
                    $id = (int)$pdo->lastInsertId();
                }
                $pdo->commit();
                ghi_nhat_ky('luu_diem_den', 'diem_den', $id, null, ['ten' => $v->value('ten'), 'mien' => $v->value('mien')]);
                flash_set('success', 'Đã lưu điểm đến "' . $v->value('ten') . '".');
                header('Location: ' . $quay_lai); exit();
            }
        } elseif ($action === 'dd_xoa') {
            $s = $pdo->prepare('SELECT d.ten_diem_den, (SELECT COUNT(*) FROM tours t WHERE t.ma_diem_den = d.ma_diem_den) AS n FROM diem_den d WHERE d.ma_diem_den = ?'); $s->execute([$id]); $r = $s->fetch();
            if (!$r) { flash_set('warning', 'Không tìm thấy điểm đến.'); }
            elseif ((int)$r['n'] > 0) { flash_set('danger', 'Không thể xóa "' . $r['ten_diem_den'] . '" vì đang có ' . (int)$r['n'] . ' tour. Hãy chuyển các tour sang điểm đến khác hoặc tắt hiển thị.'); }
            else { $pdo->prepare('DELETE FROM diem_den WHERE ma_diem_den = ?')->execute([$id]); ghi_nhat_ky('xoa_diem_den', 'diem_den', $id, ['ten' => $r['ten_diem_den']]); flash_set('success', 'Đã xóa điểm đến.'); }
            header('Location: ' . $quay_lai); exit();
        }

        /* ───────── ĐIỂM KHỞI HÀNH ───────── */
        elseif ($action === 'xp_luu') {
            $v = new Validator($_POST);
            $v->text('ten', 'Tên điểm khởi hành', 2, 100, true, false);
            $v->text('thanh_pho', 'Thành phố', 0, 100, false, false);
            if (!$v->fails()) {
                $s = $pdo->prepare('SELECT 1 FROM diem_khoi_hanh WHERE ten_diem = ? AND ma_diem_khoi_hanh <> ?'); $s->execute([$v->value('ten'), $id]);
                if ($s->fetchColumn()) { $v->addError('ten', 'Điểm khởi hành này đã tồn tại.'); }
            }
            $errors = $v->errors(); $old = $_POST; $mo_modal = (bool)$errors;
            if (!$errors) {
                $tp = $v->value('thanh_pho') ?: $v->value('ten'); $tt = !empty($_POST['trang_thai']) ? 1 : 0;
                $pdo->beginTransaction();
                if ($id > 0) {
                    $pdo->prepare('UPDATE diem_khoi_hanh SET ten_diem=?, thanh_pho=?, trang_thai=? WHERE ma_diem_khoi_hanh=?')->execute([$v->value('ten'), $tp, $tt, $id]);
                    $pdo->prepare('UPDATE tours SET noi_khoi_hanh = ? WHERE ma_diem_khoi_hanh = ?')->execute([$v->value('ten'), $id]);
                } else {
                    $pdo->prepare('INSERT INTO diem_khoi_hanh (ten_diem, thanh_pho, trang_thai) VALUES (?,?,?)')->execute([$v->value('ten'), $tp, $tt]);
                    $id = (int)$pdo->lastInsertId();
                }
                $pdo->commit();
                ghi_nhat_ky('luu_diem_khoi_hanh', 'diem_khoi_hanh', $id, null, ['ten' => $v->value('ten')]);
                flash_set('success', 'Đã lưu điểm khởi hành "' . $v->value('ten') . '".');
                header('Location: ' . $quay_lai); exit();
            }
        } elseif ($action === 'xp_xoa') {
            $s = $pdo->prepare('SELECT ten_diem, (SELECT COUNT(*) FROM tours t WHERE t.ma_diem_khoi_hanh = d.ma_diem_khoi_hanh) + (SELECT COUNT(*) FROM lich_khoi_hanh l WHERE l.ma_diem_khoi_hanh = d.ma_diem_khoi_hanh) + (SELECT COUNT(*) FROM don_dat_tour o WHERE o.ma_diem_khoi_hanh = d.ma_diem_khoi_hanh) AS n FROM diem_khoi_hanh d WHERE d.ma_diem_khoi_hanh = ?');
            $s->execute([$id]); $r = $s->fetch();
            if (!$r) { flash_set('warning', 'Không tìm thấy điểm khởi hành.'); }
            elseif ((int)$r['n'] > 0) { flash_set('danger', 'Không thể xóa "' . $r['ten_diem'] . '" vì đang được tour/lịch/đơn sử dụng. Bạn có thể tắt điểm này.'); }
            else { $pdo->prepare('DELETE FROM diem_khoi_hanh WHERE ma_diem_khoi_hanh = ?')->execute([$id]); ghi_nhat_ky('xoa_diem_khoi_hanh', 'diem_khoi_hanh', $id, ['ten' => $r['ten_diem']]); flash_set('success', 'Đã xóa điểm khởi hành.'); }
            header('Location: ' . $quay_lai); exit();
        }

        /* ───────── NHÓM TOUR ───────── */
        elseif ($action === 'nhom_luu') {
            $v = new Validator($_POST);
            $v->text('ten', 'Tên nhóm', 2, 100, true, false);
            $v->intRange('thu_tu', 'Thứ tự', 0, 999);
            $bt = trim((string)($_POST['bieu_tuong'] ?? 'bi-tag'));
            if (!preg_match('/^bi-[a-z0-9-]{2,50}$/', $bt)) { $v->addError('bieu_tuong', 'Biểu tượng phải là tên Bootstrap Icons, ví dụ bi-gift.'); }
            $ma_ngan = trim((string)($_POST['ma_ngan'] ?? ''));
            if ($id === 0) {
                if (!preg_match('/^[a-z0-9-]{2,40}$/', $ma_ngan)) { $v->addError('ma_ngan', 'Mã ngắn chỉ gồm chữ thường không dấu, số và dấu gạch ngang (2–40 ký tự).'); }
                else { $s = $pdo->prepare('SELECT 1 FROM nhom_tour WHERE ma_ngan = ?'); $s->execute([$ma_ngan]); if ($s->fetchColumn()) { $v->addError('ma_ngan', 'Mã ngắn này đã tồn tại.'); } }
            }
            $errors = $v->errors(); $old = $_POST; $mo_modal = (bool)$errors;
            if (!$errors) {
                $tt = !empty($_POST['trang_thai']) ? 1 : 0;
                if ($id > 0) { $pdo->prepare('UPDATE nhom_tour SET ten_nhom=?, bieu_tuong=?, thu_tu=?, trang_thai=? WHERE ma_nhom_tour=?')->execute([$v->value('ten'), $bt, (int)$v->value('thu_tu'), $tt, $id]); }
                else { $pdo->prepare('INSERT INTO nhom_tour (ma_ngan, ten_nhom, bieu_tuong, thu_tu, trang_thai) VALUES (?,?,?,?,?)')->execute([$ma_ngan, $v->value('ten'), $bt, (int)$v->value('thu_tu'), $tt]); $id = (int)$pdo->lastInsertId(); }
                ghi_nhat_ky('luu_nhom_tour', 'nhom_tour', $id, null, ['ten' => $v->value('ten')]);
                flash_set('success', 'Đã lưu nhóm "' . $v->value('ten') . '".');
                header('Location: ' . $quay_lai); exit();
            }
        } elseif ($action === 'nhom_gan_tour') {
            $s = $pdo->prepare('SELECT ten_nhom FROM nhom_tour WHERE ma_nhom_tour = ?'); $s->execute([$id]); $ten = $s->fetchColumn();
            if ($ten === false) { flash_set('warning', 'Không tìm thấy nhóm.'); }
            else {
                $chon = [];
                foreach ((array)($_POST['tour'] ?? []) as $t) { if (is_scalar($t) && (int)$t > 0) { $chon[(int)$t] = true; } }
                $hop_le = $chon ? $pdo->query('SELECT ma_tour FROM tours WHERE ma_tour IN (' . implode(',', array_map('intval', array_keys($chon))) . ')')->fetchAll(PDO::FETCH_COLUMN) : [];
                $pdo->beginTransaction();
                $pdo->prepare('DELETE FROM tour_nhom WHERE ma_nhom_tour = ?')->execute([$id]);
                $ins = $pdo->prepare('INSERT INTO tour_nhom (ma_tour, ma_nhom_tour) VALUES (?, ?)');
                foreach ($hop_le as $t) { $ins->execute([(int)$t, $id]); }
                $pdo->commit();
                ghi_nhat_ky('gan_tour_vao_nhom', 'nhom_tour', $id, null, ['so_tour' => count($hop_le)]);
                flash_set('success', 'Đã cập nhật ' . count($hop_le) . ' tour trong nhóm "' . $ten . '".');
            }
            header('Location: ' . $quay_lai); exit();
        } elseif ($action === 'nhom_xoa') {
            $s = $pdo->prepare('SELECT ten_nhom FROM nhom_tour WHERE ma_nhom_tour = ?'); $s->execute([$id]); $ten = $s->fetchColumn();
            if ($ten === false) { flash_set('warning', 'Không tìm thấy nhóm.'); }
            else { $pdo->prepare('DELETE FROM nhom_tour WHERE ma_nhom_tour = ?')->execute([$id]); ghi_nhat_ky('xoa_nhom_tour', 'nhom_tour', $id, ['ten' => $ten]); flash_set('success', 'Đã xóa nhóm "' . $ten . '" (các tour không bị xóa).'); }
            header('Location: ' . $quay_lai); exit();
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('[admin_danh_muc_tour] ' . $e->getMessage());
        $errors['_form'] = MSG_SYSTEM_ERROR; $mo_modal = false;
    }
}

$dd = $pdo->query('SELECT d.*, (SELECT COUNT(*) FROM tours t WHERE t.ma_diem_den = d.ma_diem_den) AS n FROM diem_den d ORDER BY d.mien, d.thu_tu, d.ten_diem_den')->fetchAll();
$xp = $pdo->query('SELECT d.*, (SELECT COUNT(*) FROM tours t WHERE t.ma_diem_khoi_hanh = d.ma_diem_khoi_hanh) AS n FROM diem_khoi_hanh d ORDER BY d.ten_diem')->fetchAll();
$nhom = $pdo->query('SELECT g.*, (SELECT COUNT(*) FROM tour_nhom x WHERE x.ma_nhom_tour = g.ma_nhom_tour) AS n FROM nhom_tour g ORDER BY g.thu_tu, g.ma_nhom_tour')->fetchAll();
$tour_ds = $pdo->query('SELECT ma_tour, ten_tour FROM tours ORDER BY ten_tour')->fetchAll();
$gan = [];
foreach ($pdo->query('SELECT ma_nhom_tour, ma_tour FROM tour_nhom')->fetchAll() as $r) { $gan[(int)$r['ma_nhom_tour']][] = (int)$r['ma_tour']; }
$o = fn(string $k, $mac = '') => e((string)($old[$k] ?? $mac));
$loi = fn(string $k) => isset($errors[$k]) ? '<div class="adm-field-error">' . e($errors[$k]) . '</div>' : '';
$nut_xoa = function (string $action, int $id, string $ten, int $n) use ($tab) {
    return '<form method="post" action="admin_danh_muc_tour.php?tab=' . e($tab) . '">' . csrf_field() . '<input type="hidden" name="action" value="' . e($action) . '"><input type="hidden" name="id" value="' . $id . '">'
        . '<button type="submit" class="adm-icon-btn delete" aria-label="Xóa" title="' . ($n > 0 ? 'Đang được sử dụng, chưa thể xóa' : 'Xóa') . '" data-adm-confirm="Bạn có chắc chắn muốn xóa" data-adm-name="' . e($ten) . '"><i class="bi bi-trash"></i></button></form>';
};

// Giao diện: Views/admin/danh_muc_tour.php
require VIEW_PATH . '/admin/danh_muc_tour.php';
