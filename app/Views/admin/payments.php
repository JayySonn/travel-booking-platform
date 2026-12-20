<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lịch sử thanh toán - Quản trị</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .pay-stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.25rem; }
        .pay-stats .adm-stat-value { font-size: 1.3rem; overflow-wrap: anywhere; }
        .pay-mono { font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: .8rem; }
        .pay-dl { display: grid; grid-template-columns: 180px 1fr; gap: .55rem 1rem; margin: 0; }
        .pay-dl dt { color: var(--adm-muted); font-weight: 500; font-size: .85rem; }
        .pay-dl dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
        #payModal .modal-content { border: 0; border-radius: 16px; }
        #payModal .modal-header { border-bottom: 1px solid var(--adm-border); }
        @media (max-width: 1199.98px) { .pay-stats { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 575.98px) { .pay-stats { grid-template-columns: 1fr; } .pay-dl { grid-template-columns: 1fr; gap: .1rem; } .pay-dl dd { margin-bottom: .55rem; } }
    </style>
</head>
<body>
<?php $adm_title = 'Lịch sử thanh toán'; include VIEW_PATH . '/layouts/navbar_admin.php'; ?>

<main class="adm-page">
    <div class="adm-page-head">
        <div>
            <h2>Lịch sử thanh toán</h2>
            <p>Giao dịch của đơn tour, khách sạn và vé máy bay. Khách báo đã chuyển khoản thì đối chiếu và xác nhận hoặc từ chối ngay tại đây; giao dịch đã ghi nhận không sửa hay xóa được.</p>
        </div>
        <div class="adm-head-actions">
            <a class="adm-btn adm-btn-ghost" href="admin_bookings.php"><i class="bi bi-cart-check"></i> Đơn đặt tour</a>
            <a class="adm-btn adm-btn-ghost" href="admin_hotel_bookings.php"><i class="bi bi-door-open"></i> Đặt phòng</a>
            <a class="adm-btn adm-btn-ghost" href="admin_flight_requests.php"><i class="bi bi-airplane"></i> Vé máy bay</a>
            <a class="adm-btn adm-btn-primary" href="export_revenue.php?start_date=<?= urlencode($export_start) ?>&amp;end_date=<?= urlencode($export_end) ?>"
               title="Xuất báo cáo doanh thu từ <?= pay_e(date('d/m/Y', strtotime($export_start))) ?> đến <?= pay_e(date('d/m/Y', strtotime($export_end))) ?>">
                <i class="bi bi-file-earmark-excel"></i> Xuất Excel
            </a>
        </div>
    </div>

    <?php if ($load_error !== ''): ?>
        <div class="adm-alert-error" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> <?= pay_e($load_error) ?></div>
    <?php endif; ?>

    <div class="pay-stats">
        <div class="adm-stat">
            <span class="adm-stat-icon" style="background:#DCFCE7;color:#166534"><i class="bi bi-cash-stack"></i></span>
            <div><div class="adm-stat-value"><?= pay_e(pay_money($stat['paid_revenue'])) ?></div><div class="adm-stat-label">Doanh thu đã thu (theo bộ lọc)</div></div>
        </div>
        <div class="adm-stat">
            <span class="adm-stat-icon"><i class="bi bi-check-circle-fill"></i></span>
            <div><div class="adm-stat-value"><?= number_format((int)$stat['paid_count']) ?></div><div class="adm-stat-label">Giao dịch thành công</div></div>
        </div>
        <div class="adm-stat">
            <span class="adm-stat-icon" style="background:#FEF3C7;color:#92400E"><i class="bi bi-hourglass-split"></i></span>
            <div><div class="adm-stat-value"><?= number_format((int)$stat['pending_count']) ?></div><div class="adm-stat-label">Đang chờ xử lý</div></div>
        </div>
        <div class="adm-stat">
            <span class="adm-stat-icon" style="background:#FEE2E2;color:#991B1B"><i class="bi bi-x-circle-fill"></i></span>
            <div><div class="adm-stat-value"><?= number_format((int)$stat['failed_count']) ?></div><div class="adm-stat-label">Thất bại / Đã hủy</div></div>
        </div>
    </div>

    <div class="adm-card p-0">
        <div class="p-3 pb-0">
            <div class="adm-toolbar">
                <form method="get" action="admin_payments.php">
                    <?php if ($booking_filter > 0): ?><input type="hidden" name="booking" value="<?= $booking_filter ?>"><?php endif; ?>
                    <div class="adm-search">
                        <i class="bi bi-search"></i>
                        <input type="text" class="form-control" name="search" value="<?= pay_e($search) ?>" placeholder="Mã đơn, mã giao dịch, tên khách, SĐT..." aria-label="Tìm kiếm giao dịch">
                    </div>
                    <select class="form-select" name="method" aria-label="Phương thức">
                        <option value="">Mọi phương thức</option>
                        <?php foreach ($active_methods as $m): ?>
                            <option value="<?= pay_e($m['ma_so']) ?>" <?= $method_filter === $m['ma_so'] ? 'selected' : '' ?>><?= pay_e($m['ten_phuong_thuc']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select class="form-select" name="status" aria-label="Trạng thái giao dịch">
                        <option value="">Mọi trạng thái</option>
                        <option value="cho_xn" <?= $status_filter === 'cho_xn' ? 'selected' : '' ?>>Chờ xác nhận thanh toán (khách đã báo)</option>
                        <?php foreach ($PAY_STATUS as $code => $def): ?>
                            <option value="<?= pay_e($code) ?>" <?= $status_filter === $code ? 'selected' : '' ?>><?= pay_e($def[0]) ?> (<?= pay_e($code) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" class="form-control" name="start_date" value="<?= pay_e($start_date) ?>" aria-label="Từ ngày" title="Từ ngày">
                    <input type="date" class="form-control" name="end_date" value="<?= pay_e($end_date) ?>" aria-label="Đến ngày" title="Đến ngày">
                    <button type="submit" class="adm-btn adm-btn-primary"><i class="bi bi-funnel"></i> Lọc</button>
                    <?php if ($has_filter): ?><a class="adm-btn adm-btn-ghost" href="admin_payments.php">Xóa lọc</a><?php endif; ?>
                </form>
            </div>
        </div>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Giao dịch</th>
                        <th>Đơn / Khách hàng</th>
                        <th>Phương thức</th>
                        <th class="col-num">Số tiền</th>
                        <th>Thời gian</th>
                        <th>Trạng thái</th>
                        <th class="col-actions">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($rows): foreach ($rows as $row):
                    $pid = (int)$row['ma_thanh_toan'];
                    // Giao dịch gắn với đúng một loại đơn: tour, khách sạn hoặc vé máy bay
                    $loai_don = !empty($row['ma_don_dat_phong']) ? 'phong' : (!empty($row['ma_don_ve_may_bay']) ? 've' : 'tour');
                    $bid = (int)($loai_don === 'phong' ? $row['ma_don_dat_phong'] : ($loai_don === 've' ? $row['ma_don_ve_may_bay'] : $row['ma_don']));
                    $link_don = $PAY_LOAI[$loai_don][2] . $bid;
                    $ten_loai_don = $PAY_LOAI[$loai_don][0];
                    [$st_text, $st_tone, $st_icon] = $PAY_STATUS[$row['trang_thai']] ?? ['Không xác định', 'muted', 'bi-question-circle'];
                    // Chuyển khoản: khách đã báo mà nhân viên chưa đối chiếu / nhân viên đã từ chối
                    if ($row['trang_thai'] === 'Pending' && !empty($row['khach_bao_chuyen_luc'])) { [$st_text, $st_tone, $st_icon] = ['Chờ xác nhận thanh toán', 'warning', 'bi-bank']; }
                    if ($row['trang_thai'] === 'Failed' && !empty($row['ma_quan_tri_xu_ly'])) { [$st_text, $st_tone, $st_icon] = ['Thanh toán không hợp lệ', 'danger', 'bi-slash-circle']; }
                    $has_paid = !empty($row['thoi_gian_thanh_toan']);
                    $when = $has_paid ? $row['thoi_gian_thanh_toan'] : $row['ngay_tao'];
                    $cust_name = $row['BookingCustomerName'] ?: ($row['UserFullName'] ?: 'Khách vãng lai');
                    $cust_phone = $row['BookingPhone'] ?: ($row['UserPhone'] ?: '');
                    $is_vnpay = ($row['MethodCode'] ?? '') === 'VNPAY';
                    // Chuyển khoản khách đã báo, đơn chưa hủy và vẫn đang "Chờ xác nhận thanh toán": nhân viên đối chiếu được ngay tại đây
                    $cho_xn = $row['trang_thai'] === 'Pending' && !empty($row['khach_bao_chuyen_luc'])
                        && ($row['BookingPayStatus'] ?? '') === TT_TT_CHO_XAC_NHAN && ($row['BookingStatus'] ?? '') !== 'Đã hủy';
                    // Khách đã báo chuyển khoản rồi HỦY đơn (đơn đã hủy, chỗ đã trả): quản trị đối chiếu tài khoản, đã nhận tiền thì chuyển sang hoàn tiền
                    $huy_dc = $row['trang_thai'] === 'Pending' && !empty($row['khach_bao_chuyen_luc'])
                        && ($row['BookingPayStatus'] ?? '') === TT_TT_CHO_XAC_NHAN && ($row['BookingStatus'] ?? '') === 'Đã hủy'
                        && (string)($row['BookingCancelReason'] ?? '') === LY_DO_HUY_SAU_BAO;
                    if ($huy_dc) { [$st_text, $st_tone, $st_icon] = ['Khách đã hủy · chờ đối chiếu tiền', 'danger', 'bi-exclamation-triangle-fill']; }

                    $detail = [
                        'id' => $pid, 'booking' => $bid,
                        'loai_don' => $ten_loai_don, 'link' => $link_don, 'link_text' => ['tour' => 'Xem đơn tour', 'phong' => 'Xem đơn đặt phòng', 've' => 'Xem yêu cầu vé máy bay'][$loai_don],
                        'lbl_dv' => $PAY_LOAI[$loai_don][1], 'lbl_trang_thai' => $PAY_LOAI[$loai_don][3], 'lbl_ngay' => $PAY_LOAI[$loai_don][4],
                        'cho_xn' => $cho_xn, 'huy_dc' => $huy_dc,
                        'order_code' => (string)$row['ma_don_hang'],
                        'transaction' => (string)($row['ma_giao_dich'] ?? ''),
                        'provider' => (string)($row['ma_giao_dich_doi_tac'] ?? ''),
                        'amount' => pay_money($row['so_tien']),
                        'method' => (string)($row['ten_phuong_thuc'] ?? ''),
                        'bank' => (string)($row['ma_ngan_hang'] ?? ''),
                        'info' => (string)($row['noi_dung_giao_dich'] ?? ''),
                        'customer' => (string)$cust_name,
                        'phone' => (string)$cust_phone,
                        'email' => (string)($row['UserEmail'] ?? ''),
                        'tour' => (string)($row['ten_tour'] ?? ''),
                        'depart' => pay_dt($row['ngay_khoi_hanh'] ?? null, 'd/m/Y'),
                        'paid_at' => pay_dt($row['thoi_gian_thanh_toan']),
                        'created_at' => pay_dt($row['ngay_tao']),
                        'expires_at' => pay_dt($row['het_han_luc']),
                        'status' => $st_text,
                        'booking_status' => (string)($row['BookingStatus'] ?? ''),
                        'failure' => (string)($row['ly_do_loi'] ?? ''),
                        'booking_pay' => nhan_thanh_toan((string)($row['BookingPayStatus'] ?? ''), (string)($row['BookingStatus'] ?? '')),
                        'reported' => pay_dt($row['khach_bao_chuyen_luc'] ?? null),
                        'handled' => !empty($row['xu_ly_luc']) ? pay_dt($row['xu_ly_luc']) . (!empty($row['NguoiXuLy']) ? ' · ' . (string)$row['NguoiXuLy'] : '') : '',
                    ];
                ?>
                    <tr>
                        <td>
                            <div class="adm-cell-title pay-mono" title="<?= pay_e($row['ma_don_hang']) ?>"><?= pay_e(mb_strimwidth((string)$row['ma_don_hang'], 0, 22, '…', 'UTF-8')) ?></div>
                            <div class="adm-cell-sub pay-mono"><?= !empty($row['ma_giao_dich']) ? 'Mã GD: ' . pay_e(mb_strimwidth($row['ma_giao_dich'], 0, 22, '…', 'UTF-8')) : 'Chưa có mã giao dịch' ?></div>
                        </td>
                        <td>
                            <a class="adm-cell-title text-decoration-none" href="<?= pay_e($link_don) ?>" title="Xem đơn này"><?= pay_e($ten_loai_don) ?> #<?= $bid ?></a>
                            <div><?= pay_e($cust_name) ?><?= $cust_phone !== '' ? ' &middot; ' . pay_e($cust_phone) : '' ?></div>
                            <div class="adm-cell-sub adm-clamp"><?= pay_e($row['ten_tour'] ?? '') ?></div>
                        </td>
                        <td>
                            <?= adm_badge($is_vnpay ? 'info' : 'primary', (string)($row['ten_phuong_thuc'] ?? 'Chuyển khoản'), $is_vnpay ? 'bi-qr-code' : 'bi-bank') ?>
                            <?php if (!empty($row['ma_ngan_hang'])): ?><div class="adm-cell-sub mt-1">Ngân hàng: <?= pay_e($row['ma_ngan_hang']) ?></div><?php endif; ?>
                        </td>
                        <td class="col-num"><strong><?= pay_e(pay_money($row['so_tien'])) ?></strong></td>
                        <td>
                            <div class="fw-semibold"><?= pay_e(pay_dt($when)) ?: '—' ?></div>
                            <div class="adm-cell-sub"><?= $has_paid ? 'Thời điểm thanh toán' : 'Thời điểm tạo lệnh' ?></div>
                        </td>
                        <td><?= adm_badge($st_tone, $st_text, $st_icon) ?></td>
                        <td class="col-actions">
                            <div class="adm-actions">
                                <?php if ($cho_xn): ?>
                                    <form method="post" action="admin_payments.php">
                                        <input type="hidden" name="csrf_token" value="<?= pay_e($csrf) ?>"><input type="hidden" name="back" value="<?= pay_e($back_q) ?>">
                                        <input type="hidden" name="action" value="confirm"><input type="hidden" name="payment_id" value="<?= $pid ?>">
                                        <button type="submit" class="adm-icon-btn ok" title="Xác nhận đã nhận tiền" aria-label="Xác nhận đã nhận tiền của <?= pay_e($ten_loai_don) ?> #<?= $bid ?>"
                                                data-adm-confirm="Xác nhận đã nhận đủ <?= pay_e(pay_money($row['so_tien'])) ?> trong tài khoản cho" data-adm-name="<?= pay_e($ten_loai_don . ' #' . $bid . ' · ' . $cust_name) ?>"
                                                data-adm-title="Xác nhận đã thu tiền" data-adm-ok="Đã nhận tiền" data-adm-tone="primary"><i class="bi bi-cash-coin"></i></button>
                                    </form>
                                    <form method="post" action="admin_payments.php">
                                        <input type="hidden" name="csrf_token" value="<?= pay_e($csrf) ?>"><input type="hidden" name="back" value="<?= pay_e($back_q) ?>">
                                        <input type="hidden" name="action" value="reject"><input type="hidden" name="payment_id" value="<?= $pid ?>">
                                        <button type="submit" class="adm-icon-btn cancel" title="Từ chối: chưa nhận được tiền hoặc không khớp" aria-label="Từ chối xác nhận thanh toán của <?= pay_e($ten_loai_don) ?> #<?= $bid ?>"
                                                data-adm-confirm="Chưa nhận được tiền hoặc khoản chuyển không khớp: đánh dấu thanh toán KHÔNG hợp lệ (khách được chuyển lại) cho" data-adm-name="<?= pay_e($ten_loai_don . ' #' . $bid . ' · ' . $cust_name) ?>"
                                                data-adm-title="Từ chối xác nhận thanh toán" data-adm-ok="Từ chối"><i class="bi bi-slash-circle"></i></button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($huy_dc): ?>
                                    <form method="post" action="admin_payments.php">
                                        <input type="hidden" name="csrf_token" value="<?= pay_e($csrf) ?>"><input type="hidden" name="back" value="<?= pay_e($back_q) ?>">
                                        <input type="hidden" name="action" value="huy_nhan"><input type="hidden" name="payment_id" value="<?= $pid ?>">
                                        <button type="submit" class="adm-icon-btn ok" title="Khách đã hủy: đã nhận tiền, chuyển sang hoàn tiền" aria-label="Đã nhận tiền của <?= pay_e($ten_loai_don) ?> #<?= $bid ?> (khách đã hủy), chuyển sang hoàn tiền"
                                                data-adm-confirm="Khách đã HỦY đơn nhưng đã báo chuyển khoản. Xác nhận ĐÃ NHẬN <?= pay_e(pay_money($row['so_tien'])) ?> trong tài khoản, rồi chuyển sang bước hoàn tiền cho" data-adm-name="<?= pay_e($ten_loai_don . ' #' . $bid . ' · ' . $cust_name) ?>"
                                                data-adm-title="Đã nhận tiền, cần hoàn lại" data-adm-ok="Đã nhận, sang hoàn tiền" data-adm-tone="primary"><i class="bi bi-cash-coin"></i></button>
                                    </form>
                                    <form method="post" action="admin_payments.php">
                                        <input type="hidden" name="csrf_token" value="<?= pay_e($csrf) ?>"><input type="hidden" name="back" value="<?= pay_e($back_q) ?>">
                                        <input type="hidden" name="action" value="huy_khong"><input type="hidden" name="payment_id" value="<?= $pid ?>">
                                        <button type="submit" class="adm-icon-btn cancel" title="Khách đã hủy: không thấy tiền về, đóng giao dịch" aria-label="Không nhận được tiền của <?= pay_e($ten_loai_don) ?> #<?= $bid ?> (khách đã hủy), đóng giao dịch"
                                                data-adm-confirm="Không thấy tiền về tài khoản: đóng giao dịch, khách đã hủy nên không cần hoàn cho" data-adm-name="<?= pay_e($ten_loai_don . ' #' . $bid . ' · ' . $cust_name) ?>"
                                                data-adm-title="Không nhận được tiền" data-adm-ok="Đóng giao dịch"><i class="bi bi-slash-circle"></i></button>
                                    </form>
                                <?php endif; ?>
                                <button type="button" class="adm-icon-btn view pay-view" title="Xem chi tiết giao dịch" aria-label="Xem chi tiết giao dịch của <?= pay_e($ten_loai_don) ?> #<?= $bid ?>"
                                        data-detail="<?= pay_e(json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"><i class="bi bi-eye"></i></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="7">
                        <div class="adm-empty">
                            <i class="bi bi-inbox"></i>
                            <strong><?= $has_filter ? 'Không có giao dịch nào khớp bộ lọc' : 'Chưa có giao dịch thanh toán' ?></strong>
                            <?= $has_filter ? 'Thử đổi từ khóa hoặc bấm "Xóa lọc".' : 'Giao dịch phát sinh từ đơn đặt tour sẽ hiện ở đây.' ?>
                        </div>
                    </td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="adm-table-foot">
            <span>
                <?php if ((int)$stat['total_records'] > 0): ?>
                    Hiển thị <?= $offset + 1 ?>–<?= $offset + count($rows) ?> / tổng <?= (int)$stat['total_records'] ?> giao dịch
                <?php else: ?>
                    Tổng 0 giao dịch
                <?php endif; ?>
            </span>
            <?= adm_pagination($page, $total_pages, $filter_params) ?>
        </div>
    </div>
</main>

<div class="modal fade" id="payModal" tabindex="-1" aria-labelledby="payTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="payTitle">Chi tiết giao dịch</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-4"><dl class="pay-dl" id="payBody"></dl></div>
            <div class="modal-footer">
                <?php /* Hai biểu mẫu chỉ hiện với giao dịch đang "Chờ xác nhận thanh toán" (JS bật/tắt và điền mã giao dịch) */ ?>
                <form method="post" action="admin_payments.php" id="payFormReject" class="me-auto" hidden>
                    <input type="hidden" name="csrf_token" value="<?= pay_e($csrf) ?>"><input type="hidden" name="back" value="<?= pay_e($back_q) ?>">
                    <input type="hidden" name="action" value="reject"><input type="hidden" name="payment_id" value="">
                    <button type="submit" class="adm-btn adm-btn-ghost" id="payBtnReject" data-adm-title="Từ chối xác nhận thanh toán" data-adm-ok="Từ chối"
                            data-adm-confirm="Chưa nhận được tiền hoặc khoản chuyển không khớp: đánh dấu thanh toán KHÔNG hợp lệ (khách được chuyển lại) cho"><i class="bi bi-slash-circle"></i> Từ chối</button>
                </form>
                <form method="post" action="admin_payments.php" id="payFormConfirm" hidden>
                    <input type="hidden" name="csrf_token" value="<?= pay_e($csrf) ?>"><input type="hidden" name="back" value="<?= pay_e($back_q) ?>">
                    <input type="hidden" name="action" value="confirm"><input type="hidden" name="payment_id" value="">
                    <button type="submit" class="adm-btn adm-btn-primary" id="payBtnConfirm" data-adm-title="Xác nhận đã thu tiền" data-adm-ok="Đã nhận tiền" data-adm-tone="primary"
                            data-adm-confirm="Xác nhận đã nhận đủ số tiền trong tài khoản cho"><i class="bi bi-cash-coin"></i> Xác nhận đã nhận tiền</button>
                </form>
                <a id="payBooking" href="#" class="adm-btn adm-btn-ghost"><i class="bi bi-box-arrow-up-right"></i> Xem đơn</a>
                <button type="button" class="adm-btn adm-btn-ghost" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    var modalEl = document.getElementById('payModal');
    var body = document.getElementById('payBody');
    var modal = null;
    function row(label, value, cls) {
        if (value === '' || value == null) { return; }
        var dt = document.createElement('dt'); dt.textContent = label;
        var dd = document.createElement('dd'); dd.textContent = value;
        if (cls) { dd.className = cls; }
        body.appendChild(dt); body.appendChild(dd);
    }
    document.querySelectorAll('.pay-view').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var d;
            try { d = JSON.parse(btn.getAttribute('data-detail')); } catch (e) { return; }
            document.getElementById('payTitle').textContent = 'Giao dịch #' + d.id;
            body.textContent = '';
            row(d.loai_don, '#' + d.booking);
            row('Mã đơn thanh toán', d.order_code, 'pay-mono');
            row('Mã giao dịch cổng', d.transaction || 'Chưa có', 'pay-mono');
            row('Mã GD nhà cung cấp', d.provider, 'pay-mono');
            row('Số tiền', d.amount, 'text-danger');
            row('Phương thức', d.method);
            row('Ngân hàng', d.bank);
            row('Nội dung thanh toán', d.info);
            row('Trạng thái giao dịch', d.status);
            row('Khách hàng', d.customer);
            row('Số điện thoại', d.phone);
            row('Email tài khoản', d.email);
            row(d.lbl_dv, d.tour);
            row(d.lbl_ngay, d.depart);
            row(d.lbl_trang_thai, d.booking_status);
            row('Trạng thái thanh toán của đơn', d.booking_pay);
            row('Khách báo chuyển khoản lúc', d.reported);
            row('Nhân viên xử lý (lúc · tên)', d.handled);
            row('Thời điểm thanh toán', d.paid_at || 'Chưa ghi nhận');
            row('Thời điểm tạo lệnh', d.created_at);
            row('Hết hạn thanh toán', d.expires_at);
            row('Lý do thất bại', d.failure, 'text-danger');
            // Nút mở đúng trang của loại đơn (tour / khách sạn / vé máy bay)
            var a = document.getElementById('payBooking');
            a.href = d.link; a.textContent = '';
            var ic = document.createElement('i'); ic.className = 'bi bi-box-arrow-up-right';
            a.appendChild(ic); a.appendChild(document.createTextNode(' ' + d.link_text));
            // Giao dịch đang chờ đối chiếu: hiện nút xác nhận / từ chối (kèm tên đơn và số tiền trong hộp xác nhận)
            var ten = d.loai_don + ' #' + d.booking + ' · ' + d.customer;
            // Hai kiểu: đơn còn hiệu lực (xác nhận / từ chối) và đơn khách đã hủy sau khi báo chuyển khoản (đã nhận tiền → hoàn tiền / không thấy tiền → đóng)
            var kieu = d.huy_dc
                ? { xn: ['huy_nhan', 'Đã nhận tiền, sang hoàn tiền', 'Khách đã HỦY đơn nhưng đã báo chuyển khoản. Xác nhận ĐÃ NHẬN ' + d.amount + ' trong tài khoản, rồi chuyển sang bước hoàn tiền cho', 'Đã nhận tiền, cần hoàn lại', 'Đã nhận, sang hoàn tiền'],
                    tc: ['huy_khong', 'Không thấy tiền, đóng', 'Không thấy tiền về tài khoản: đóng giao dịch, khách đã hủy nên không cần hoàn cho', 'Không nhận được tiền', 'Đóng giao dịch'] }
                : { xn: ['confirm', 'Xác nhận đã nhận tiền', 'Xác nhận đã nhận đủ ' + d.amount + ' trong tài khoản cho', 'Xác nhận đã thu tiền', 'Đã nhận tiền'],
                    tc: ['reject', 'Từ chối', 'Chưa nhận được tiền hoặc khoản chuyển không khớp: đánh dấu thanh toán KHÔNG hợp lệ (khách được chuyển lại) cho', 'Từ chối xác nhận thanh toán', 'Từ chối'] };
            [['payFormConfirm', kieu.xn, 'bi-cash-coin'], ['payFormReject', kieu.tc, 'bi-slash-circle']].forEach(function (x) {
                var f = document.getElementById(x[0]), c = x[1];
                f.hidden = !(d.cho_xn || d.huy_dc);
                f.querySelector('input[name=payment_id]').value = d.id;
                f.querySelector('input[name=action]').value = c[0];
                var b = f.querySelector('button');
                b.textContent = '';
                var bi = document.createElement('i'); bi.className = 'bi ' + x[2];
                b.appendChild(bi); b.appendChild(document.createTextNode(' ' + c[1]));
                b.setAttribute('data-adm-confirm', c[2]); b.setAttribute('data-adm-title', c[3]); b.setAttribute('data-adm-ok', c[4]);
                b.setAttribute('data-adm-name', ten);
                b.removeAttribute('data-adm-bypass');
            });
            modal = modal || new bootstrap.Modal(modalEl);
            modal.show();
        });
    });
})();
</script>
</body>
</html>
