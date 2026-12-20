/**
 * assets/js/form-validate.js — Kiểm tra form phía trình duyệt (chỉ để phản hồi nhanh; SERVER mới là nơi kiểm tra chính).
 * Không dùng alert: lỗi hiện ngay dưới ô nhập. Quy tắc/regex khớp includes/validator.php.
 *
 * Cách dùng:
 *   <form data-validate novalidate> ... </form>
 *   <input name="email" data-v="email" required>
 * Các giá trị data-v (có thể ghép bằng dấu cách):
 *   name | email | phone | password | confirm:#idOCanKhop | money[:min:max] | int:min:max | percent[:min:max]
 *   date[:today] | after:#idNgayBatDau | text:min:max | url | anh | coupon | budget
 *   (anh = link http(s) hoặc đường dẫn ảnh nội bộ image/...; url = chỉ link http(s))
 * Thuộc tính khác:
 *   data-label="Tên hiển thị"   data-strength (hiện thanh đo độ mạnh)   data-counter="500" (bộ đếm ký tự)
 *   data-toggle-pw (thêm nút hiện/ẩn mật khẩu)   data-format="money" (tự chèn dấu chấm ngăn nghìn khi gõ)
 */
(function () {
    'use strict';

    var R = {
        name: /^[A-Za-zÀ-ỹ]+(?: [A-Za-zÀ-ỹ]+)*$/,
        phone: /^(0|\+84)(3|5|7|8|9)\d{8}$/,
        coupon: /^[A-Z0-9]{4,20}$/
    };
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function $(sel, ctx) { return (ctx || document).querySelector(sel); }
    function label(el) { return el.getAttribute('data-label') || (el.getAttribute('aria-label')) || ((el.id && $('label[for="' + el.id + '"]')) ? $('label[for="' + el.id + '"]').textContent.replace(/[*:]/g, '').trim() : 'Trường này'); }
    function fmtNum(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    function parseDate(s) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s); if (!m) return null; var d = new Date(+m[1], +m[2] - 1, +m[3]); return (d.getFullYear() === +m[1] && d.getMonth() === +m[2] - 1 && d.getDate() === +m[3]) ? d : null; }
    function today() { var t = new Date(); return new Date(t.getFullYear(), t.getMonth(), t.getDate()); }

    /* ── Hiển thị lỗi / thành công dưới ô nhập ── */
    function errBox(el) {
        var id = (el.id || el.name || 'f') + '-error';
        var box = document.getElementById(id);
        if (box) return box;
        box = document.createElement('div');
        box.id = id; box.className = 'field-error'; box.setAttribute('role', 'alert'); box.hidden = true;
        var anchor = el.closest('.input-group, .pw-wrap') || el;
        anchor.parentNode.insertBefore(box, anchor.nextSibling);
        return box;
    }
    // Ẩn thông báo lỗi do SERVER in sẵn (khi người dùng đã sửa/nhập lại ô đó)
    function hideServerErrors(el) {
        var p = el.parentNode; if (!p) return;
        Array.prototype.forEach.call(p.querySelectorAll('.adm-field-error'), function (n) { n.hidden = true; n.style.display = 'none'; });
    }
    function setError(el, msg) {
        hideServerErrors(el);
        var box = errBox(el);
        box.textContent = msg; box.hidden = false;
        el.classList.add('is-invalid'); el.classList.remove('is-valid');
        el.setAttribute('aria-invalid', 'true'); el.setAttribute('aria-describedby', box.id);
        if (!reduceMotion) { box.classList.remove('shake'); void box.offsetWidth; box.classList.add('shake'); }
        return false;
    }
    function setOk(el) {
        hideServerErrors(el);
        var box = errBox(el);
        box.textContent = ''; box.hidden = true;
        el.classList.remove('is-invalid');
        if (el.value !== '') el.classList.add('is-valid'); else el.classList.remove('is-valid');
        el.removeAttribute('aria-invalid');
        return true;
    }

    /* ── Một ô nhập ── */
    function validateField(el) {
        if (el.disabled || el.type === 'hidden' || el.type === 'submit') return true;
        var rules = (el.getAttribute('data-v') || '').split(/\s+/).filter(Boolean);
        var raw = el.value;
        var name = label(el);
        var required = el.required || el.hasAttribute('data-required');
        var v = raw;

        if (el.type === 'checkbox') { return (required && !el.checked) ? setError(el, 'Vui lòng đồng ý để tiếp tục.') : setOk(el); }
        if (rules.indexOf('password') === -1 && el.type !== 'password' && el.tagName !== 'TEXTAREA') { v = raw.trim(); }
        if (v === '') { return required ? setError(el, name + ' không được để trống.') : setOk(el); }

        for (var i = 0; i < rules.length; i++) {
            var parts = rules[i].split(':'), r = parts[0], msg = null;
            switch (r) {
                case 'name': {
                    var n = v.replace(/\s+/g, ' ');
                    if (n.length < 2 || n.length > 50) msg = name + ' phải từ 2 đến 50 ký tự.';
                    else if (!R.name.test(n)) msg = name + ' chỉ được chứa chữ cái và khoảng trắng.';
                    break;
                }
                case 'email':
                    if (v.length > 100) msg = name + ' tối đa 100 ký tự.';
                    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v)) msg = name + ' không đúng định dạng (ví dụ: ten@gmail.com).';
                    break;
                case 'phone': {
                    var p = v.replace(/[\s.\-]/g, '');
                    if (!R.phone.test(p)) msg = name + ' không hợp lệ (10 số, bắt đầu 03/05/07/08/09 hoặc +84).';
                    break;
                }
                case 'password':
                    if (v.length < 8) msg = name + ' tối thiểu 8 ký tự.';
                    else if (v.length > 72) msg = name + ' tối đa 72 ký tự.';
                    else if (!/[A-ZÀ-Ỹ]/.test(v) || !/[a-zà-ỹ]/.test(v) || !/\d/.test(v)) msg = name + ' phải có chữ hoa, chữ thường và chữ số.';
                    break;
                case 'confirm': {
                    var other = $(parts.slice(1).join(':'));
                    if (other && other.value !== raw) msg = 'Mật khẩu nhập lại không khớp.';
                    break;
                }
                case 'money': {
                    var d = v.replace(/[\s.,đĐ₫]/g, '');
                    var min = parts[1] ? +parts[1] : 1, max = parts[2] ? +parts[2] : 100000000;
                    if (!/^\d{1,12}$/.test(d)) msg = name + ' phải là số nguyên dương.';
                    else if (+d < min) msg = name + ' tối thiểu ' + fmtNum(min) + ' đ.';
                    else if (+d > max) msg = name + ' tối đa ' + fmtNum(max) + ' đ.';
                    break;
                }
                case 'budget':
                    if (!/^\d{1,12}$/.test(v.replace(/[\s.,đĐ₫]/g, ''))) msg = name + ' phải là số không âm.';
                    break;
                case 'int': {
                    var imin = parts[1] !== undefined ? +parts[1] : -Infinity, imax = parts[2] !== undefined ? +parts[2] : Infinity;
                    if (!/^-?\d{1,12}$/.test(v)) msg = name + ' phải là số nguyên.';
                    else if (+v < imin || +v > imax) msg = name + ' phải từ ' + imin + ' đến ' + imax + '.';
                    break;
                }
                case 'percent': {
                    var pmin = parts[1] ? +parts[1] : 1, pmax = parts[2] ? +parts[2] : 90;
                    if (!/^\d{1,3}$/.test(v) || +v < pmin || +v > pmax) msg = name + ' phải là số nguyên từ ' + pmin + '% đến ' + pmax + '%.';
                    break;
                }
                case 'date': {
                    var dt = parseDate(v);
                    if (!dt) msg = name + ' không phải ngày hợp lệ.';
                    else if (parts[1] === 'today' && dt < today()) msg = name + ' không được nhỏ hơn ngày hôm nay.';
                    break;
                }
                case 'after': {
                    var start = $(parts.slice(1).join(':'));
                    var s = start && parseDate(start.value), e = parseDate(v);
                    if (s && e && e <= s) msg = name + ' phải sau ngày bắt đầu.';
                    break;
                }
                case 'text': {
                    var tmin = parts[1] ? +parts[1] : 0, tmax = parts[2] ? +parts[2] : 1000;
                    if (v.length < tmin) msg = name + ' tối thiểu ' + tmin + ' ký tự.';
                    else if (v.length > tmax) msg = name + ' tối đa ' + tmax + ' ký tự (hiện ' + v.length + ').';
                    else if (/<\s*\/?\s*(script|iframe|object|embed)\b/i.test(v)) msg = name + ' chứa nội dung không được phép.';
                    break;
                }
                case 'url':
                    if (!/^https?:\/\/\S+$/i.test(v)) msg = name + ' phải bắt đầu bằng http:// hoặc https://.';
                    break;
                case 'anh':
                    /* Link ảnh http(s) HOẶC đường dẫn ảnh đã lưu trong thư mục image/ của website (khớp anh_la_noi_bo() ở includes/anh.php) */
                    if (v.length > 500) msg = name + ' tối đa 500 ký tự.';
                    else if (!/^https?:\/\/\S+$/i.test(v) && !(v.length <= 300 && v.indexOf('..') === -1 && /^image\/(?:[A-Za-z0-9_-]+\/)*[A-Za-z0-9_.-]+\.(?:jpe?g|png|gif|webp|avif|svg)$/i.test(v))) {
                        msg = name + ' phải là link http:// hoặc https://, hoặc đường dẫn ảnh trong thư mục image/ (ví dụ image/tour/anh.jpg).';
                    }
                    break;
                case 'coupon':
                    if (!R.coupon.test(v.toUpperCase().replace(/\s+/g, ''))) msg = name + ' gồm chữ HOA và số, 4–20 ký tự.';
                    break;
            }
            if (msg) return setError(el, msg);
        }
        return setOk(el);
    }

    /* ── Thanh đo độ mạnh mật khẩu ── */
    function strength(pw) {
        var s = 0;
        if (pw.length >= 8) s++;
        if (pw.length >= 12) s++;
        if (/[a-zà-ỹ]/.test(pw) && /[A-ZÀ-Ỹ]/.test(pw)) s++;
        if (/\d/.test(pw)) s++;
        if (/[^A-Za-z0-9À-ỹ]/.test(pw)) s++;
        return Math.min(s, 4);
    }
    function initStrength(el) {
        var wrap = document.createElement('div');
        wrap.className = 'pw-strength'; wrap.setAttribute('aria-live', 'polite');
        wrap.innerHTML = '<div class="pw-strength-bar"><span></span></div><small class="pw-strength-text"></small>';
        var anchor = el.closest('.pw-wrap, .input-group') || el;
        anchor.parentNode.insertBefore(wrap, anchor.nextSibling);
        var bar = wrap.querySelector('span'), txt = wrap.querySelector('.pw-strength-text');
        var names = ['Rất yếu', 'Yếu', 'Trung bình', 'Mạnh', 'Rất mạnh'];
        el.addEventListener('input', function () {
            var s = el.value ? strength(el.value) : -1;
            wrap.setAttribute('data-level', s);
            bar.style.width = s < 0 ? '0' : ((s + 1) * 20) + '%';
            txt.textContent = s < 0 ? '' : 'Độ mạnh: ' + names[s];
        });
    }

    /* ── Nút hiện/ẩn mật khẩu ── */
    function initToggle(el) {
        if (el.closest('.pw-wrap')) return;
        var wrap = document.createElement('div'); wrap.className = 'pw-wrap';
        el.parentNode.insertBefore(wrap, el); wrap.appendChild(el);
        var btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'pw-toggle'; btn.setAttribute('aria-label', 'Hiện mật khẩu'); btn.setAttribute('aria-pressed', 'false');
        btn.innerHTML = '<i class="bi bi-eye" aria-hidden="true"></i>';
        btn.addEventListener('click', function () {
            var show = el.type === 'password';
            el.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            btn.firstChild.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
        wrap.appendChild(btn);
    }

    /* ── Bộ đếm ký tự ── */
    function initCounter(el) {
        var max = +el.getAttribute('data-counter'); if (!max) return;
        var c = document.createElement('small'); c.className = 'char-counter'; c.setAttribute('aria-live', 'off');
        el.parentNode.insertBefore(c, el.nextSibling);
        function upd() { var n = el.value.length; c.textContent = n + '/' + max; c.classList.toggle('over', n > max); }
        el.addEventListener('input', upd); upd();
    }

    /* ── Tự định dạng tiền (dấu chấm ngăn nghìn) ── */
    function initMoney(el) {
        el.setAttribute('inputmode', 'numeric'); el.setAttribute('autocomplete', 'off');
        el.addEventListener('input', function () {
            var before = el.value, pos = el.selectionStart || 0;
            var digitsBeforeCaret = before.slice(0, pos).replace(/\D/g, '').length;
            var d = before.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
            var out = d ? fmtNum(d) : '';
            el.value = out;
            var np = 0, cnt = 0;
            while (np < out.length && cnt < digitsBeforeCaret) { if (/\d/.test(out[np])) cnt++; np++; }
            try { el.setSelectionRange(np, np); } catch (e) { /* một số kiểu input không hỗ trợ */ }
        });
    }

    /* ── Khởi tạo một form ── */
    function initForm(form) {
        form.setAttribute('novalidate', 'novalidate');
        var fields = form.querySelectorAll('input, select, textarea');
        Array.prototype.forEach.call(fields, function (el) {
            if (el.hasAttribute('data-strength')) initStrength(el);
            if (el.hasAttribute('data-toggle-pw')) initToggle(el);
            if (el.hasAttribute('data-counter')) initCounter(el);
            if (el.getAttribute('data-format') === 'money') initMoney(el);
            var touched = false;
            el.addEventListener('blur', function () {
                touched = true;
                if (el.getAttribute('data-v') && /\bname\b/.test(el.getAttribute('data-v'))) el.value = el.value.replace(/\s+/g, ' ').trim();
                if (el.getAttribute('data-v') && /\bcoupon\b/.test(el.getAttribute('data-v'))) el.value = el.value.toUpperCase().replace(/\s+/g, '');
                validateField(el);
            });
            el.addEventListener('input', function () { if (touched || el.classList.contains('is-invalid')) validateField(el); });
            el.addEventListener('change', function () { validateField(el); });
        });
        // Ô nhập lại phụ thuộc ô gốc: kiểm tra lại khi ô gốc đổi
        Array.prototype.forEach.call(form.querySelectorAll('[data-v*="confirm:"]'), function (c) {
            var m = /confirm:(\S+)/.exec(c.getAttribute('data-v')), src = m && $(m[1]);
            if (src) src.addEventListener('input', function () { if (c.value) validateField(c); });
        });
        form.addEventListener('submit', function (ev) {
            var firstBad = null;
            Array.prototype.forEach.call(form.querySelectorAll('input, select, textarea'), function (el) {
                if (!validateField(el) && !firstBad) firstBad = el;
            });
            if (firstBad) {
                ev.preventDefault();
                firstBad.focus({ preventScroll: false });
                if (firstBad.scrollIntoView) firstBad.scrollIntoView({ block: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
                return;
            }
            // Khóa nút gửi + spinner (chống bấm đúp). Không dùng disabled trước khi trình duyệt tạo dữ liệu form.
            if (form.getAttribute('data-submitting') === '1') { ev.preventDefault(); return; }
            form.setAttribute('data-submitting', '1');
            var btn = ev.submitter || form.querySelector('[type=submit]');
            if (btn) { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); setTimeout(function () { btn.disabled = true; }, 0); }
        });
        window.addEventListener('pageshow', function () {
            form.removeAttribute('data-submitting');
            Array.prototype.forEach.call(form.querySelectorAll('.is-loading'), function (b) { b.classList.remove('is-loading'); b.disabled = false; b.removeAttribute('aria-busy'); });
        });
        // Lỗi do server đã in sẵn (.field-error): gắn aria cho ô tương ứng
        Array.prototype.forEach.call(form.querySelectorAll('.field-error[data-error-for]'), function (box) {
            var f = form.elements[box.getAttribute('data-error-for')];
            if (f && f.setAttribute) {
                f.classList.add('is-invalid'); f.setAttribute('aria-invalid', 'true');
                // Dùng lại đúng hộp lỗi này khi người dùng sửa (tránh hiện lỗi trùng)
                box.id = (f.id || f.name || 'f') + '-error';
                f.setAttribute('aria-describedby', box.id);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        Array.prototype.forEach.call(document.querySelectorAll('form[data-validate]'), initForm);
    });

    // Cho phép trang khác gọi thủ công (ví dụ form tạo động)
    window.FormValidate = { init: initForm, validate: validateField };
})();
