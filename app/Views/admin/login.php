<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Đăng nhập quản trị - Miền Tây Travel</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Lexend:wght@600;700;800&display=swap" rel="stylesheet">

    <style>
        :root { --adl-cam: #FF6B00; --adl-xanh: #38BDF8; }
        * { box-sizing: border-box; }
        html, body { height: 100%; }
        body.adl-body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px 16px; font-family: 'Inter', sans-serif; color: #fff; background: #0a1f3f; overflow-x: hidden; position: relative; }

        /* ── Nền: ảnh độ phân giải cao, zoom chậm, phủ màu để chữ luôn rõ ── */
        .adl-nen { position: fixed; inset: 0; z-index: 0; overflow: hidden; background: linear-gradient(150deg, #0b2a55 0%, #0a1f3f 55%, #07304f 100%); }
        .adl-nen-anh { position: absolute; inset: -3%; background: var(--adl-anh, none) center / cover no-repeat; animation: adlZoom 30s ease-in-out infinite alternate; will-change: transform; }
        .adl-nen::after { content: ''; position: absolute; inset: 0;
            background: radial-gradient(110% 85% at 50% 38%, rgba(4, 18, 44, .12) 0%, rgba(4, 18, 44, .62) 100%), linear-gradient(180deg, rgba(2, 132, 199, .16) 0%, rgba(4, 18, 44, .5) 100%); }
        @keyframes adlZoom { from { transform: scale(1) translate3d(0, 0, 0); } to { transform: scale(1.09) translate3d(-1.2%, -.8%, 0); } }

        /* Quầng sáng trôi nhẹ */
        .adl-cau { position: absolute; border-radius: 50%; filter: blur(70px); opacity: .55; z-index: 1; animation: adlTroi 16s ease-in-out infinite alternate; }
        .adl-cau.a { width: 420px; height: 420px; left: -120px; top: -100px; background: radial-gradient(circle, rgba(255, 107, 0, .75), transparent 70%); }
        .adl-cau.b { width: 520px; height: 520px; right: -160px; bottom: -180px; background: radial-gradient(circle, rgba(56, 189, 248, .7), transparent 70%); animation-delay: -6s; }
        @keyframes adlTroi { from { transform: translate3d(0, 0, 0) scale(1); } to { transform: translate3d(40px, 30px, 0) scale(1.12); } }

        /* ── Thẻ đăng nhập kính mờ ── */
        .adl-the { position: relative; z-index: 2; width: 100%; max-width: 410px; padding: 40px 34px 30px; border-radius: 30px;
            background: linear-gradient(160deg, rgba(255, 255, 255, .22) 0%, rgba(255, 255, 255, .08) 100%);
            box-shadow: 0 34px 90px rgba(2, 10, 30, .6), inset 0 1px 0 rgba(255, 255, 255, .4);
            -webkit-backdrop-filter: blur(22px) saturate(150%); backdrop-filter: blur(22px) saturate(150%);
            animation: adlVao .9s cubic-bezier(.2, .8, .2, 1) both; }
        .adl-the::before { content: ''; position: absolute; inset: 0; border-radius: inherit; padding: 1.2px; pointer-events: none;
            background: linear-gradient(140deg, rgba(255, 255, 255, .85), rgba(255, 255, 255, .06) 42%, rgba(255, 107, 0, .65));
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0); -webkit-mask-composite: xor; mask-composite: exclude; }
        @keyframes adlVao { from { opacity: 0; transform: translateY(26px) scale(.97); } to { opacity: 1; transform: none; } }
        .adl-the > * { animation: adlLen .7s cubic-bezier(.2, .8, .2, 1) both; }
        .adl-the > :nth-child(1) { animation-delay: .15s; } .adl-the > :nth-child(2) { animation-delay: .25s; }
        .adl-the > :nth-child(3) { animation-delay: .33s; } .adl-the > :nth-child(4) { animation-delay: .41s; } .adl-the > :nth-child(5) { animation-delay: .5s; }
        @keyframes adlLen { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }

        /* Logo */
        .adl-logo { display: flex; flex-direction: column; align-items: center; gap: .75rem; text-decoration: none; color: #fff; margin-bottom: 1.5rem; }
        .adl-logo:hover { color: #fff; }
        .adl-logo-anh { width: 72px; height: 72px; border-radius: 22px; background: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; color: var(--adl-cam);
            box-shadow: 0 0 0 3px rgba(255, 107, 0, .95), 0 0 0 9px rgba(255, 107, 0, .22), 0 14px 30px rgba(0, 0, 0, .4); animation: adlNhip 3.6s ease-in-out infinite; overflow: hidden; }
        .adl-logo-anh img { width: 54px; height: 54px; object-fit: contain; }
        .adl-logo-anh [hidden] { display: none !important; }
        @keyframes adlNhip { 0%, 100% { box-shadow: 0 0 0 3px rgba(255, 107, 0, .95), 0 0 0 9px rgba(255, 107, 0, .22), 0 14px 30px rgba(0, 0, 0, .4); } 50% { box-shadow: 0 0 0 3px rgba(255, 107, 0, .95), 0 0 0 15px rgba(255, 107, 0, .08), 0 14px 30px rgba(0, 0, 0, .4); } }
        .adl-logo-chu { text-align: center; line-height: 1.15; }
        .adl-logo-chu strong { display: block; font-family: 'Lexend', sans-serif; font-size: 1.35rem; font-weight: 800; letter-spacing: .6px; text-transform: uppercase; text-shadow: 0 2px 12px rgba(0, 0, 0, .35); }
        .adl-logo-chu strong em { font-style: normal; color: #6FD0FF; }
        .adl-logo-chu small { display: block; margin-top: 5px; color: #FFB27A; font-size: .68rem; font-weight: 700; letter-spacing: 3px; text-transform: uppercase; }

        .adl-an { position: absolute; width: 1px; height: 1px; margin: -1px; padding: 0; overflow: hidden; clip: rect(0, 0, 0, 0); border: 0; }

        .adl-loi { display: flex; align-items: center; gap: .6rem; background: rgba(239, 68, 68, .28); border: 1px solid rgba(252, 165, 165, .7); color: #fff; border-radius: 14px; padding: .7rem 1rem; font-size: .9rem; font-weight: 600; margin-bottom: 1rem; animation: adlRung .5s ease both; }
        @keyframes adlRung { 15% { transform: translateX(-7px); } 35% { transform: translateX(6px); } 55% { transform: translateX(-4px); } 75% { transform: translateX(3px); } }

        /* Ô nhập */
        .adl-o { position: relative; margin-bottom: 1rem; }
        .adl-o > .adl-icon { position: absolute; left: 18px; top: 50%; transform: translateY(-50%); color: rgba(255, 255, 255, .78); font-size: 1.15rem; pointer-events: none; transition: color .2s, transform .2s; }
        .adl-o input { width: 100%; height: 56px; border-radius: 16px; border: 1.5px solid rgba(255, 255, 255, .3); background: rgba(255, 255, 255, .12); color: #fff; font-size: 1rem; padding: 0 52px 0 50px; transition: border-color .2s, background .2s, box-shadow .2s; }
        .adl-o input::placeholder { color: rgba(255, 255, 255, .72); }
        .adl-o input:hover { background: rgba(255, 255, 255, .16); }
        .adl-o input:focus { outline: 0; background: rgba(255, 255, 255, .2); border-color: #FFB27A; box-shadow: 0 0 0 4px rgba(255, 107, 0, .28); }
        .adl-o:focus-within > .adl-icon { color: #FFB27A; transform: translateY(-50%) scale(1.12); }
        .adl-o input:-webkit-autofill { -webkit-text-fill-color: #fff; -webkit-box-shadow: 0 0 0 1000px rgba(24, 60, 112, .92) inset; caret-color: #fff; border-color: rgba(255, 255, 255, .35); }
        .adl-mat { position: absolute; right: 7px; top: 7px; width: 42px; height: 42px; border: 0; border-radius: 12px; background: transparent; color: rgba(255, 255, 255, .8); font-size: 1.15rem; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; transition: background .15s, color .15s; }
        .adl-mat:hover { background: rgba(255, 255, 255, .18); color: #fff; }
        .adl-mat:focus-visible { outline: 2px solid #FFB27A; outline-offset: 1px; }
        .adl-caps { display: none; align-items: center; gap: .4rem; margin: -.4rem 0 .9rem; font-size: .82rem; font-weight: 600; color: #FFD3A8; }
        .adl-caps.is-on { display: flex; }

        /* Nút */
        .adl-nut { position: relative; overflow: hidden; width: 100%; height: 56px; margin-top: .4rem; border: 0; border-radius: 16px; background: linear-gradient(135deg, #FF8A2A 0%, #F25A00 100%); color: #fff; font-weight: 700; font-size: 1.06rem; letter-spacing: .4px;
            display: inline-flex; align-items: center; justify-content: center; gap: .6rem; cursor: pointer; box-shadow: 0 14px 30px rgba(242, 90, 0, .45), inset 0 1px 0 rgba(255, 255, 255, .35); transition: transform .18s, box-shadow .18s; }
        .adl-nut::after { content: ''; position: absolute; top: 0; bottom: 0; left: -60%; width: 40%; background: linear-gradient(100deg, transparent, rgba(255, 255, 255, .55), transparent); transform: skewX(-20deg); transition: left .7s ease; }
        .adl-nut:hover { transform: translateY(-2px); box-shadow: 0 20px 38px rgba(242, 90, 0, .55), inset 0 1px 0 rgba(255, 255, 255, .4); }
        .adl-nut:hover::after { left: 130%; }
        .adl-nut:active { transform: translateY(0); }
        .adl-nut:focus-visible { outline: 3px solid rgba(255, 255, 255, .8); outline-offset: 3px; }
        .adl-nut .bi { transition: transform .2s; }
        .adl-nut:hover .bi { transform: translateX(4px); }
        .adl-nut:disabled { cursor: wait; filter: saturate(.8) brightness(.95); transform: none; }
        .adl-quay { display: none; width: 18px; height: 18px; border: 2.5px solid rgba(255, 255, 255, .45); border-top-color: #fff; border-radius: 50%; animation: adlQuay .7s linear infinite; }
        .adl-nut.is-dang .adl-quay { display: inline-block; }
        .adl-nut.is-dang .bi { display: none; }
        @keyframes adlQuay { to { transform: rotate(360deg); } }

        .adl-ve { display: flex; justify-content: center; margin-top: 1.4rem; }
        .adl-ve a { color: rgba(255, 255, 255, .82); text-decoration: none; font-size: .9rem; font-weight: 500; display: inline-flex; align-items: center; gap: .4rem; transition: color .15s, gap .15s; }
        .adl-ve a:hover { color: #FFB27A; gap: .65rem; }

        @media (max-width: 480px) { .adl-the { padding: 34px 22px 26px; border-radius: 26px; } .adl-logo-anh { width: 64px; height: 64px; } .adl-logo-anh img { width: 48px; height: 48px; } }
        @media (prefers-reduced-motion: reduce) { .adl-nen-anh, .adl-cau, .adl-logo-anh, .adl-the, .adl-the > *, .adl-loi { animation: none !important; } .adl-nut::after { display: none; } }
        /* Trình duyệt không hỗ trợ kính mờ: dùng nền đặc hơn để chữ vẫn rõ */
        @supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) { .adl-the { background: rgba(12, 36, 74, .9); } }
    </style>
</head>

<body class="adl-body">

<div class="adl-nen" aria-hidden="true">
    <div class="adl-nen-anh"<?= $anh_nen !== '' ? ' style="--adl-anh: url(\'' . htmlspecialchars(anh_url_css($anh_nen), ENT_QUOTES, 'UTF-8') . '\')"' : '' ?>></div>
    <span class="adl-cau a"></span>
    <span class="adl-cau b"></span>
</div>

<main class="adl-the">
    <a class="adl-logo" href="index.php" aria-label="Về trang chủ Miền Tây Travel">
        <span class="adl-logo-anh"><img src="image/giao-dien/giao-dien-6469dbfb8a.png" width="54" height="54" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><i class="bi bi-compass-fill" hidden></i></span>
        <span class="adl-logo-chu"><strong>MIỀNTÂY <em>TRAVEL</em></strong><small>Admin Panel</small></span>
    </a>

    <?php if ($error !== ''): ?>
        <div class="adl-loi" role="alert"><i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i><span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span></div>
    <?php endif; ?>

    <form method="POST" action="" id="formDangNhapAdmin" novalidate>
        <?= csrf_field() ?>

        <div class="adl-o">
            <label class="adl-an" for="adlUser">Tên đăng nhập</label>
            <i class="bi bi-person adl-icon" aria-hidden="true"></i>
            <input type="text" id="adlUser" name="username" placeholder="Tên đăng nhập" autocomplete="username" maxlength="50" required autofocus
                   value="<?= htmlspecialchars((string)($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="adl-o">
            <label class="adl-an" for="passwordInput">Mật khẩu</label>
            <i class="bi bi-lock adl-icon" aria-hidden="true"></i>
            <input type="password" id="passwordInput" name="password" placeholder="Mật khẩu" autocomplete="current-password" maxlength="128" required>
            <button type="button" class="adl-mat" id="togglePassword" aria-label="Hiện hoặc ẩn mật khẩu" aria-pressed="false"><i class="bi bi-eye" aria-hidden="true"></i></button>
        </div>
        <div class="adl-caps" id="adlCaps" role="status"><i class="bi bi-exclamation-circle-fill" aria-hidden="true"></i> Caps Lock đang bật</div>

        <button type="submit" class="adl-nut" id="adlNut"><span class="adl-quay" aria-hidden="true"></span><span class="adl-chu-nut">Đăng nhập</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    </form>

    <div class="adl-ve"><a href="index.php"><i class="bi bi-arrow-left" aria-hidden="true"></i> Trang chủ</a></div>
</main>

<script>
(function () {
    // Hiện / ẩn mật khẩu
    var nutMat = document.getElementById('togglePassword'), oMat = document.getElementById('passwordInput');
    if (nutMat && oMat) {
        nutMat.addEventListener('click', function () {
            var hien = oMat.type === 'password';
            oMat.type = hien ? 'text' : 'password';
            nutMat.setAttribute('aria-pressed', hien ? 'true' : 'false');
            nutMat.querySelector('i').className = hien ? 'bi bi-eye-slash' : 'bi bi-eye';
            oMat.focus();
        });
    }

    // Cảnh báo Caps Lock khi gõ mật khẩu
    var caps = document.getElementById('adlCaps');
    function kiemCaps(e) { if (caps && e.getModifierState) { caps.classList.toggle('is-on', e.getModifierState('CapsLock')); } }
    if (oMat) {
        oMat.addEventListener('keydown', kiemCaps);
        oMat.addEventListener('keyup', kiemCaps);
        oMat.addEventListener('blur', function () { if (caps) { caps.classList.remove('is-on'); } });
    }

    // Chống bấm đúp: khóa nút và hiện vòng quay khi đang gửi
    var form = document.getElementById('formDangNhapAdmin'), nut = document.getElementById('adlNut');
    if (form && nut) {
        form.addEventListener('submit', function () {
            if (!form.username.value.trim() || !form.password.value) { return; }   // thiếu thông tin: để máy chủ báo lỗi
            nut.disabled = true; nut.classList.add('is-dang');
            nut.querySelector('.adl-chu-nut').textContent = 'Đang đăng nhập...';
        });
    }
    // Quay lại bằng nút Back của trình duyệt thì mở khóa nút
    window.addEventListener('pageshow', function () {
        if (!nut) { return; }
        nut.disabled = false; nut.classList.remove('is-dang');
        var c = nut.querySelector('.adl-chu-nut'); if (c) { c.textContent = 'Đăng nhập'; }
    });
})();
</script>
</body>
</html>
