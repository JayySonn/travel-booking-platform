/**
 * assets/js/site.js — JavaScript dùng chung của giao diện (Giai đoạn 5).
 * Gồm: ảnh dự phòng, đồng hồ đếm ngược, tim yêu thích, giỏ tour, modal đăng nhập/đăng ký (AJAX),
 *       hộp tìm kiếm (gợi ý điểm đến + tháng khởi hành), mega menu (bàn phím/cảm ứng), toast.
 * Mọi nội dung do server trả về đều được chèn bằng textContent (không innerHTML) để tránh XSS.
 */
(function () {
    'use strict';

    var boot = document.getElementById('mtt-boot');
    /* Token đọc lại mỗi lần gọi: các chức năng khác (vd. đăng ký bản tin) có thể đổi token trong phiên */
    function layCsrf() { return boot ? boot.getAttribute('data-csrf') : ''; }
    var DA_DANG_NHAP = boot ? boot.getAttribute('data-login') === '1' : false;
    var API = 'api_site.php';

    /* ───────── Tiện ích ───────── */
    function $(s, r) { return (r || document).querySelector(s); }
    function $$(s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); }

    function api(action, data, method) {
        method = method || 'POST';
        var opt = { method: method, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' } };
        var url = API;
        if (method === 'GET') {
            var qs = new URLSearchParams(Object.assign({ a: action }, data || {}));
            url += '?' + qs.toString();
        } else {
            var fd = data instanceof FormData ? data : new FormData();
            if (!(data instanceof FormData) && data) { Object.keys(data).forEach(function (k) { fd.append(k, data[k]); }); }
            fd.set('a', action);
            if (!fd.has('csrf_token')) { fd.set('csrf_token', layCsrf()); }
            opt.body = fd;
        }
        return fetch(url, opt).then(function (r) {
            return r.json().catch(function () { return { ok: false, loi: 'Máy chủ phản hồi không hợp lệ.' }; });
        }).catch(function () { return { ok: false, loi: 'Không kết nối được máy chủ. Vui lòng kiểm tra mạng và thử lại.' }; });
    }

    /* Toast nhỏ góc dưới (aria-live) */
    function toast(msg, loai) {
        var box = $('#mtt-toast');
        if (!box) {
            box = document.createElement('div');
            box.id = 'mtt-toast';
            box.setAttribute('role', 'status');
            box.setAttribute('aria-live', 'polite');
            document.body.appendChild(box);
        }
        var t = document.createElement('div');
        t.className = 'mtt-toast-item ' + (loai === 'loi' ? 'is-loi' : 'is-ok');
        t.textContent = msg;
        box.appendChild(t);
        setTimeout(function () { t.classList.add('is-an'); }, 3200);
        setTimeout(function () { if (t.parentNode) { t.parentNode.removeChild(t); } }, 3700);
    }
    window.mttToast = toast;
    window.mttDatCsrf = function (t) { if (boot && t) { boot.setAttribute('data-csrf', t); } };

    function capNhatDem(sel, n) {
        $$(sel).forEach(function (el) { el.textContent = n; el.hidden = !(n > 0); });
    }

    /* ───────── Ảnh lỗi → ảnh dự phòng (sự kiện error không nổi bọt nên bắt ở pha capture) ───────── */
    function anhLoi(img) {
        var fb = img.getAttribute('data-fb');
        if (fb && img.src !== fb) { img.onerror = null; img.src = fb; }
    }
    document.addEventListener('error', function (e) {
        if (e.target && e.target.tagName === 'IMG') { anhLoi(e.target); }
    }, true);
    $$('img[data-fb]').forEach(function (img) { if (img.complete && img.naturalWidth === 0) { anhLoi(img); } });

    /* ───────── Đồng hồ đếm ngược (tour giờ chót). Server vẫn kiểm tra hạn khi tải trang/đặt tour ───────── */
    var dongHo = $$('.js-dem-nguoc');
    if (dongHo.length) {
        var pad = function (n) { return (n < 10 ? '0' : '') + n; };
        var chay = function () {
            var now = Date.now();
            $$('.js-dem-nguoc').forEach(function (el) {     // quét lại mỗi nhịp: slide nhân bản của Swiper cũng chạy đồng hồ
                var het = Date.parse(el.getAttribute('data-het'));
                var s = $('span', el);
                if (isNaN(het) || !s) { return; }
                var ms = het - now;
                if (ms <= 0) {
                    s.textContent = 'Đã kết thúc';
                    var card = el.closest('.tc');
                    if (card) { card.classList.add('is-het-han'); }
                    var bn = el.closest('.hp-banner');      // banner Tour giờ chót: hết hạn thì khóa nút, không còn như đang có ưu đãi
                    if (bn) { bn.classList.add('is-het-han'); }
                    return;
                }
                var tong = Math.floor(ms / 1000), ngay = Math.floor(tong / 86400), gio = Math.floor(tong % 86400 / 3600);
                s.textContent = (ngay > 0 ? ngay + ' ngày ' : '') + pad(gio) + ':' + pad(Math.floor(tong % 3600 / 60)) + ':' + pad(tong % 60);
            });
        };
        chay();
        setInterval(chay, 1000);
    }

    /* ───────── Modal đăng nhập / đăng ký ───────── */
    /* Chỉ một hộp thoại hiển thị tại một thời điểm. Bootstrap bỏ qua lệnh show() khi hộp thoại kia còn đang chạy hiệu ứng đóng,
       nên yêu cầu được xếp hàng: chỉ nhớ yêu cầu CUỐI CÙNG và chờ sự kiện hidden/shown rồi mới mở tiếp. */
    var modalDich = null, modalBan = false, modalHen = null;
    function modalXong() { modalBan = false; if (modalHen) { clearTimeout(modalHen); modalHen = null; } modalChay(); }
    function modalChay() {
        if (modalBan || !modalDich) { return; }
        var dich = document.getElementById(modalDich);
        if (!dich) { modalDich = null; return; }
        var dangMo = $$('.modal.show').filter(function (m) { return m !== dich; })[0];
        modalBan = true;
        modalHen = setTimeout(modalXong, 1000);          // dự phòng nếu sự kiện của Bootstrap không đến
        if (dangMo) {
            dangMo.addEventListener('hidden.bs.modal', modalXong, { once: true });
            bootstrap.Modal.getOrCreateInstance(dangMo).hide();
            return;
        }
        if (dich.classList.contains('show')) { modalDich = null; modalXong(); return; }
        dich.addEventListener('shown.bs.modal', function () { if (modalDich === dich.id) { modalDich = null; } modalXong(); }, { once: true });
        bootstrap.Modal.getOrCreateInstance(dich).show();
    }
    function moModal(id) {
        if (!document.getElementById(id) || !window.bootstrap) { return false; }
        modalDich = id;
        modalChay();
        return true;
    }
    window.mttMoDangNhap = function (quayLai) {
        var f = $('#formDangNhap');
        if (f && quayLai) { f.setAttribute('data-quay-lai', quayLai); }
        if (!moModal('modalDangNhap')) { location.href = 'index.php?dang_nhap=1'; }
    };

    function xoaLoi(form) {
        $$('.is-invalid', form).forEach(function (el) { el.classList.remove('is-invalid'); el.removeAttribute('aria-invalid'); });
        $$('.mtt-loi-truong', form).forEach(function (el) { el.parentNode.removeChild(el); });
        var tong = $('.mtt-loi-chung', form);
        if (tong) { tong.hidden = true; tong.textContent = ''; }
    }
    function hienLoi(form, errors, chung) {
        var dau = null;
        Object.keys(errors || {}).forEach(function (ten) {
            var inp = form.elements[ten];
            if (!inp) { return; }
            if (inp.length && !inp.tagName) { inp = inp[0]; }
            if (inp._flatpickr && inp._flatpickr.altInput) { inp = inp._flatpickr.altInput; }   // ô ngày sinh dùng lịch: báo lỗi ở ô hiển thị
            inp.classList.add('is-invalid');
            inp.setAttribute('aria-invalid', 'true');
            var m = document.createElement('div');
            m.className = 'invalid-feedback d-block mtt-loi-truong';
            m.textContent = errors[ten];
            (inp.closest('.form-check') || inp).insertAdjacentElement('afterend', m);
            dau = dau || inp;
        });
        var tong = $('.mtt-loi-chung', form);
        if (tong && chung) { tong.textContent = chung; tong.hidden = false; }
        if (dau) { dau.focus(); }
    }

    $$('form[data-auth]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            xoaLoi(form);
            var nut = $('button[type=submit]', form);
            if (nut) { nut.disabled = true; nut.classList.add('is-dang-tai'); }
            var fd = new FormData(form);
            fd.set('csrf_token', layCsrf());
            api(form.getAttribute('data-auth'), fd).then(function (r) {
                if (nut) { nut.disabled = false; nut.classList.remove('is-dang-tai'); }
                if (r.ok) {
                    var xong = $('.mtt-ok-chung', form);
                    if (xong) {   // ví dụ hộp thoại Quên mật khẩu: hiện thông báo, ẩn ô nhập
                        xong.hidden = false;
                        $$('.mtt-an-khi-xong', form).forEach(function (el) { el.hidden = true; });
                        return;
                    }
                    var den = form.getAttribute('data-quay-lai');
                    if (den) { location.href = den; } else { location.reload(); }
                    return;
                }
                if (r.csrf === false) { hienLoi(form, {}, r.loi); return; }
                hienLoi(form, r.errors || {}, r.loi || r.error || '');
            });
        });
    });
    $$('[data-mo-dang-nhap]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); window.mttMoDangNhap(a.getAttribute('data-quay-lai') || ''); });
    });
    // Địa chỉ ?dang_nhap=1 (do trang yêu cầu đăng nhập chuyển tới): tự mở hộp thoại rồi bỏ tham số khỏi thanh địa chỉ
    (function () {
        var hop = document.getElementById('modalDangNhap');
        if (!hop || !hop.hasAttribute('data-tu-mo')) { return; }
        var f = $('#formDangNhap');
        window.mttMoDangNhap(f ? (f.getAttribute('data-quay-lai') || '') : '');
        if (window.history && history.replaceState && window.URL) {
            var u = new URL(location.href);
            u.searchParams.delete('dang_nhap');
            u.searchParams.delete('redirect');
            history.replaceState(null, '', u.pathname + u.search + u.hash);
        }
    })();
    /* ───────── Ô ngày sinh (hộp thoại đăng ký): lịch tiếng Việt, ngày tối đa = hôm nay trừ 18 năm (lấy từ thuộc tính max của ô) ─────────
       Thư viện flatpickr chỉ tải khi mở hộp thoại đăng ký; tải lỗi thì vẫn dùng ô ngày gốc của trình duyệt (có max) và máy chủ vẫn kiểm tra lại. */
    (function () {
        var hop = document.getElementById('modalDangKy'), o = document.getElementById('mdk-ns');
        if (!hop || !o) { return; }
        var VI = {
            weekdays: { shorthand: ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'], longhand: ['Chủ nhật', 'Thứ hai', 'Thứ ba', 'Thứ tư', 'Thứ năm', 'Thứ sáu', 'Thứ bảy'] },
            months: {
                shorthand: ['Th1', 'Th2', 'Th3', 'Th4', 'Th5', 'Th6', 'Th7', 'Th8', 'Th9', 'Th10', 'Th11', 'Th12'],
                longhand: ['Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6', 'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12']
            },
            firstDayOfWeek: 1
        };
        function dung() {
            if (o._flatpickr || !window.flatpickr) { return; }
            var tran = o.getAttribute('max') || '', san = o.getAttribute('min') || '1900-01-01';
            var namTran = parseInt(tran.slice(0, 4), 10) || new Date().getFullYear() - 18, namSan = Math.max(parseInt(san.slice(0, 4), 10) || 1900, 1920);
            o.placeholder = 'Chọn ngày sinh';
            var chonNam = null;
            flatpickr(o, {
                locale: VI, dateFormat: 'Y-m-d', altInput: true, altFormat: 'd/m/Y', altInputClass: o.className, allowInput: false,
                minDate: san, maxDate: tran, static: true, disableMobile: true, monthSelectorType: 'dropdown',
                onReady: function (sel, str, fp) {
                    // Năm: danh sách chọn từ năm tối đa trở xuống, không có năm nào vượt quá mốc 18 tuổi
                    var goc = fp.currentYearElement.parentNode;
                    chonNam = document.createElement('select');
                    chonNam.className = 'mtt-fp-nam'; chonNam.setAttribute('aria-label', 'Năm sinh');
                    for (var y = namTran; y >= namSan; y--) { var op = document.createElement('option'); op.value = y; op.textContent = y; chonNam.appendChild(op); }
                    chonNam.value = fp.currentYear;
                    chonNam.addEventListener('change', function () { fp.changeYear(parseInt(chonNam.value, 10)); });
                    goc.style.display = 'none';
                    goc.parentNode.insertBefore(chonNam, goc);
                    if (fp.altInput) { fp.altInput.setAttribute('autocomplete', 'bday'); fp.altInput.id = 'mdk-ns-hien'; var nhan = document.querySelector('label[for=mdk-ns]'); if (nhan) { nhan.setAttribute('for', 'mdk-ns-hien'); } }
                },
                onOpen: function (sel, str, fp) { if (chonNam) { chonNam.value = fp.currentYear; } },
                onYearChange: function (sel, str, fp) { if (chonNam) { chonNam.value = fp.currentYear; } },
                onMonthChange: function (sel, str, fp) { if (chonNam) { chonNam.value = fp.currentYear; } },
                onChange: function (sel, str, fp) { if (fp.altInput) { fp.altInput.classList.remove('is-invalid'); } }
            });
        }
        hop.addEventListener('shown.bs.modal', function () {
            if (window.flatpickr) { dung(); return; }
            var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css';
            document.head.appendChild(css);
            var sc = document.createElement('script'); sc.src = 'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js'; sc.onload = dung;
            document.head.appendChild(sc);
        }, { once: true });
    })();
    $$('[data-mo-dang-ky]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); if (!moModal('modalDangKy')) { location.href = 'register.php'; } });
    });
    $$('[data-chuyen-modal]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); moModal(a.getAttribute('data-chuyen-modal')); });
    });
    $$('[data-hien-mat-khau]').forEach(function (b) {
        b.addEventListener('click', function () {
            var inp = document.getElementById(b.getAttribute('data-hien-mat-khau'));
            if (!inp) { return; }
            var hien = inp.type === 'password';
            inp.type = hien ? 'text' : 'password';
            b.setAttribute('aria-pressed', hien ? 'true' : 'false');
            var i = $('i', b); if (i) { i.className = hien ? 'bi bi-eye-slash' : 'bi bi-eye'; }
        });
    });
    /* ───────── Đăng nhập / đăng ký bằng Google (Google Identity Services, giữ cơ chế Credential JWT) ─────────
       Nút do Google vẽ ngay trong hộp thoại; thông tin xác thực gửi tới google_login_handler.php để MÁY CHỦ xác minh với Google.
       Kết quả (thành công/lỗi) hiện ngay trong hộp thoại, không chuyển sang trang đăng nhập cũ. */
    var gId = boot ? (boot.getAttribute('data-google') || '') : '';
    var gSan = false, gThu = 0;
    function gLoi(khoi, msg) {
        var o = $('.mtt-loi-google', khoi);
        if (!o) { return; }
        o.textContent = msg || '';
        o.hidden = !msg;
    }
    function gNhan(resp) {
        var khoi = $$('.modal.show .mtt-google')[0] || $('.mtt-google');
        if (!khoi) { return; }
        gLoi(khoi, '');
        if (!resp || !resp.credential) { gLoi(khoi, 'Không nhận được thông tin từ Google. Vui lòng thử lại.'); return; }
        var fd = new FormData();
        fd.set('credential', resp.credential);
        fd.set('csrf_token', layCsrf());
        khoi.classList.add('is-dang-tai');
        fetch('google_login_handler.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch' } })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (r) {
                khoi.classList.remove('is-dang-tai');
                if (r && r.ok) {
                    var fdn = $('#formDangNhap'), den = fdn ? fdn.getAttribute('data-quay-lai') : '';
                    if (den) { location.href = den; } else { location.reload(); }
                    return;
                }
                gLoi(khoi, (r && r.loi) ? r.loi : 'Không đăng nhập được bằng Google. Vui lòng thử lại.');
            })
            .catch(function () { khoi.classList.remove('is-dang-tai'); gLoi(khoi, 'Không kết nối được máy chủ. Vui lòng thử lại.'); });
    }
    function gVe() {
        if (!gId) { return; }
        var gg = window.google && window.google.accounts && window.google.accounts.id;
        if (!gg) {
            // Thư viện Google nạp chậm hoặc bị chặn: thử lại một lúc rồi báo trong hộp thoại
            if (++gThu < 25) { setTimeout(gVe, 400); return; }
            $$('.mtt-google').forEach(function (k) { gLoi(k, 'Không tải được đăng nhập Google. Bạn vẫn có thể dùng tên đăng nhập và mật khẩu.'); });
            return;
        }
        if (!gSan) {
            gg.initialize({ client_id: gId, callback: gNhan, ux_mode: 'popup', auto_select: false, cancel_on_tap_outside: true });
            gSan = true;
        }
        $$('.mtt-google').forEach(function (k) {
            var nut = $('.mtt-google-nut', k);
            if (!nut || nut.getAttribute('data-da-ve')) { return; }
            var w = Math.floor(nut.getBoundingClientRect().width);
            if (w < 160) { return; }                      // hộp thoại chưa hiện nên chưa đo được bề rộng
            gg.renderButton(nut, { type: 'standard', theme: 'outline', size: 'large', shape: 'pill', logo_alignment: 'left', locale: 'vi',
                text: k.getAttribute('data-google-text') || 'signin_with', width: Math.min(400, w) });
            nut.setAttribute('data-da-ve', '1');
        });
    }
    if (gId) {
        $$('.modal').forEach(function (m) { m.addEventListener('shown.bs.modal', function () { gThu = 0; gVe(); }); });
    }

    // Quà chào mừng sau khi đăng ký
    if (boot && boot.getAttribute('data-qua') === '1') {
        window.addEventListener('load', function () { moModal('modalQuaTang'); });
    }

    /* ───────── Thông báo voucher mới: khi admin tung voucher công khai, mời khách lưu mã vào ví ───────── */
    (function () {
        var modal = document.getElementById('modalVoucherMoi'), ds = document.getElementById('vcMoiDs');
        // Không hiện ở trang ví (đã có danh sách "đang phát hành") và trang thanh toán
        if (!modal || !ds || /\/(vi_voucher|process_booking|payment_create|vnpay_return)\.php/.test(location.pathname)) { return; }
        var KHOA = 'mtt_vc_da_xem', dangHien = [], khongDanhDau = false;
        function daXem() { try { return JSON.parse(localStorage.getItem(KHOA) || '[]'); } catch (e) { return []; } }
        function ghiXem(ds2) {
            try { var a = daXem(); ds2.forEach(function (m) { if (a.indexOf(m) < 0) { a.push(m); } }); localStorage.setItem(KHOA, JSON.stringify(a.slice(-50))); } catch (e) { /* bỏ qua */ }
        }
        function dung(tag, lop, chu) { var el = document.createElement(tag); if (lop) { el.className = lop; } if (chu != null) { el.textContent = chu; } return el; }
        function veMuc(v) {
            var muc = dung('div', 'vcm-muc'), giam = dung('div', 'vcm-giam'), than = dung('div', 'vcm-than'), nut = dung('button', 'vcm-luu', DA_DANG_NHAP ? 'Lưu vào ví' : 'Đăng nhập để lưu');
            giam.appendChild(dung('strong', '', v.giam)); giam.appendChild(dung('span', '', 'GIẢM'));
            than.appendChild(dung('h3', '', v.ten));
            var ma = dung('p', 'vcm-ma', 'Mã: '); ma.appendChild(dung('code', '', v.ma_so)); than.appendChild(ma);
            than.appendChild(dung('p', 'vcm-dk', v.dieu_kien + ' · Hạn dùng: ' + v.han));
            nut.type = 'button';
            nut.addEventListener('click', function () {
                if (!DA_DANG_NHAP) { khongDanhDau = true; window.mttMoDangNhap(); return; }   // đăng nhập xong sẽ được nhắc lại
                nut.disabled = true;
                api('voucher_luu', { ma_so: v.ma_so }).then(function (r) {
                    if (r.can_dang_nhap) { nut.disabled = false; khongDanhDau = true; window.mttMoDangNhap(); return; }
                    if (!r.ok) { nut.disabled = false; toast(r.loi || 'Không lưu được mã.', 'loi'); return; }
                    nut.textContent = 'Đã lưu ✓'; nut.classList.add('is-da-luu');
                    toast(r.da_co ? 'Mã ' + v.ma_so + ' đã có trong ví của bạn' : 'Đã lưu mã ' + v.ma_so + ' vào ví voucher');
                });
            });
            muc.appendChild(giam); muc.appendChild(than); muc.appendChild(nut);
            return muc;
        }
        // Ghi nhớ ngay lúc bắt đầu đóng (hide), không chờ hiệu ứng đóng xong: khách bấm Để sau rồi chuyển trang ngay vẫn không bị nhắc lại
        modal.addEventListener('hide.bs.modal', function () { if (!khongDanhDau) { ghiXem(dangHien); } khongDanhDau = false; });
        window.addEventListener('load', function () {
            setTimeout(function () {     // chờ một nhịp để popup quà chào mừng (nếu có) hiện trước
                api('voucher_moi', {}, 'GET').then(function (r) {
                    if (!r || !r.ok || !r.voucher || !r.voucher.length) { return; }
                    var xem = daXem(), moi = r.voucher.filter(function (v) { return xem.indexOf(v.ma_so) < 0; });
                    if (!moi.length) { return; }
                    dangHien = moi.map(function (v) { return v.ma_so; });
                    ds.textContent = '';
                    moi.forEach(function (v) { ds.appendChild(veMuc(v)); });
                    moModal('modalVoucherMoi');
                });
            }, 1200);
        });
    })();

    /* ───────── Yêu thích & giỏ tour ───────── */
    document.addEventListener('click', function (e) {
        var tim = e.target.closest ? e.target.closest('.js-yeu-thich') : null;
        if (tim) {
            e.preventDefault();
            if (!DA_DANG_NHAP) { window.mttMoDangNhap(); return; }
            if (tim.disabled) { return; }
            tim.disabled = true;
            api('yeu_thich', { ma_tour: tim.getAttribute('data-tour') }).then(function (r) {
                tim.disabled = false;
                if (r.can_dang_nhap) { window.mttMoDangNhap(); return; }
                if (!r.ok) { toast(r.loi || 'Không thực hiện được.', 'loi'); return; }
                $$('.js-yeu-thich[data-tour="' + tim.getAttribute('data-tour') + '"]').forEach(function (b) {
                    b.classList.toggle('is-on', r.yeu_thich);
                    b.setAttribute('aria-pressed', r.yeu_thich ? 'true' : 'false');
                    var i = $('i', b); if (i) { i.className = r.yeu_thich ? 'bi bi-heart-fill' : 'bi bi-heart'; }
                });
                capNhatDem('.js-dem-tim', r.so_luong);
                toast(r.yeu_thich ? 'Đã thêm vào yêu thích' : 'Đã bỏ khỏi yêu thích');
                // Trang danh sách yêu thích: bỏ thẻ ngay khi bỏ tim
                var wl = tim.closest('[data-wishlist-item]');
                if (wl && !r.yeu_thich) { wl.parentNode.removeChild(wl); }
            });
            return;
        }
        var gio = e.target.closest ? e.target.closest('.js-gio-them, .js-gio-xoa') : null;
        if (gio) {
            e.preventDefault();
            if (!DA_DANG_NHAP) { window.mttMoDangNhap(); return; }
            var xoa = gio.classList.contains('js-gio-xoa');
            gio.disabled = true;
            api(xoa ? 'gio_xoa' : 'gio_them', { ma_tour: gio.getAttribute('data-tour'), ngay: gio.getAttribute('data-ngay') || '' }).then(function (r) {
                gio.disabled = false;
                if (r.can_dang_nhap) { window.mttMoDangNhap(); return; }
                if (!r.ok) { toast(r.loi || 'Không thực hiện được.', 'loi'); return; }
                capNhatDem('.js-dem-gio', r.so_luong);
                if (xoa) {
                    var dong = gio.closest('[data-gio-item]');
                    if (dong && dong.parentNode) { dong.parentNode.removeChild(dong); }
                    toast('Đã xóa khỏi giỏ tour');
                } else {
                    toast(r.da_co ? 'Tour này đã có trong giỏ' : 'Đã thêm vào giỏ tour');
                }
            });
        }
    });

    /* ───────── Hàng chip ngày khởi hành: nút trái/phải chỉ hiện khi còn ngày bị che ───────── */
    function capNhatChips() {
        $$('.tc-chips-wrap').forEach(function (w) {
            var ds = $('.tc-chips', w), tr = $('.tc-chips-truoc', w), sa = $('.tc-chips-sau', w);
            if (!ds || !tr || !sa) { return; }
            var tran = ds.scrollWidth > ds.clientWidth + 2;
            tr.hidden = !tran || ds.scrollLeft <= 2;
            sa.hidden = !tran || ds.scrollLeft + ds.clientWidth >= ds.scrollWidth - 2;
        });
    }
    document.addEventListener('click', function (e) {
        var nut = e.target.closest ? e.target.closest('.tc-chips-nut') : null;
        if (!nut) { return; }
        var ds = $('.tc-chips', nut.parentNode);
        if (ds) { ds.scrollBy({ left: (nut.classList.contains('tc-chips-sau') ? 1 : -1) * Math.max(80, ds.clientWidth * 0.7), behavior: 'smooth' }); }
    });
    document.addEventListener('scroll', function (e) { if (e.target && e.target.classList && e.target.classList.contains('tc-chips')) { capNhatChips(); } }, true);
    window.addEventListener('resize', capNhatChips);
    window.addEventListener('load', capNhatChips);
    capNhatChips();

    /* ───────── Đăng ký bản tin ở chân trang (dùng bộ xử lý + kiểm tra trùng email của news.php) ───────── */
    var bt = document.getElementById('ftBanTinForm');
    if (bt) {
        bt.addEventListener('submit', function (e) {
            e.preventDefault();
            var kq = document.getElementById('ftBanTinKq'), nut = $('button', bt), email = document.getElementById('ftBanTinEmail');
            function hien(loai, msg) { kq.hidden = false; kq.className = 'ft-ban-tin-kq is-' + loai; kq.innerHTML = msg; }   // msg do máy chủ dựng (đã escape)
            var v = email.value.trim();
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || v.length > 100) { hien('loi', 'Vui lòng nhập email hợp lệ.'); email.focus(); return; }
            nut.disabled = true;
            var fd = new FormData();
            fd.set('action', 'subscribe_newsletter'); fd.set('ajax', '1'); fd.set('email', v); fd.set('csrf_token', layCsrf());
            fetch('news.php', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    nut.disabled = false;
                    if (j.csrf_token) { window.mttDatCsrf(j.csrf_token); }
                    var ok = j.status === 'success' || j.status === 'partial_success';
                    hien(ok ? 'ok' : (j.status === 'already_subscribed' ? 'cb' : 'loi'), j.message || 'Đã xử lý.');
                    if (ok) { email.value = ''; }
                })
                .catch(function () { nut.disabled = false; hien('loi', 'Không kết nối được máy chủ. Vui lòng thử lại.'); });
        });
    }

    /* ───────── Mega menu: hover bằng CSS; JS lo bàn phím / cảm ứng / Esc ───────── */
    $$('.mm-item').forEach(function (item) {
        var nut = $('.mm-toggle', item);
        if (!nut) { return; }
        function dong() { item.classList.remove('is-open'); nut.setAttribute('aria-expanded', 'false'); }
        nut.addEventListener('click', function (e) {
            // Trên màn hình rộng, click vẫn cho phép mở bằng chạm/bàn phím; nút "Tour" dẫn về trang chủ (tìm tour nằm ở trang chủ); danh sách tour mở từ các mục trong menu
            if (window.matchMedia('(hover: none), (max-width: 1399.98px)').matches || e.detail === 0) {
                e.preventDefault();
                var mo = !item.classList.contains('is-open');
                $$('.mm-item.is-open').forEach(function (x) { x.classList.remove('is-open'); });
                item.classList.toggle('is-open', mo);
                nut.setAttribute('aria-expanded', mo ? 'true' : 'false');
            }
        });
        item.addEventListener('keydown', function (e) { if (e.key === 'Escape') { dong(); nut.focus(); } });
        item.addEventListener('focusout', function (e) { if (!item.contains(e.relatedTarget)) { dong(); } });
    });
    // Tab trong mega menu: rê chuột / focus / bấm đều chuyển nội dung
    $$('.mm-tab').forEach(function (tab) {
        function bat() {
            var cha = tab.closest('.mm-khung');
            $$('.mm-tab', cha).forEach(function (t) { var on = t === tab; t.classList.toggle('is-on', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); });
            $$('.mm-pane', cha).forEach(function (p) { p.classList.toggle('is-on', p.getAttribute('data-pane') === tab.getAttribute('data-pane')); });
        }
        tab.addEventListener('mouseenter', bat);
        tab.addEventListener('focus', bat);
        tab.addEventListener('click', bat);
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest || e.target.closest('.mm-item')) { return; }
        $$('.mm-item.is-open').forEach(function (x) { x.classList.remove('is-open'); var n = $('.mm-toggle', x); if (n) { n.setAttribute('aria-expanded', 'false'); } });
    });

    /* ───────── Nút Zalo nổi: bấm để mở thẻ thông tin + mã QR (<dialog>). Trình duyệt không hỗ trợ thì vẫn đi tới zalo.me ───────── */
    (function () {
        // Chưa có ảnh QR thật thì vẽ QR liên kết Zalo (thư viện assets/js/qrcode-generator.js); lỗi thì ẩn khung QR
        // Vẽ SVG mã QR kiểu Zalo: mắt định vị bo góc, các ô dạng chấm tròn, logo "Zalo" ở giữa (mức sửa lỗi H nên vẫn quét được)
        function veQrZalo(qr) {
            var n = qr.getModuleCount(), le = 2, o = 10, kich = (n + le * 2) * o, tam = kich / 2;
            var banKinhLogo = Math.max(2.6, n * 0.1) * o, vungTrong = banKinhLogo + o * 0.9;
            var svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + kich + ' ' + kich + '" shape-rendering="geometricPrecision">';
            svg += '<rect width="' + kich + '" height="' + kich + '" fill="#fff"/>';
            function mat(x, y) {   // mắt định vị 7x7 ô: viền đen bo góc, nền trắng, lõi đen bo góc
                var X = (le + x) * o, Y = (le + y) * o;
                return '<rect x="' + X + '" y="' + Y + '" width="' + 7 * o + '" height="' + 7 * o + '" rx="' + 2.2 * o + '" fill="#000"/>' +
                    '<rect x="' + (X + o) + '" y="' + (Y + o) + '" width="' + 5 * o + '" height="' + 5 * o + '" rx="' + 1.5 * o + '" fill="#fff"/>' +
                    '<rect x="' + (X + 2 * o) + '" y="' + (Y + 2 * o) + '" width="' + 3 * o + '" height="' + 3 * o + '" rx="' + 1.1 * o + '" fill="#000"/>';
            }
            svg += mat(0, 0) + mat(n - 7, 0) + mat(0, n - 7);
            function trongMat(r, c) { return (r < 8 && c < 8) || (r < 8 && c >= n - 8) || (r >= n - 8 && c < 8); }
            for (var r = 0; r < n; r++) {
                for (var c = 0; c < n; c++) {
                    if (trongMat(r, c) || !qr.isDark(r, c)) { continue; }
                    var cx = (le + c + 0.5) * o, cy = (le + r + 0.5) * o;
                    if (Math.sqrt((cx - tam) * (cx - tam) + (cy - tam) * (cy - tam)) < vungTrong) { continue; }
                    svg += '<circle cx="' + cx + '" cy="' + cy + '" r="' + (o * 0.46) + '" fill="#000"/>';
                }
            }
            svg += '<circle cx="' + tam + '" cy="' + tam + '" r="' + banKinhLogo + '" fill="#000"/>';
            svg += '<text x="' + tam + '" y="' + (tam + banKinhLogo * 0.3) + '" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-weight="700" font-size="' + (banKinhLogo * 0.82) + '" fill="#fff">Zalo</text>';
            return svg + '</svg>';
        }
        var ve = $('.mtt-zalo-qr-ve');
        if (ve) {
            try {
                var qr = window.qrcode(0, 'H');
                qr.addData(ve.getAttribute('data-qr'));
                qr.make();
                ve.innerHTML = veQrZalo(qr);
            } catch (err) {
                if (ve.parentNode) { ve.parentNode.hidden = true; }
            }
        }
        var nut = $('.mtt-noi-zalo'), hop = document.getElementById('mttZalo');
        if (!nut || !hop || typeof hop.showModal !== 'function') { return; }
        nut.addEventListener('click', function (e) { e.preventDefault(); hop.showModal(); });
        hop.addEventListener('click', function (e) { if (e.target === hop) { hop.close(); } });   // bấm ra vùng nền tối thì đóng
        var x = $('.mtt-zalo-dong', hop);
        if (x) { x.addEventListener('click', function () { hop.close(); }); }
    })();
    /* ───────── Hộp tìm kiếm: gợi ý điểm đến (kèm số tour) + tháng khởi hành chỉ hiện tháng có tour ───────── */
    $$('.js-tim-tour').forEach(function (form) {
        var inp = $('.ts-diem-den', form), hidden = $('input[name=diem_den]', form), ds = $('.ts-goi-y', form);
        var xp = $('select[name=xp]', form), thang = $('select[name=thang]', form);
        if (!inp || !hidden || !ds) { return; }
        var timer = null, chon = -1, items = [];

        function dong() { ds.hidden = true; inp.setAttribute('aria-expanded', 'false'); chon = -1; }
        function sang(i) {
            items.forEach(function (li, k) { li.classList.toggle('is-chon', k === i); li.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
            chon = i;
            if (items[i]) { inp.setAttribute('aria-activedescendant', items[i].id); }
        }
        function lamMoiThang() {
            if (!thang) { return; }
            api('thang', { diem_den: hidden.value || 0, xp: xp ? xp.value : 0 }, 'GET').then(function (r) {
                var giu = thang.value;
                thang.innerHTML = '';
                var o = document.createElement('option'); o.value = ''; o.textContent = 'Tất cả các tháng'; thang.appendChild(o);
                var co = r.ok && r.thang && r.thang.length;
                (co ? r.thang : []).forEach(function (t) {
                    var op = document.createElement('option');
                    op.value = t.gia_tri; op.textContent = t.nhan + ' (' + t.so_tour + ' tour)';
                    if (t.gia_tri === giu) { op.selected = true; }
                    thang.appendChild(op);
                });
                if (!co) { o.textContent = 'Chưa có lịch khởi hành cố định'; }
            });
        }
        function chonDiem(d) {
            inp.value = d.ten; hidden.value = d.id; dong(); lamMoiThang();
        }
        function ve(r) {
            ds.innerHTML = '';
            items = [];
            // Ô còn trống: hiện bảng lưới "Địa điểm trong nước đang HOT nhất" (ảnh + tên + số tour). Có gõ chữ: danh sách gợi ý gọn.
            var hot = (inp.value.trim() === '' && (r.diem_den || []).length > 0);
            ds.classList.toggle('is-hot', hot);
            if (hot) {
                var dau = document.createElement('li'); dau.className = 'ts-hot-dau'; dau.setAttribute('role', 'presentation');
                dau.textContent = 'Địa điểm trong nước đang HOT nhất';
                ds.appendChild(dau);
            }
            var mucs = [];
            (r.diem_den || []).forEach(function (d) { mucs.push({ loai: 'diem', d: d }); });
            (r.tour || []).forEach(function (t) { mucs.push({ loai: 'tour', t: t }); });
            if (!mucs.length) {
                var rong = document.createElement('li'); rong.className = 'ts-rong'; rong.textContent = 'Không tìm thấy điểm đến phù hợp';
                ds.appendChild(rong);
            }
            mucs.forEach(function (m, k) {
                var li = document.createElement('li');
                li.id = 'ts-opt-' + k; li.setAttribute('role', 'option'); li.className = 'ts-muc';
                if (m.loai === 'diem') {
                    var a = document.createElement('span'); a.className = 'ts-ten'; a.textContent = m.d.ten;
                    var b = document.createElement('span'); b.className = 'ts-so'; b.textContent = m.d.so_tour + ' tour';
                    if (hot) {
                        var anh = document.createElement('span'); anh.className = 'ts-anh'; anh.setAttribute('aria-hidden', 'true');
                        if (m.d.anh) {
                            var im = document.createElement('img'); im.src = m.d.anh; im.alt = ''; im.loading = 'lazy'; im.width = 56; im.height = 56;
                            im.addEventListener('error', function () { im.remove(); anh.classList.add('ts-anh-trong'); });
                            anh.appendChild(im);
                        } else { anh.classList.add('ts-anh-trong'); }
                        var tx = document.createElement('span'); tx.className = 'ts-tx'; tx.appendChild(a); tx.appendChild(b);
                        li.appendChild(anh); li.appendChild(tx);
                    } else {
                        var ic = document.createElement('i'); ic.className = 'bi bi-geo-alt'; ic.setAttribute('aria-hidden', 'true');
                        li.appendChild(ic); li.appendChild(a); li.appendChild(b);
                    }
                    li.addEventListener('mousedown', function (e) { e.preventDefault(); chonDiem(m.d); });
                } else {
                    var ic2 = document.createElement('i'); ic2.className = 'bi bi-signpost-split'; ic2.setAttribute('aria-hidden', 'true');
                    var a2 = document.createElement('span'); a2.className = 'ts-ten'; a2.textContent = m.t.ten;
                    li.appendChild(ic2); li.appendChild(a2);
                    li.addEventListener('mousedown', function (e) { e.preventDefault(); location.href = 'detail.php?id=' + m.t.id; });
                }
                ds.appendChild(li); items.push(li);
            });
            ds.hidden = false; inp.setAttribute('aria-expanded', 'true');
        }
        function goiY() {
            api('goi_y', { q: inp.value.trim() }, 'GET').then(function (r) { if (r.ok) { ve(r); } });
        }
        inp.addEventListener('input', function () {
            hidden.value = '';   // gõ lại thì bỏ điểm đến đã chọn
            clearTimeout(timer); timer = setTimeout(goiY, 200);
        });
        inp.addEventListener('focus', goiY);
        inp.addEventListener('click', function () { if (ds.hidden) { goiY(); } });   // bấm lại vào ô đang focus thì mở lại bảng gợi ý
        inp.addEventListener('blur', function () { setTimeout(dong, 120); });
        inp.addEventListener('keydown', function (e) {
            if (ds.hidden) { return; }
            if (e.key === 'ArrowDown') { e.preventDefault(); sang(Math.min(items.length - 1, chon + 1)); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); sang(Math.max(0, chon - 1)); }
            else if (e.key === 'Enter' && chon >= 0) { e.preventDefault(); items[chon].dispatchEvent(new MouseEvent('mousedown', { cancelable: true })); }
            else if (e.key === 'Escape') { dong(); }
        });
        if (xp) { xp.addEventListener('change', lamMoiThang); }
        // Chip mức giá: bấm lại chip đang chọn để bỏ chọn
        $$('input[name=gia]', form).forEach(function (r) {
            r.addEventListener('mousedown', function () { r.setAttribute('data-truoc', r.checked ? '1' : '0'); });
            r.addEventListener('click', function () { if (r.getAttribute('data-truoc') === '1') { r.checked = false; } });
        });
        form.addEventListener('submit', function () {
            // Đã chọn điểm đến theo mã thì không gửi kèm chữ (tránh lọc hai lần)
            if (hidden.value) { inp.disabled = true; setTimeout(function () { inp.disabled = false; }, 0); }
            $$('select,input', form).forEach(function (el) { if (!el.disabled && el.name && el.value === '' && el.type !== 'submit') { el.disabled = true; setTimeout(function () { el.disabled = false; }, 0); } });
        });
        lamMoiThang();
    });
})();
