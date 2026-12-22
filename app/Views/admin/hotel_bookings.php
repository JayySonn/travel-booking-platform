<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($adm_title) ?> - Quản trị Miền Tây Travel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .adm-notice { display: flex; gap: .7rem; align-items: flex-start; background: #EFF6FF; border: 1px solid #BFDBFE; color: #1E3A8A; border-radius: 12px; padding: .8rem 1rem; margin-bottom: 1.1rem; font-size: .88rem; line-height: 1.5; }
        .adm-notice i { font-size: 1.15rem; margin-top: .1rem; }
        .adm-notice.is-warn { background: #FFFBEB; border-color: #FDE68A; color: #78350F; }
        .adm-stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
        .adm-stat-link { text-decoration: none; color: inherit; transition: box-shadow .15s ease, border-color .15s ease; }
        .adm-stat-link:hover { border-color: #93C5FD; box-shadow: 0 4px 14px rgba(15,23,42,.08); }
        .adm-stat-link.is-on { border-color: var(--blue, #00558F); box-shadow: 0 0 0 2px rgba(0,85,143,.15); }
        .adm-datefilter { display: inline-flex; align-items: center; gap: .4rem; font-size: .84rem; color: var(--adm-muted); }
        .adm-toolbar .adm-datefilter .form-control { min-width: 140px; }
        .bk-info dt { color: var(--adm-muted); font-weight: 600; font-size: .76rem; text-transform: uppercase; letter-spacing: .04em; }
        .bk-info dd { margin-bottom: .85rem; overflow-wrap: anywhere; }
        .bk-sec { font-size: .95rem; font-weight: 700; margin: 0 0 .8rem; color: #0F172A; }
        .bk-sec + .bk-sec, .bk-divider { margin-top: 1.1rem; }
        .bk-actions { display: flex; flex-wrap: wrap; gap: .6rem; }
        .bk-actions form { margin: 0; }
        .adm-btn.adm-btn-outline-danger { background: #fff; color: #B91C1C; border-color: #FECACA; }
        .adm-btn.adm-btn-outline-danger:hover { background: #DC2626; border-color: #DC2626; color: #fff; }
        .bk-note { white-space: pre-wrap; }
    </style>
</head>
<body>
<?php include VIEW_PATH . '/layouts/navbar_admin.php'; ?>
<main class="adm-page">

<div class="adm-notice" role="note">
    <i class="bi bi-info-circle-fill"></i>
    <div><strong>Đơn đặt phòng có thanh toán.</strong> Khách chọn tiền mặt, VNPay hoặc chuyển khoản khi đặt. Đơn VNPay tự ghi nhận thanh toán; đơn tiền mặt/chuyển khoản chỉ chuyển “Đã thanh toán” khi nhân viên bấm “Xác nhận đã thu tiền”. Duyệt đơn không tự coi là đã thu tiền. Nên liên hệ khách sạn xác nhận còn phòng trước khi chuyển sang “Đã xác nhận”.</div>
</div>

<?php if (!$detail): ?>
    <div class="adm-page-head">
        <div>
            <h2>Danh sách yêu cầu đặt phòng</h2>
            <p>Đơn khách đặt từ trang khách sạn. Tổng tiền = giá phòng mỗi đêm × số đêm × số phòng tại thời điểm đặt.</p>
        </div>
    </div>

    <div class="adm-stat-grid">
        <?php foreach ($HB_STATUS as $name => $meta):
            $on = (($params['status'] ?? '') === $name);
            $link_params = $params; if ($on) { unset($link_params['status']); } else { $link_params['status'] = $name; } ?>
            <a class="adm-stat adm-stat-link<?= $on ? ' is-on' : '' ?>" href="<?= h(list_url($SELF, $link_params)) ?>" aria-label="Lọc: <?= h($name) ?>">
                <span class="adm-stat-icon"><i class="bi <?= h($meta[1]) ?>"></i></span>
                <div><div class="adm-stat-value"><?= (int)($counts[$name] ?? 0) ?></div><div class="adm-stat-label"><?= h($name) ?></div></div>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="adm-card p-0">
        <div class="p-3">
            <div class="adm-toolbar">
                <form method="get" action="<?= h($SELF) ?>">
                    <div class="adm-search"><i class="bi bi-search"></i><input class="form-control" type="search" name="q" value="<?= h($params['q'] ?? '') ?>" placeholder="Tìm mã #, tên, SĐT, email, khách sạn…" aria-label="Từ khóa"></div>
                    <select class="form-select" name="status" aria-label="Trạng thái">
                        <option value="">Mọi trạng thái</option>
                        <?php foreach ($HB_STATUS as $name => $meta): ?><option value="<?= h($name) ?>" <?= (($params['status'] ?? '') === $name) ? 'selected' : '' ?>><?= h($name) ?></option><?php endforeach; ?>
                    </select>
                    <select class="form-select" name="hotel_id" aria-label="Khách sạn">
                        <option value="">Mọi khách sạn</option>
                        <?php foreach ($hotel_opts as $ho): ?><option value="<?= (int)$ho['ma_khach_san'] ?>" <?= (($params['hotel_id'] ?? '') === (string)$ho['ma_khach_san']) ? 'selected' : '' ?>><?= h($ho['ten_khach_san']) ?></option><?php endforeach; ?>
                    </select>
                    <span class="adm-datefilter">Ngày gửi từ <input class="form-control" type="date" name="from" value="<?= h($params['from'] ?? '') ?>" aria-label="Từ ngày"> đến <input class="form-control" type="date" name="to" value="<?= h($params['to'] ?? '') ?>" aria-label="Đến ngày"></span>
                    <button class="adm-btn adm-btn-primary" type="submit"><i class="bi bi-funnel"></i> Lọc</button>
                    <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>">Xóa lọc</a>
                </form>
            </div>
        </div>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr>
                    <th>Mã</th><th>Khách hàng</th><th>Khách sạn / Phòng</th><th>Nhận – trả phòng</th><th>Phòng / Khách</th><th class="col-num">Tổng tiền</th><th>Trạng thái</th><th>Ngày gửi</th><th class="col-actions">Thao tác</th>
                </tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="9"><div class="adm-empty"><i class="bi bi-inbox"></i><strong>Chưa có yêu cầu đặt phòng nào</strong>Yêu cầu sẽ xuất hiện tại đây khi khách gửi từ trang khách sạn.</div></td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r):
                    $sm = $HB_STATUS[$r['trang_thai']] ?? ['muted', 'bi-dash-circle'];
                    $pm = $HB_PAY[$r['trang_thai_thanh_toan']] ?? ['muted', 'bi-dash-circle']; ?>
                    <tr>
                        <td><a class="fw-bold text-decoration-none" href="<?= h($SELF) ?>?view=<?= (int)$r['ma_don_dat_phong'] ?>">#<?= (int)$r['ma_don_dat_phong'] ?></a></td>
                        <td><div class="adm-cell-title"><?= h($r['ten_khach_hang']) ?></div>
                            <div class="adm-cell-sub"><a class="text-reset" href="tel:<?= h(preg_replace('/[^0-9+]/', '', $r['so_dien_thoai'])) ?>"><?= h($r['so_dien_thoai']) ?></a></div>
                            <?php if ($r['email']): ?><div class="adm-cell-sub"><a class="text-reset" href="mailto:<?= h($r['email']) ?>"><?= h($r['email']) ?></a></div><?php endif; ?></td>
                        <td><div class="adm-cell-title adm-clamp"><?= h($r['ten_khach_san'] ?? '(đã xóa)') ?></div><div class="adm-cell-sub"><?= h($r['ten_loai_phong'] ?? '—') ?></div></td>
                        <td><div><?= h(dmy($r['ngay_nhan_phong'])) ?> → <?= h(dmy($r['ngay_tra_phong'])) ?></div><div class="adm-cell-sub"><?= (int)$r['tong_so_dem'] ?> đêm</div></td>
                        <td><?= (int)$r['so_phong'] ?> phòng<div class="adm-cell-sub"><?= (int)$r['so_khach'] ?> khách</div></td>
                        <td class="col-num"><?= h(money($r['tong_tien'])) ?></td>
                        <td><?= adm_badge($sm[0], $r['trang_thai'], $sm[1]) ?><div class="mt-1"><?= adm_badge($pm[0], $r['trang_thai_thanh_toan'], $pm[1]) ?></div></td>
                        <td><?= h(dmyhi($r['ngay_tao'])) ?></td>
                        <td class="col-actions"><div class="adm-actions">
                            <a class="adm-icon-btn view" title="Xem chi tiết &amp; xử lý" aria-label="Xem yêu cầu #<?= (int)$r['ma_don_dat_phong'] ?>" href="<?= h($SELF) ?>?view=<?= (int)$r['ma_don_dat_phong'] ?>"><i class="bi bi-eye"></i></a>
                            <?php if ($r['trang_thai'] === 'Đã hủy'): ?>
                            <form method="post" action="<?= h($SELF) ?>">
                                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                                <input type="hidden" name="do" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$r['ma_don_dat_phong'] ?>">
                                <input type="hidden" name="back" value="<?= h($back_q) ?>">
                                <input type="hidden" name="back_page" value="<?= $page ?>">
                                <button type="submit" class="adm-icon-btn delete" title="Xóa yêu cầu đã hủy" aria-label="Xóa yêu cầu #<?= (int)$r['ma_don_dat_phong'] ?>" data-adm-confirm="Xóa vĩnh viễn yêu cầu đặt phòng đã hủy. Bạn có chắc chắn muốn xóa" data-adm-name="#<?= (int)$r['ma_don_dat_phong'] ?> - <?= h($r['ten_khach_hang']) ?>"><i class="bi bi-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="adm-table-foot">
            <span><?= $total ? 'Hiển thị ' . (($page - 1) * $PER_PAGE + 1) . '–' . (($page - 1) * $PER_PAGE + count($rows)) . ' / tổng ' . $total . ' yêu cầu' : 'Không có kết quả' ?></span>
            <?= adm_pagination($page, $total_pages, $params) ?>
        </div>
    </div>

<?php else:
    $d = $detail;
    $sm = $HB_STATUS[$d['trang_thai']] ?? ['muted', 'bi-dash-circle'];
    $pm = $HB_PAY[$d['trang_thai_thanh_toan']] ?? ['muted', 'bi-dash-circle'];
    $next = $HB_FLOW[$d['trang_thai']] ?? []; ?>
    <div class="adm-page-head">
        <div><h2>Yêu cầu đặt phòng #<?= (int)$d['ma_don_dat_phong'] ?></h2><p>Gửi lúc <?= h(dmyhi($d['ngay_tao'])) ?></p></div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-ghost" href="<?= h($SELF) ?>"><i class="bi bi-arrow-left"></i> Danh sách</a>
            <?php if ($d['trang_thai'] === 'Đã hủy'): ?>
            <form method="post" action="<?= h($SELF) ?>" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                <input type="hidden" name="do" value="delete">
                <input type="hidden" name="id" value="<?= (int)$d['ma_don_dat_phong'] ?>">
                <input type="hidden" name="from" value="detail">
                <button type="submit" class="adm-btn adm-btn-outline-danger" data-adm-confirm="Xóa vĩnh viễn yêu cầu đặt phòng đã hủy. Bạn có chắc chắn muốn xóa" data-adm-name="#<?= (int)$d['ma_don_dat_phong'] ?> - <?= h($d['ten_khach_hang']) ?>"><i class="bi bi-trash"></i> Xóa yêu cầu</button>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="adm-card h-100">
                <h3 class="bk-sec"><i class="bi bi-person"></i> Khách hàng</h3>
                <dl class="bk-info row mb-0">
                    <div class="col-sm-6"><dt>Họ tên</dt><dd><?= h($d['ten_khach_hang']) ?></dd></div>
                    <div class="col-sm-6"><dt>Điện thoại</dt><dd><a href="tel:<?= h(preg_replace('/[^0-9+]/', '', $d['so_dien_thoai'])) ?>"><i class="bi bi-telephone"></i> <?= h($d['so_dien_thoai']) ?></a></dd></div>
                    <div class="col-sm-6"><dt>Email</dt><dd><?= $d['email'] ? '<a href="mailto:' . h($d['email']) . '"><i class="bi bi-envelope"></i> ' . h($d['email']) . '</a>' : '—' ?></dd></div>
                    <div class="col-sm-6"><dt>Tài khoản website</dt><dd><?= $d['ma_nguoi_dung'] ? 'Thành viên #' . (int)$d['ma_nguoi_dung'] : 'Khách vãng lai' ?></dd></div>
                </dl>
                <h3 class="bk-sec bk-divider"><i class="bi bi-building"></i> Khách sạn & lưu trú</h3>
                <dl class="bk-info row mb-0">
                    <div class="col-sm-6"><dt>Khách sạn</dt><dd><?php if ($d['ten_khach_san']): ?><a href="admin_hotels.php?hotel_id=<?= (int)$d['ma_khach_san'] ?>"><?= h($d['ten_khach_san']) ?></a><br><small class="text-muted"><?= h($d['ma_so']) ?></small><?php else: ?>—<?php endif; ?></dd></div>
                    <div class="col-sm-6"><dt>Loại phòng</dt><dd><?= h($d['ten_loai_phong'] ?? '—') ?><?php if ($d['gia_moi_dem'] !== null): ?><br><small class="text-muted">Giá hiện tại: <?= h(money($d['gia_moi_dem'])) ?> / đêm</small><?php endif; ?></dd></div>
                    <div class="col-sm-4"><dt>Nhận phòng</dt><dd><?= h(dmy($d['ngay_nhan_phong'])) ?></dd></div>
                    <div class="col-sm-4"><dt>Trả phòng</dt><dd><?= h(dmy($d['ngay_tra_phong'])) ?></dd></div>
                    <div class="col-sm-4"><dt>Số đêm</dt><dd><?= (int)$d['tong_so_dem'] ?></dd></div>
                    <div class="col-sm-4"><dt>Số phòng</dt><dd><?= (int)$d['so_phong'] ?></dd></div>
                    <div class="col-sm-4"><dt>Số khách</dt><dd><?= (int)$d['so_khach'] ?></dd></div>
                    <div class="col-sm-4"><dt>Tổng tiền</dt><dd class="fw-bold"><?= h(money($d['tong_tien'])) ?></dd></div>
                </dl>
                <div class="adm-help">Tổng tiền tính theo giá phòng lúc khách đặt (giá mỗi đêm × số đêm × số phòng).</div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="adm-card">
                <h3 class="bk-sec"><i class="bi bi-diagram-3"></i> Trạng thái xử lý</h3>
                <div class="mb-3"><?= adm_badge($sm[0], $d['trang_thai'], $sm[1]) ?></div>
                <?php if ($next): ?>
                    <div class="bk-actions">
                    <?php foreach ($next as $to):
                        $cancel = ($to === 'Đã hủy');
                        $msgs = [
                            'Đã xác nhận' => 'Chỉ xác nhận khi bạn đã liên hệ khách sạn và chắc chắn còn phòng cho yêu cầu',
                            'Hoàn thành' => 'Xác nhận khách đã lưu trú xong và hoàn tất yêu cầu',
                            'Đã hủy' => 'Hủy yêu cầu đặt phòng. Sau khi hủy sẽ không thể chuyển lại trạng thái khác',
                        ]; ?>
                        <?php if ($cancel && (string)$d['trang_thai_thanh_toan'] === 'Đã thanh toán'): ?>
                            <a class="adm-btn adm-btn-outline-danger" href="admin_hoan_tien.php?loai=phong&amp;don=<?= (int)$d['ma_don_dat_phong'] ?>"><i class="bi bi-x-circle"></i> Hủy &amp; hoàn tiền</a>
                        <?php continue; endif; ?>
                        <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_dat_phong'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                            <input type="hidden" name="do" value="status">
                            <input type="hidden" name="id" value="<?= (int)$d['ma_don_dat_phong'] ?>">
                            <input type="hidden" name="to" value="<?= h($to) ?>">
                            <button type="submit" class="adm-btn <?= $cancel ? 'adm-btn-outline-danger' : 'adm-btn-primary' ?>"
                                data-adm-confirm="<?= h($msgs[$to] ?? 'Chuyển trạng thái yêu cầu') ?>" data-adm-name="#<?= (int)$d['ma_don_dat_phong'] ?>"
                                data-adm-title="<?= $cancel ? 'Hủy yêu cầu' : 'Chuyển sang “' . h($to) . '”' ?>" data-adm-ok="<?= $cancel ? 'Hủy yêu cầu' : 'Xác nhận' ?>" data-adm-tone="<?= $cancel ? 'danger' : 'primary' ?>">
                                <i class="bi <?= $cancel ? 'bi-x-circle' : 'bi-check2-circle' ?>"></i> <?= $cancel ? 'Hủy yêu cầu' : 'Chuyển sang “' . h($to) . '”' ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                    </div>
                    <div class="adm-help mt-2">Luồng hợp lệ: Chờ xác nhận → Đã xác nhận → Hoàn thành; có thể hủy trước khi hoàn thành.</div>
                <?php else: ?>
                    <div class="adm-help">Yêu cầu đang ở trạng thái cuối, không thể chuyển trạng thái nữa.</div>
                <?php endif; ?>
            </div>

            <div class="adm-card">
                <h3 class="bk-sec"><i class="bi bi-wallet2"></i> Thanh toán</h3>
                <?php
                $pt_don = (string)($d['phuong_thuc_thanh_toan'] ?? 'Tiền mặt');
                $pay_now = (string)$d['trang_thai_thanh_toan'];
                $pmeta = $HB_PAY[$pay_now] ?? ['muted', 'bi-dash-circle'];
                $thu_tay = in_array($pt_don, ['Tiền mặt', 'Chuyển khoản', 'BANK_TRANSFER'], true);
                $nhan_gd = ['Paid' => 'Thành công', 'Pending' => 'Đang chờ', 'Failed' => 'Thất bại', 'Cancelled' => 'Đã hủy', 'Refunded' => 'Đã hoàn tiền']; ?>
                <dl class="bk-info row mb-2">
                    <div class="col-sm-6"><dt>Phương thức</dt><dd><?= h($pt_don) ?></dd></div>
                    <div class="col-sm-6"><dt>Số tiền phải thu</dt><dd class="fw-bold"><?= h(money($d['tong_tien'])) ?></dd></div>
                    <div class="col-sm-6"><dt>Trạng thái thanh toán</dt><dd><?= adm_badge($pmeta[0], $pay_now, $pmeta[1]) ?></dd></div>
                    <?php if (!empty($d['han_giu_cho']) && $pay_now !== 'Đã thanh toán' && $d['trang_thai'] !== 'Đã hủy'): ?><div class="col-sm-6"><dt>Giữ phòng đến</dt><dd><?= h(dmyhi($d['han_giu_cho'])) ?></dd></div><?php endif; ?>
                </dl>
                <?php if ($detail_gd): ?>
                <div class="adm-table-wrap mb-2"><table class="adm-table">
                    <thead><tr><th>Mã giao dịch</th><th class="col-num">Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>
                    <tbody><?php foreach ($detail_gd as $g): ?>
                        <tr><td class="bk-mono"><?= h($g['ma_don_hang']) ?></td><td class="col-num"><?= h(money($g['so_tien'])) ?></td><td><?= h($nhan_gd[$g['trang_thai']] ?? $g['trang_thai']) ?></td><td><?= h(dmyhi($g['thoi_gian_thanh_toan'] ?: $g['ngay_tao'])) ?></td></tr>
                    <?php endforeach; ?></tbody>
                </table></div>
                <?php endif; ?>
                <div class="bk-actions">
                    <?php if ($d['trang_thai'] !== 'Đã hủy' && in_array($pay_now, TT_THANH_TOAN_CHUA_THU, true) && $thu_tay): ?>
                    <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_dat_phong'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="payment"><input type="hidden" name="id" value="<?= (int)$d['ma_don_dat_phong'] ?>"><input type="hidden" name="payment" value="Đã thanh toán">
                        <button type="submit" class="adm-btn adm-btn-primary" data-adm-confirm="Xác nhận đã nhận đủ <?= h(money($d['tong_tien'])) ?> (<?= h($pt_don) ?>) cho đơn" data-adm-name="#<?= (int)$d['ma_don_dat_phong'] ?>" data-adm-title="Xác nhận đã thu tiền" data-adm-ok="Đã thu tiền" data-adm-tone="primary"><i class="bi bi-cash-coin"></i> Xác nhận đã thu tiền</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($d['trang_thai'] === 'Đã hủy' && strpos((string)($d['ly_do_huy'] ?? ''), 'Hết hạn giữ chỗ') === 0 && in_array($pay_now, TT_THANH_TOAN_CHUA_THU, true) && da_bao_chuyen_khoan('phong', (int)$d['ma_don_dat_phong'])): ?>
                    <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_dat_phong'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="restore_collect"><input type="hidden" name="id" value="<?= (int)$d['ma_don_dat_phong'] ?>">
                        <button type="submit" class="adm-btn adm-btn-primary" data-adm-confirm="Khách đã báo chuyển khoản nhưng đơn tự hủy do quá hạn. Xác nhận ĐÃ NHẬN tiền, khôi phục đơn (nếu còn chỗ) và ghi nhận đã thu cho đơn" data-adm-name="#<?= (int)$d['ma_don_dat_phong'] ?>" data-adm-title="Khôi phục đơn và xác nhận đã thu" data-adm-ok="Khôi phục và xác nhận" data-adm-tone="primary"><i class="bi bi-arrow-counterclockwise"></i> Khôi phục và xác nhận đã thu</button>
                    </form>
                    <?php endif; ?>
                    <?php if ($d['trang_thai'] !== 'Đã hủy' && $pay_now === TT_TT_CHO_XAC_NHAN): ?>
                    <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_dat_phong'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>"><input type="hidden" name="do" value="payment"><input type="hidden" name="id" value="<?= (int)$d['ma_don_dat_phong'] ?>"><input type="hidden" name="payment" value="Thanh toán không hợp lệ">
                        <button type="submit" class="adm-btn adm-btn-outline-danger" data-adm-confirm="Chưa nhận được tiền hoặc khoản chuyển không khớp: đánh dấu thanh toán KHÔNG hợp lệ (khách được chuyển lại) cho đơn" data-adm-name="#<?= (int)$d['ma_don_dat_phong'] ?>" data-adm-title="Từ chối xác nhận thanh toán" data-adm-ok="Từ chối" data-adm-tone="danger"><i class="bi bi-slash-circle"></i> Từ chối xác nhận</button>
                    </form>
                    <?php endif; ?>
                   <?php if ($pay_now === 'Đã thanh toán' && (string)$d['trang_thai'] !== 'Hoàn thành'): ?>
                    <a class="adm-btn adm-btn-outline-danger" href="admin_hoan_tien.php?loai=phong&amp;don=<?= (int)$d['ma_don_dat_phong'] ?>"><i class="bi bi-arrow-counterclockwise"></i> Hủy đơn &amp; hoàn tiền</a>
                    <?php endif; ?>
                </div>
                <div class="adm-help mt-2">Đơn VNPay tự chuyển “Đã thanh toán” khi VNPay xác nhận hợp lệ. Đơn tiền mặt hoặc chuyển khoản chỉ chuyển khi nhân viên bấm “Xác nhận đã thu tiền” sau khi nhận được tiền. Duyệt đơn không tự coi là đã thu tiền.</div>
            </div>

            <div class="adm-card">
                <h3 class="bk-sec"><i class="bi bi-journal-text"></i> Ghi chú</h3>
                <form method="post" action="<?= h($SELF) ?>?view=<?= (int)$d['ma_don_dat_phong'] ?>">
                    <input type="hidden" name="csrf_token" value="<?= h($csrf) ?>">
                    <input type="hidden" name="do" value="note">
                    <input type="hidden" name="id" value="<?= (int)$d['ma_don_dat_phong'] ?>">
                    <label class="adm-label" for="note">Nội dung ghi chú</label>
                    <textarea class="form-control" id="note" name="note" rows="4" maxlength="5000"><?= h($d['ghi_chu']) ?></textarea>
                    <div class="adm-help">Chỉ nhân viên xem được. Ô này có thể chứa lời nhắn khách gửi kèm khi đặt; hãy bổ sung thay vì xóa.</div>
                    <div class="adm-form-actions" style="margin-top:.9rem;padding-top:.9rem"><button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-check2"></i> Lưu ghi chú</button></div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
