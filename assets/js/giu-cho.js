/**
 * Đếm ngược hạn giữ chỗ.
 * Mỗi phần tử [data-giu-cho] mang data-loai (tour|phong|ve), data-id và data-giay (số giây còn lại do MÁY CHỦ tính từ han_giu_cho trong CSDL).
 * Trình duyệt chỉ đếm tiếp từ mốc đó (performance.now, không phụ thuộc đồng hồ máy khách) và cứ 20 giây / khi quay lại thẻ
 * lại hỏi api_site.php?a=giu_cho để lấy giá trị thật. Hết hạn (hoặc máy chủ báo đã hủy/đã thanh toán): đổi giao diện,
 * ẩn mọi nút .js-hanh-dong-tt trong khung gần nhất rồi tải lại trang để hiển thị trạng thái mới.
 */
(function () {
    'use strict';
    var dsPt = document.querySelectorAll('[data-giu-cho]');
    if (!dsPt.length) { return; }

    function hai(n) { return (n < 10 ? '0' : '') + n; }
    function dinhDang(giay) {
        giay = Math.max(0, Math.floor(giay));
        var h = Math.floor(giay / 3600), m = Math.floor((giay % 3600) / 60), g = giay % 60;
        return (h > 0 ? h + ':' : '') + hai(m) + ':' + hai(g);
    }

    var muc = [].map.call(dsPt, function (el) {
        return { el: el, loai: el.getAttribute('data-loai') || 'tour', id: el.getAttribute('data-id') || '',
                 giay: parseInt(el.getAttribute('data-giay'), 10) || 0, t0: performance.now(), het: false, dangHoi: false };
    });

    function conLai(m) { return m.giay - (performance.now() - m.t0) / 1000; }

    function veSo(m) {
        var o = m.el.querySelector('[data-dem]');
        if (o) { o.textContent = dinhDang(conLai(m)); }
        // Còn dưới 5 phút: nhấn mạnh màu cảnh báo
        m.el.classList.toggle('sap-het', conLai(m) < 300);
    }

    var daHenTai = false;
    function taiLai() {
        if (daHenTai) { return; }
        daHenTai = true;
        setTimeout(function () { window.location.reload(); }, 2000);
    }

    function hetHan(m, thongBao) {
        if (m.het) { return; }
        m.het = true;
        m.el.classList.add('da-het-han');
        m.el.innerHTML = '<i class="bi bi-x-circle-fill me-1"></i>' + (thongBao || 'Đã hết hạn giữ chỗ');
        var khung = m.el.closest('[data-khung-giu-cho]') || m.el.closest('article.mb-card') || document;
        [].forEach.call(khung.querySelectorAll('.js-hanh-dong-tt'), function (n) { n.hidden = true; n.style.display = 'none'; });
        taiLai();
    }

    function hoi(m) {
        if (m.het || m.dangHoi || !m.id) { return; }
        m.dangHoi = true;
        fetch('api_site.php?a=giu_cho&loai=' + encodeURIComponent(m.loai) + '&id=' + encodeURIComponent(m.id),
              { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.json(); })
            .then(function (j) {
                m.dangHoi = false;
                if (!j || !j.ok) { return; }
                if (j.trang_thai_thanh_toan === 'Đã thanh toán') { m.het = true; taiLai(); return; }
                if (j.qua_han_xac_nhan) {
                    // Khách đã báo chuyển khoản, quá 24 giờ nhân viên chưa xác nhận: chỗ vẫn được giữ (thời gian ân hạn), dừng đếm ngược, không hủy
                    m.het = true;
                    m.el.classList.add('da-qua-han-xn');
                    m.el.innerHTML = '<i class="bi bi-hourglass-split me-1"></i>Đã quá 24 giờ nhân viên chưa xác nhận. Chỗ của bạn vẫn được giữ, cần gấp vui lòng gọi hotline.';
                    return;
                }
                if (!j.con_giu_cho) { hetHan(m, j.trang_thai === 'Đã hủy' ? 'Yêu cầu giữ chỗ đã kết thúc' : 'Đã hết hạn giữ chỗ'); return; }
                m.giay = j.giay_con;          // đồng bộ lại với giá trị trong CSDL
                m.t0 = performance.now();
                veSo(m);
            })
            .catch(function () { m.dangHoi = false; });
    }

    muc.forEach(veSo);
    setInterval(function () {
        muc.forEach(function (m) {
            if (m.het) { return; }
            if (conLai(m) <= 0) { hoi(m); } else { veSo(m); }
        });
    }, 1000);
    setInterval(function () { muc.forEach(hoi); }, 20000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) { muc.forEach(hoi); }
    });
})();
