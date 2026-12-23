<?php
/**
 * app/Views/components/tour_form.php — GIAO DIỆN — HTML các trường mở rộng của form tour.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/** HTML các ô nhập mở rộng (đặt trong lưới .adm-form-grid của form tour). */
function tour_form_mo_rong_html(PDO $pdo, array $f, array $errors): string
{
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $inv = fn($k) => isset($errors[$k]) ? ' is-invalid' : '';
    $loi = fn($k) => isset($errors[$k]) ? '<div class="adm-field-error">' . $e($errors[$k]) . '</div>' : '';
    $dd = $pdo->query('SELECT ma_diem_den, ten_diem_den, mien FROM diem_den WHERE trang_thai = 1 ORDER BY mien, ten_diem_den')->fetchAll();
    $xp = $pdo->query('SELECT ma_diem_khoi_hanh, ten_diem FROM diem_khoi_hanh WHERE trang_thai = 1 ORDER BY ten_diem')->fetchAll();
    $pt = ['xe' => 'Ô tô', 'may_bay' => 'Máy bay', 'tau' => 'Tàu hỏa', 'xe_may_bay' => 'Xe + Máy bay'];
    ob_start(); ?>
                <div class="col-12"><hr class="my-1"><strong class="small text-uppercase text-muted">Hiển thị trên trang chủ &amp; bộ lọc</strong></div>
                <div class="col-3">
                    <label class="adm-label required" for="ma_diem_den">Điểm đến (chuẩn hóa)</label>
                    <select class="form-select<?= $inv('ma_diem_den') ?>" id="ma_diem_den" name="ma_diem_den" required>
                        <option value="">-- Chưa chọn --</option>
                        <?php foreach ($dd as $r): ?><option value="<?= (int)$r['ma_diem_den'] ?>"<?= (string)$f['ma_diem_den'] === (string)$r['ma_diem_den'] ? ' selected' : '' ?>><?= $e($r['ten_diem_den']) ?> (Miền <?= $e($r['mien']) ?>)</option><?php endforeach; ?>
                    </select>
                    <?= $loi('ma_diem_den') ?>
                    <div class="adm-help">Chọn để tour xuất hiện trong menu Tour và bộ lọc điểm đến. Chưa có? Mở <a href="admin_danh_muc_tour.php" target="_blank" rel="noopener">Điểm đến &amp; nhóm tour</a> để thêm trước.</div>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="ma_diem_khoi_hanh">Điểm khởi hành (chuẩn hóa)</label>
                    <select class="form-select<?= $inv('ma_diem_khoi_hanh') ?>" id="ma_diem_khoi_hanh" name="ma_diem_khoi_hanh" required>
                        <option value="">-- Chưa chọn --</option>
                        <?php foreach ($xp as $r): ?><option value="<?= (int)$r['ma_diem_khoi_hanh'] ?>"<?= (string)$f['ma_diem_khoi_hanh'] === (string)$r['ma_diem_khoi_hanh'] ? ' selected' : '' ?>><?= $e($r['ten_diem']) ?></option><?php endforeach; ?>
                    </select>
                    <?= $loi('ma_diem_khoi_hanh') ?>
                </div>
                <div class="col-3">
                    <label class="adm-label" for="phuong_tien">Phương tiện</label>
                    <select class="form-select<?= $inv('phuong_tien') ?>" id="phuong_tien" name="phuong_tien">
                        <?php foreach ($pt as $k => $nhan): ?><option value="<?= $e($k) ?>"<?= $f['phuong_tien'] === $k ? ' selected' : '' ?>><?= $e($nhan) ?></option><?php endforeach; ?>
                    </select>
                    <?= $loi('phuong_tien') ?>
                </div>
                <div class="col-3">
                    <label class="adm-label" for="gia_goc">Giá gốc (VNĐ)</label>
                    <input type="text" class="form-control<?= $inv('gia_goc') ?>" id="gia_goc" name="gia_goc" inputmode="numeric" autocomplete="off" value="<?= $e($f['gia_goc']) ?>" placeholder="Để trống nếu không giảm giá">
                    <?= $loi('gia_goc') ?>
                    <div class="adm-help">Phải lớn hơn hoặc bằng giá bán. % giảm do hệ thống tự tính (tối đa 90%).</div>
                </div>
                <div class="col-3">
                    <label class="adm-label required" for="so_ngay">Số ngày</label>
                    <input type="number" class="form-control<?= $inv('so_ngay') ?>" id="so_ngay" name="so_ngay" min="1" max="60" required value="<?= $e($f['so_ngay']) ?>">
                    <?= $loi('so_ngay') ?>
                </div>
                <div class="col-3">
                    <label class="adm-label" for="so_dem">Số đêm</label>
                    <input type="number" class="form-control<?= $inv('so_dem') ?>" id="so_dem" name="so_dem" min="0" max="60" value="<?= $e($f['so_dem']) ?>">
                    <?= $loi('so_dem') ?>
                </div>
                <div class="col-6">
                    <label class="adm-label" for="noi_bat">Nhãn nổi bật</label>
                    <input type="text" class="form-control<?= $inv('noi_bat') ?>" id="noi_bat" name="noi_bat" maxlength="100" value="<?= $e($f['noi_bat']) ?>" placeholder="VD: Tặng vé tham quan">
                    <?= $loi('noi_bat') ?>
                    <div class="adm-help">Hiện trên thẻ tour; tour có nhãn được ưu tiên ở tab "Nổi bật".</div>
                </div>
<?php
    return (string)ob_get_clean();
}
