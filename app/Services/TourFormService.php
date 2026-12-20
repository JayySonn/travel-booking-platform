<?php
/**
 * app/Services/TourFormService.php — TẦNG NGHIỆP VỤ — đọc và kiểm tra các trường mở rộng của form tour.
 * (Tách từ tệp cũ khi tái cấu trúc MVC + layered; mã giữ nguyên, chỉ đổi nơi đặt.)
 */



/* ═══════════════════════════════════════════════════════════════
 * FORM TOUR (ADMIN) – CÁC TRƯỜNG GIAI ĐOẠN 5: điểm đến/khởi hành chuẩn hóa, số ngày đêm, phương tiện, giá gốc, nhãn nổi bật
 * Dùng chung cho admin_add_tour.php và admin_edit_tour.php.
 * ═══════════════════════════════════════════════════════════════ */

/** Giá trị ban đầu của các trường mở rộng (từ dòng tour khi sửa, hoặc mặc định khi thêm). @return array<string,string> */
function tour_form_mo_rong_doc(?array $tour = null): array
{
    $t = $tour ?? [];
    return [
        'ma_diem_den' => (string)($t['ma_diem_den'] ?? ''),
        'ma_diem_khoi_hanh' => (string)($t['ma_diem_khoi_hanh'] ?? ''),
        'so_ngay' => (string)($t['so_ngay'] ?? ''),
        'so_dem' => (string)($t['so_dem'] ?? ''),
        'phuong_tien' => (string)($t['phuong_tien'] ?? 'xe'),
        'gia_goc' => (isset($t['gia_goc']) && $t['gia_goc'] !== null) ? number_format((float)$t['gia_goc'], 0, '', '.') : '',
        'noi_bat' => (string)($t['noi_bat'] ?? ''),
    ];
}

/**
 * Kiểm tra các trường mở rộng ở SERVER. % giảm KHÔNG nhận từ form: luôn tính lại từ giá gốc và giá bán (tối đa 90%).
 * @return array{errors:array<string,string>,v:array<string,mixed>}
 */
function tour_form_mo_rong_kiem_tra(PDO $pdo, array $f, float $gia_ban, string $mien): array
{
    $err = [];
    $v = ['ma_diem_den' => null, 'ma_diem_khoi_hanh' => null, 'so_ngay' => null, 'so_dem' => null, 'phuong_tien' => 'xe', 'gia_goc' => null, 'phan_tram_giam' => 0, 'noi_bat' => null, 'ten_diem_den' => '', 'ten_xp' => ''];

    $dd = (int)($f['ma_diem_den'] ?? 0);
    if ($dd > 0) {
        $s = $pdo->prepare('SELECT ten_diem_den, mien FROM diem_den WHERE ma_diem_den = ?'); $s->execute([$dd]); $r = $s->fetch();
        if (!$r) { $err['ma_diem_den'] = 'Điểm đến không hợp lệ.'; }
        elseif ($mien !== '' && $r['mien'] !== $mien) { $err['ma_diem_den'] = '"' . $r['ten_diem_den'] . '" thuộc Miền ' . $r['mien'] . ', không khớp vùng miền đã chọn.'; }
        else { $v['ma_diem_den'] = $dd; $v['ten_diem_den'] = $r['ten_diem_den']; }
    }
    $xp = (int)($f['ma_diem_khoi_hanh'] ?? 0);
    if ($xp > 0) {
        $s = $pdo->prepare('SELECT ten_diem FROM diem_khoi_hanh WHERE ma_diem_khoi_hanh = ?'); $s->execute([$xp]); $r = $s->fetch();
        if (!$r) { $err['ma_diem_khoi_hanh'] = 'Điểm khởi hành không hợp lệ.'; }
        else { $v['ma_diem_khoi_hanh'] = $xp; $v['ten_xp'] = $r['ten_diem']; }
    }
    foreach (['so_ngay' => [1, 60, 'Số ngày'], 'so_dem' => [0, 60, 'Số đêm']] as $k => [$min, $max, $nhan]) {
        $raw = trim((string)($f[$k] ?? ''));
        if ($raw === '') { continue; }
        $n = filter_var($raw, FILTER_VALIDATE_INT);
        if ($n === false || $n < $min || $n > $max) { $err[$k] = "$nhan phải là số nguyên từ $min đến $max."; } else { $v[$k] = $n; }
    }
    if ($v['so_ngay'] !== null && $v['so_dem'] !== null && $v['so_dem'] > $v['so_ngay']) { $err['so_dem'] = 'Số đêm không được lớn hơn số ngày.'; }
    $pt = (string)($f['phuong_tien'] ?? '');
    if ($pt === '') { $pt = 'xe'; }   // không gửi trường này => mặc định ô tô
    if (!in_array($pt, ['xe', 'may_bay', 'tau', 'xe_may_bay'], true)) { $err['phuong_tien'] = 'Phương tiện không hợp lệ.'; }
    else { $v['phuong_tien'] = $pt; }

    $raw = preg_replace('/[^\d]/', '', (string)($f['gia_goc'] ?? '')) ?? '';
    if (trim((string)($f['gia_goc'] ?? '')) !== '') {
        $goc = ($raw !== '') ? (float)$raw : 0;
        if ($goc <= 0) { $err['gia_goc'] = 'Giá gốc phải là số nguyên dương (hoặc để trống nếu không giảm giá).'; }
        elseif ($goc > VRules::PRICE_MAX) { $err['gia_goc'] = 'Giá gốc tối đa ' . number_format(VRules::PRICE_MAX, 0, ',', '.') . ' đ.'; }
        elseif ($gia_ban > 0 && $goc < $gia_ban) { $err['gia_goc'] = 'Giá gốc phải lớn hơn hoặc bằng giá bán (giá bán đang là ' . number_format($gia_ban, 0, ',', '.') . ' đ).'; }
        elseif ($gia_ban > 0 && $goc > $gia_ban) {
            $pt = (int)round((1 - $gia_ban / $goc) * 100);
            if ($pt > 90) { $err['gia_goc'] = 'Mức giảm tối đa 90% so với giá gốc. Hãy tăng giá bán hoặc giảm giá gốc.'; }
            else { $v['gia_goc'] = $goc; $v['phan_tram_giam'] = max(0, $pt); }
        }
    }
    $nb = trim((string)($f['noi_bat'] ?? ''));
    if (mb_strlen($nb, 'UTF-8') > 100) { $err['noi_bat'] = 'Nhãn nổi bật tối đa 100 ký tự.'; }
    elseif ($nb !== '') { $v['noi_bat'] = $nb; }
    return ['errors' => $err, 'v' => $v];
}
