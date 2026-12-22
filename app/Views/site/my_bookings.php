<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đơn của tôi - MIỀNTÂY TRAVEL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lexend:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        /* ============================================================
           HIỆU ỨNG & THIẾT KẾ CAO CẤP - TRANG GIỎ HÀNG MIỀN TÂY TRAVEL
           ============================================================ */
        :root {
            --cart-navy: #1a3c6e;
            --cart-navy-light: #00386B;
            --cart-blue: #00558F;
            --cart-blue-bright: #0284C7;
            --cart-blue-light: #E0F2FE;
            --cart-orange: #FF6B00;
            --cart-orange-hover: #e55e00;
            --cart-orange-soft: #FFF3E8;
            --cart-green: #10B981;
            --cart-green-soft: #ECFDF5;
            --cart-bg: #F8FAFC;
            --cart-card-bg: #FFFFFF;
            --cart-border: #E2E8F0;
            --cart-text-dark: #0F172A;
            --cart-text-body: #475569;
            --cart-text-muted: #94A3B8;
        }

        body {
            font-family: 'Lexend', 'Inter', sans-serif;
            background-color: var(--cart-bg);
            color: var(--cart-text-body);
            overflow-x: hidden;
        }

        /* ── ĐẦU TRANG: ảnh điểm đến nét phủ màu xanh, vòng tròn và máy bay mờ làm điểm nhấn, sóng nhẹ xuống nội dung ── */
        .cart-hero { position: relative; overflow: hidden; color: #fff; padding: 56px 0 86px; background: #00284f; }
        .cart-hero::before { content: ''; position: absolute; inset: -3%; background: var(--hero-anh, none) center / cover no-repeat; animation: heroZoom 34s ease-in-out infinite alternate; will-change: transform; }
        .cart-hero::after { content: ''; position: absolute; inset: 0; background: linear-gradient(112deg, rgba(0, 22, 50, .78) 0%, rgba(0, 52, 102, .5) 52%, rgba(1, 98, 153, .16) 100%); }
        @keyframes heroZoom { from { transform: scale(1); } to { transform: scale(1.07) translate3d(-1%, -.5%, 0); } }
        .cart-hero > .cart-hero-khung { position: relative; z-index: 3; animation: heroVao .7s cubic-bezier(.2, .8, .2, 1) both; }
        .cart-hero-vong { position: absolute; z-index: 2; right: -90px; top: 50%; width: 440px; height: 440px; margin-top: -240px; border-radius: 50%; border: 1px solid rgba(255, 255, 255, .22);
            box-shadow: 0 0 0 56px rgba(255, 255, 255, .035), 0 0 0 112px rgba(255, 255, 255, .025), inset 0 0 70px rgba(56, 189, 248, .22); animation: heroVong 9s ease-in-out infinite alternate; pointer-events: none; }
        .cart-hero-may { position: absolute; z-index: 2; right: 7%; top: 50%; margin-top: -58px; font-size: 6rem; line-height: 1; color: rgba(255, 255, 255, .32); transform: rotate(-14deg); filter: drop-shadow(0 10px 24px rgba(0, 0, 0, .25)); animation: heroBay 7s ease-in-out infinite alternate; pointer-events: none; }
        @keyframes heroVong { from { transform: scale(1); } to { transform: scale(1.07); } }
        @keyframes heroBay { from { transform: translate3d(0, 0, 0) rotate(-14deg); } to { transform: translate3d(14px, -12px, 0) rotate(-10deg); } }
        .cart-breadcrumb { font-size: .86rem; margin-bottom: 14px; }
        .cart-breadcrumb a { color: rgba(255, 255, 255, .78); text-decoration: none; transition: color .2s; }
        .cart-breadcrumb a:hover { color: #fff; }
        .cart-breadcrumb span { color: rgba(255, 255, 255, .45); margin: 0 8px; }
        .cart-breadcrumb span:last-child { color: #fff; font-weight: 600; margin: 0; }
        .cart-hero h1 { font-size: clamp(2.3rem, 4.8vw, 3.4rem); font-weight: 800; color: #fff; letter-spacing: -.8px; line-height: 1.08; margin: 0; text-shadow: 0 6px 26px rgba(0, 18, 42, .5); }
        .cart-hero h1::after { content: ''; display: block; width: 68px; height: 5px; margin-top: 16px; border-radius: 5px; background: linear-gradient(90deg, #FF8A2A, #FFC48A); box-shadow: 0 4px 14px rgba(255, 138, 42, .55); }
        .cart-hero-chao { display: flex; align-items: center; gap: .6rem; margin: 18px 0 0; font-size: 1.08rem; color: rgba(255, 255, 255, .92); }
        .cart-hero-chao i { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, #FF8A2A, #F25A00); display: inline-flex; align-items: center; justify-content: center; font-size: 1.05rem; box-shadow: 0 6px 16px rgba(242, 90, 0, .5); }
        .cart-hero > .cart-hero-song { position: absolute; left: 0; right: 0; bottom: -1px; width: 100%; height: 38px; z-index: 4; display: block; }
        .cart-hero-song path { fill: var(--cart-bg); }
        @keyframes heroVao { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
        @media (max-width: 767.98px) {
            .cart-hero-vong { right: -170px; opacity: .7; }
            .cart-hero-may { right: 6%; font-size: 4rem; margin-top: -40px; }
        }
        @keyframes cardEntrance {
            0% { opacity: 0; transform: translateY(14px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* ── THANH TRẠNG THÁI (4 mục: Tất cả / Chờ xác nhận / Đã xác nhận / Đã hủy) ── */
        .mb-tabs {
            display: flex;
            background: #ffffff;
            border: 1px solid var(--cart-border);
            border-radius: 14px;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            scrollbar-width: none;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0, 40, 77, 0.04);
        }

        .mb-tabs::-webkit-scrollbar {
            display: none;
        }

        .mb-tab {
            flex: 1 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 15px 22px;
            color: var(--cart-text-body);
            font-size: 0.95rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            border-bottom: 3px solid transparent;
            transition: color 0.2s, border-color 0.2s, background 0.2s;
        }

        .mb-tab:hover {
            color: var(--cart-navy);
            background: #F8FAFC;
        }

        .mb-tab:focus-visible {
            outline: 2px solid var(--cart-blue-bright);
            outline-offset: -2px;
        }

        .mb-tab.active {
            color: var(--cart-navy);
            background: #FFF8F1;
            border-bottom-color: var(--cart-orange);
        }

        .mb-count {
            min-width: 24px;
            padding: 1px 8px;
            border-radius: 50px;
            background: #EEF2F6;
            color: var(--cart-text-body);
            font-size: 0.78rem;
            font-weight: 700;
            text-align: center;
        }

        .mb-tab.active .mb-count {
            background: var(--cart-orange);
            color: #ffffff;
        }

        /* ── THẺ ĐƠN ── */
        .mb-card {
            background: #ffffff;
            border: 1px solid var(--cart-border);
            border-radius: 14px;
            margin-bottom: 16px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 40, 77, 0.04);
            animation: cardEntrance 0.35s ease both;
        }

        .mb-card[hidden] {
            display: none;
        }

        .mb-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px 12px;
            padding: 12px 18px;
            background: #FAFBFD;
            border-bottom: 1px solid #EEF2F6;
        }

        .mb-head-l {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 4px 14px;
            min-width: 0;
            font-size: 0.86rem;
            color: var(--cart-text-body);
        }

        .mb-code {
            font-weight: 700;
            color: var(--cart-navy);
        }

        .mb-status {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .mb-st-cho { background: #FFF3E8; color: #C2410C; }
        .mb-st-tt { background: #E0F2FE; color: #075985; }
        .mb-st-duyet { background: #E0F2FE; color: #00558F; }
        .mb-st-huy { background: #F1F5F9; color: #64748B; }
        .mb-st-khac { background: #F1F5F9; color: #475569; }

        .mb-body {
            display: flex;
            gap: 16px;
            padding: 16px 18px;
        }

        .mb-thumb {
            flex: 0 0 150px;
            height: 104px;
            border-radius: 10px;
            overflow: hidden;
            background: #E2E8F0;
            display: block;
        }

        .mb-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        /* Vé máy bay không có ảnh: khung biểu tượng cùng cỡ với ảnh tour */
        .mb-thumb-ve {
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--cart-blue-light);
            color: var(--cart-blue);
            font-size: 2.2rem;
        }

        .mb-info {
            flex: 1 1 auto;
            min-width: 0;
        }

        .mb-title {
            margin: 0 0 8px;
            font-size: 1.05rem;
            font-weight: 700;
            line-height: 1.4;
            color: var(--cart-text-dark);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            overflow-wrap: anywhere;
        }

        .mb-title a {
            color: inherit;
            text-decoration: none;
        }

        .mb-title a:hover {
            color: var(--cart-blue-bright);
        }

        .mb-meta {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 5px 18px;
            font-size: 0.86rem;
        }

        .mb-meta li {
            display: flex;
            align-items: flex-start;
            gap: 7px;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .mb-meta i {
            color: var(--cart-blue-bright);
            margin-top: 2px;
        }

        .mb-meta strong {
            color: var(--cart-text-dark);
            font-weight: 600;
        }

        .mb-meta small {
            color: var(--cart-text-muted);
        }

        /* Khối thanh toán: phương thức, trạng thái thanh toán (riêng với trạng thái đơn), tổng tiền */
        .mb-pay {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px 18px;
            padding: 12px 18px;
            border-top: 1px dashed var(--cart-border);
        }

        .mb-pay-l {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px 12px;
            font-size: 0.86rem;
        }

        .mb-pay-l strong {
            color: var(--cart-text-dark);
            font-weight: 600;
        }

        .mb-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 10px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .mb-chip-paid { background: #ECFDF5; color: #047857; }
        .mb-chip-unpaid { background: #FEF3C7; color: #92400E; }
        .mb-chip-wait { background: #E0F2FE; color: #075985; }
        .mb-chip-invalid { background: #FEE2E2; color: #991B1B; }
        .mb-chip-refund { background: #F1F5F9; color: #475569; }

        .mb-hold {
            flex-basis: 100%;
            font-size: 0.8rem;
            color: #92400E;
        }

        .mb-total {
            text-align: right;
            font-size: 0.86rem;
            color: var(--cart-text-body);
        }

        .mb-total strong {
            margin-left: 6px;
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--cart-orange);
            white-space: nowrap;
        }

        .mb-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            padding: 12px 18px;
            background: #FAFBFD;
            border-top: 1px solid #EEF2F6;
        }

        .mb-note {
            margin-right: auto;
            font-size: 0.82rem;
            color: var(--cart-text-body);
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .mb-hold .mb-dem, .mb-hold-in .mb-dem { font-variant-numeric: tabular-nums; color: #EA580C; font-weight: 800; }
        .mb-hold.sap-het .mb-dem, .mb-hold-in.sap-het .mb-dem { color: #DC2626; }
        .mb-hold.da-het-han, .mb-hold-in.da-het-han { color: #DC2626; font-weight: 700; }

        .mb-form {
            display: contents;
        }

        .mb-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 38px;
            padding: 0 16px;
            border: 1px solid transparent;
            border-radius: 10px;
            font-family: inherit;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            cursor: pointer;
            transition: background 0.2s, color 0.2s, border-color 0.2s;
        }

        .mb-btn-pri { background: var(--cart-orange); color: #ffffff; }
        .mb-btn-pri:hover { background: var(--cart-orange-hover); color: #ffffff; }
        .mb-btn-out { background: #ffffff; color: var(--cart-blue); border-color: #BAE6FD; }
        .mb-btn-out:hover { background: var(--cart-blue-light); color: var(--cart-navy); }
        .mb-btn-del { background: #ffffff; color: #E11D48; border-color: #FECDD3; }
        .mb-btn-del:hover { background: #FFF1F2; color: #BE123C; }

        .mb-btn:focus-visible {
            outline: 2px solid var(--cart-blue-bright);
            outline-offset: 2px;
        }

        /* Mục không có đơn nào */
        .mb-empty {
            background: #ffffff;
            border: 1px dashed #CBD5E1;
            border-radius: 14px;
            padding: 44px 20px;
            text-align: center;
            color: var(--cart-text-body);
        }

        .mb-empty[hidden] {
            display: none;
        }

        .mb-empty i {
            display: block;
            font-size: 2.4rem;
            color: #94A3B8;
            margin-bottom: 8px;
        }

        .mb-empty p {
            margin: 0 0 14px;
        }

        /* ── THỐNG KÊ GỌN BÊN PHẢI ── */
        .mb-side {
            position: sticky;
            top: 90px;
        }

        .mb-stat {
            background: #ffffff;
            border: 1px solid var(--cart-border);
            border-radius: 14px;
            padding: 16px 20px 18px;
            box-shadow: 0 2px 10px rgba(0, 40, 77, 0.04);
        }

        .mb-stat h2 {
            margin: 0 0 6px;
            font-size: 1rem;
            font-weight: 800;
            color: var(--cart-navy);
        }

        .mb-stat-row {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 0;
            border-top: 1px solid #F1F5F9;
            font-size: 0.9rem;
        }

        .mb-stat-row strong {
            color: var(--cart-text-dark);
            font-weight: 700;
            white-space: nowrap;
        }

        .mb-stat-row.is-total strong {
            color: var(--cart-orange);
            font-size: 1.1rem;
        }

        .mb-stat-row.is-paid strong { color: #047857; }

        .mb-stat-sub {
            margin: 0 0 4px;
            font-size: 0.78rem;
            color: var(--cart-text-muted);
        }

        .mb-stat-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 12px;
            min-height: 40px;
            border: 1px solid #BAE6FD;
            border-radius: 10px;
            color: var(--cart-blue);
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
        }

        .mb-stat-link:hover {
            background: var(--cart-blue-light);
            color: var(--cart-navy);
        }

        /* ── EMPTY STATE VỚI HIỆU ỨNG FLOATING SÔNG NƯỚC ── */
        .cart-empty-wrapper {
            background: #ffffff;
            border: 1px solid #E2E8F0;
            border-radius: 26px;
            padding: 70px 24px;
            text-align: center;
            box-shadow: 0 10px 32px rgba(0, 40, 77, 0.05);
            max-width: 720px;
            margin: 0 auto;
            position: relative;
            overflow: hidden;
        }

        .empty-icon-circle {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: linear-gradient(135deg, #E0F2FE 0%, #BAE6FD 100%);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 26px;
            color: var(--cart-blue-bright);
            font-size: 3.5rem;
            box-shadow: 0 10px 28px rgba(2, 132, 199, 0.2);
            animation: floatingWave 3.5s ease-in-out infinite alternate;
        }

        @keyframes floatingWave {
            0% { transform: translateY(0) rotate(0deg); }
            50% { transform: translateY(-10px) rotate(-3deg); }
            100% { transform: translateY(5px) rotate(3deg); }
        }

        .cart-empty-wrapper h3 {
            font-size: 1.7rem;
            font-weight: 800;
            color: var(--cart-navy);
            margin-bottom: 12px;
        }

        .cart-empty-wrapper p {
            font-size: 1.05rem;
            color: var(--cart-text-muted);
            max-width: 500px;
            margin: 0 auto 30px;
            line-height: 1.65;
        }

        .empty-popular-tags {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 32px;
            padding-top: 26px;
            border-top: 1px solid #F1F5F9;
        }

        .popular-tag {
            background: #F8FAFC;
            border: 1px solid var(--cart-border);
            color: var(--cart-text-body);
            font-size: 0.85rem;
            padding: 7px 16px;
            border-radius: 50px;
            text-decoration: none;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .popular-tag:hover {
            background: var(--cart-blue-light);
            color: var(--cart-blue);
            border-color: #BAE6FD;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.12);
        }

        /* Notification Alert */
        .cart-alert {
            background: #ECFDF5;
            border: 1px solid #A7F3D0;
            color: #065F46;
            border-radius: 16px;
            padding: 16px 22px;
            font-size: 0.95rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 26px;
            box-shadow: 0 6px 18px rgba(16, 185, 129, 0.1);
            animation: cardEntrance 0.4s ease both;
        }

        /* ── TRANG CHI TIẾT MỘT ĐƠN ── */
        a.mb-code { text-decoration: none; }
        a.mb-code:hover { text-decoration: underline; }
        .mb-ct-lui { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 14px; color: var(--cart-blue); font-weight: 600; text-decoration: none; }
        .mb-ct-lui:hover { color: var(--cart-navy); text-decoration: underline; }
        .mb-ct-khoi { margin-bottom: 16px; }
        .mb-ct-khoi .mb-title { font-size: 1.25rem; }
        .mb-ct-anh { flex-basis: 220px; height: 150px; }
        .mb-ct-h { margin: 0; padding: 14px 18px; border-bottom: 1px solid #EEF2F6; background: #FAFBFD; font-size: 1rem; font-weight: 800; color: var(--cart-navy); }
        .mb-ct-h i { color: var(--cart-blue-bright); margin-right: 6px; }
        .mb-ct-dl { display: grid; grid-template-columns: 150px minmax(0, 1fr); gap: 10px 16px; margin: 0; padding: 16px 18px; font-size: .92rem; }
        .mb-ct-dl dt { color: var(--cart-text-muted); font-weight: 600; }
        .mb-ct-dl dd { margin: 0; color: var(--cart-text-dark); overflow-wrap: anywhere; }
        .mb-ct-ds { margin: 6px 0 0; padding-left: 18px; color: var(--cart-text-body); }
        .mb-ct-ds small { color: var(--cart-text-muted); }
        .mb-ct-moc { list-style: none; margin: 0; padding: 14px 18px 8px; }
        .mb-ct-moc li { position: relative; display: flex; flex-direction: column; gap: 2px; padding: 0 0 12px 18px; border-left: 2px solid #E2E8F0; font-size: .9rem; }
        .mb-ct-moc li::before { content: ''; position: absolute; left: -6px; top: 3px; width: 10px; height: 10px; border-radius: 50%; background: var(--cart-orange); }
        .mb-ct-moc li:last-child { border-left-color: transparent; }
        .mb-ct-moc strong { color: var(--cart-text-dark); }
        .mb-ct-moc span { color: var(--cart-text-body); }
        .mb-ct-bang { padding: 4px 18px 14px; overflow-x: auto; }
        .mb-ct-bang table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        .mb-ct-bang th { text-align: left; color: var(--cart-text-muted); font-weight: 600; padding: 8px 10px 8px 0; border-bottom: 1px solid #EEF2F6; white-space: nowrap; }
        .mb-ct-bang td { padding: 9px 10px 9px 0; border-bottom: 1px solid #F1F5F9; vertical-align: middle; }
        .mb-ct-ma { font-family: ui-monospace, Consolas, monospace; font-size: .8rem; word-break: break-all; }
        .mb-ct-nut { display: flex; flex-direction: column; gap: 8px; margin-top: 14px; }
        .mb-ct-nut .mb-btn { width: 100%; }
        .mb-ct-nut .mb-note { margin: 0; }
        .mb-stat-row .mb-chip { align-self: center; }

        /* ── RESPONSIVE ── */
        @media (max-width: 991.98px) {
            .cart-hero {
                padding: 40px 0 70px;
            }
            .cart-hero h1 {
                font-size: 1.85rem;
            }
            .mb-side {
                position: static;
                margin-top: 8px;
            }
        }

        @media (max-width: 767.98px) {
            .mb-tab {
                padding: 13px 16px;
                font-size: 0.9rem;
            }
            .mb-head,
            .mb-body,
            .mb-pay,
            .mb-actions {
                padding-left: 14px;
                padding-right: 14px;
            }
            .mb-body {
                gap: 12px;
            }
            .mb-thumb {
                flex-basis: 96px;
                height: 80px;
            }
            .mb-title {
                font-size: 0.98rem;
            }
            .mb-meta {
                grid-template-columns: 1fr;
            }
            .mb-pay {
                flex-direction: column;
                align-items: flex-start;
            }
            .mb-total {
                text-align: left;
            }
            .mb-total strong {
                margin-left: 0;
            }
            .mb-note {
                flex: 1 1 100%;
            }
            .mb-actions > .mb-btn,
            .mb-form .mb-btn {
                flex: 1 1 calc(50% - 8px);
                min-height: 44px;
            }
        }

        /* Accessibility: Tôn trọng người dùng bật Reduced Motion */
        @media (prefers-reduced-motion: reduce) {
            .mb-card,
            .cart-alert,
            .cart-hero::before,
            .cart-hero::after,
            .empty-icon-circle {
                animation: none !important;
                transition: none !important;
            }
        }
        @media (max-width: 767.98px) {
            .mb-ct-dl { grid-template-columns: 1fr; gap: 2px 0; }
            .mb-ct-dl dd { margin-bottom: 10px; }
            .mb-ct-anh { flex-basis: 96px; height: 80px; }
            .mb-ct-khoi .mb-title { font-size: 1.05rem; }
        }
    </style>
</head>
<body>

    <?php include VIEW_PATH . '/layouts/navbar.php'; ?>

    <?php 
    // Tên hiển thị người dùng an toàn
    $safeDisplayName = !empty($displayName) ? $displayName : ($_SESSION['user_name'] ?? 'Quý khách');
    ?>

    <?php
    $hero_anh = anh_nen_diem_den();
    ?>
    <header class="cart-hero"<?= $hero_anh !== '' ? ' style="--hero-anh: url(\'' . e(anh_url_css($hero_anh)) . '\')"' : '' ?>>
        <span class="cart-hero-vong" aria-hidden="true"></span>
        <i class="bi bi-airplane-fill cart-hero-may" aria-hidden="true"></i>
        <div class="container cart-hero-khung">
            <nav class="cart-breadcrumb" aria-label="Breadcrumb">
                <a href="index.php"><i class="bi bi-house-door me-1"></i> Trang chủ</a>
                <span>/</span>
                <span>Đơn của tôi</span>
            </nav>
            <h1>Đơn của tôi</h1>
            <p class="cart-hero-chao"><i class="bi bi-person-fill" aria-hidden="true"></i> Xin chào, <strong><?= e($safeDisplayName) ?></strong></p>
        </div>
        <svg class="cart-hero-song" viewBox="0 0 1440 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0,22 C300,44 560,4 840,22 C1080,38 1280,10 1440,22 L1440,40 L0,40 Z"></path></svg>
    </header>

    <main class="container my-5" style="min-height: 55vh;">
        
        <?php if (isset($_GET['msg']) && $_GET['msg'] === 'cancelled'): ?>
            <div class="cart-alert" role="status">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill fs-5 me-2 text-success"></i>
                    <span>Hủy đơn thành công. Chúng tôi rất tiếc và hẹn gặp lại bạn trong những hành trình tiếp theo!</span>
                </div>
                <button type="button" class="btn-close" aria-label="Đóng" onclick="this.parentElement.remove();"></button>
            </div>
        <?php endif; ?>

        <?php
        // Thông báo kết quả từ trang chỉnh sửa đơn (không dùng alert)
        $bk_msgs = [
            'updated'       => ['Cập nhật đơn hàng thành công.', true],
            'booking_locked' => ['Không tìm thấy đơn hoặc đơn đã được admin xử lý nên không thể chỉnh sửa.', false],
            'booking_paid'  => ['Đơn đã được xác nhận thanh toán nên không thể hủy tại đây. Vui lòng liên hệ hotline 0382 123 805 để được hỗ trợ.', false],
            'booking_cho_xn' => ['Đơn này đang được nhân viên xử lý thanh toán nên không hủy được tại đây. Vui lòng liên hệ hotline 0382 123 805 để được hỗ trợ.', false],
            'cancelled_bao' => ['Đã hủy đơn và trả lại chỗ. Vì bạn đã báo chuyển khoản, nhân viên sẽ đối chiếu tài khoản: nếu đã nhận được tiền, chúng tôi sẽ hoàn lại và thông báo cho bạn. Cần gấp vui lòng gọi hotline 0382 123 805.', true],
            'cancelled_before' => ['Yêu cầu này đã được hủy hoặc đã hết hạn giữ chỗ trước đó, không cần thao tác thêm.', false],
            'booking_error' => ['Hệ thống đang bận, vui lòng thử lại sau ít phút.', false],
            'khong_thay'    => ['Không tìm thấy đơn này trong tài khoản của bạn.', false],
        ];
        $bk_key = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
        if ($bk_key === 'booked' && !empty($_SESSION['booking_notice'])) {
            $bk_msgs['booked'] = [(string)$_SESSION['booking_notice'], true];
            unset($_SESSION['booking_notice']);
        }
        if (isset($bk_msgs[$bk_key])): ?>
            <div class="cart-alert" role="status">
                <div class="d-flex align-items-center">
                    <i class="bi <?= $bk_msgs[$bk_key][1] ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-warning' ?> fs-5 me-2"></i>
                    <span><?= e($bk_msgs[$bk_key][0]) ?></span>
                </div>
                <button type="button" class="btn-close" aria-label="Đóng" onclick="this.parentElement.remove();"></button>
            </div>
        <?php endif; ?>

        <?php if ($ct !== null):
            $ma_don     = (int)$ct['ma_don'];
            $muc        = $ct['_muc'];
            $nhan_tt    = $mb_muc[$muc][0] ?? (string)$ct['trang_thai'];
            $pt         = trim((string)($ct['phuong_thuc_thanh_toan'] ?? '')) ?: 'Tiền mặt';
            $pay_status = $ct['trang_thai_thanh_toan'] ?? 'Chưa thanh toán';
            $da_tt_don  = $pay_status === 'Đã thanh toán';
            $ha         = mb_hanh_dong($ct, $vnpay_san_sang);
            $img_src    = !empty($ct['anh_dai_dien']) ? $ct['anh_dai_dien'] : 'image/khong-co-anh.svg';
            $ngay_di    = !empty($ct['ngay_khoi_hanh']) ? date('d/m/Y', strtotime($ct['ngay_khoi_hanh'])) : 'Liên hệ';
            $nl = (int)($ct['so_nguoi_lon'] ?? 0); $te = (int)($ct['so_tre_em'] ?? 0); $eb = (int)($ct['so_em_be'] ?? 0);
            $co_chi_tiet_khach = ($nl + $te + $eb) > 0;
            $goc        = (float)($ct['tong_tien_goc'] ?? 0);
            $giam       = (float)($ct['muc_giam_gia'] ?? 0);
            $giam_vc    = min($giam, (float)($ct['giam_voucher'] ?? 0));
            $giam_khac  = max(0.0, $giam - $giam_vc);
            $tien       = static function ($v): string { return number_format((float)$v, 0, ',', '.') . ' ₫'; };
            $ten_pt_xe  = ['xe' => 'Ô tô', 'may_bay' => 'Máy bay', 'tau' => 'Tàu hỏa', 'xe_may_bay' => 'Xe + Máy bay'][$ct['phuong_tien'] ?? 'xe'] ?? 'Ô tô';
            $thoi_luong = !empty($ct['so_ngay']) ? ((int)$ct['so_ngay'] . ' ngày' . (($ct['so_dem'] ?? null) !== null && $ct['so_dem'] !== '' ? ' ' . (int)$ct['so_dem'] . ' đêm' : '')) : (string)($ct['thoi_luong'] ?? '');
            $nhan_gd    = ['Paid' => ['Thành công', 'paid'], 'Pending' => ['Đang chờ', 'unpaid'], 'Failed' => ['Thất bại', 'refund'], 'Cancelled' => ['Đã hủy', 'refund'], 'Refunded' => ['Đã hoàn tiền', 'refund']];
        ?>
            <a class="mb-ct-lui" href="my_bookings.php<?= $mb_chon !== 'all' ? '?tt=' . e($mb_chon) : '' ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> Quay lại danh sách đơn</a>

            <div class="row g-4">
                <div class="col-lg-8">
                    <section class="mb-card mb-ct-khoi" aria-labelledby="ctTieuDe">
                        <div class="mb-head">
                            <div class="mb-head-l">
                                <span class="mb-code" id="ctTieuDe"><i class="bi bi-ticket-perforated-fill me-1"></i>Chi tiết đơn #<?= $ma_don ?></span>
                                <?php if (!empty($ct['ma_dat_cho'])): ?><span>Mã đặt chỗ: <strong><?= e($ct['ma_dat_cho']) ?></strong></span><?php endif; ?>
                            </div>
                            <span class="mb-status mb-st-<?= e($muc) ?>">
                                <?php if (($muc === 'cho' || $muc === 'tt')): ?><i class="bi bi-hourglass-split"></i>
                                <?php elseif ($muc === 'duyet'): ?><i class="bi bi-patch-check-fill"></i>
                                <?php elseif ($muc === 'huy'): ?><i class="bi bi-x-circle-fill"></i>
                                <?php endif; ?>
                                <?= e($nhan_tt) ?>
                            </span>
                        </div>
                        <div class="mb-body">
                            <a class="mb-thumb mb-ct-anh" href="detail.php?id=<?= (int)$ct['ma_tour'] ?>" tabindex="-1" aria-hidden="true">
                                <img src="<?= e($img_src) ?>" alt="" onerror="this.onerror=null;this.src='image/khong-co-anh.svg';">
                            </a>
                            <div class="mb-info">
                                <h2 class="mb-title"><a href="detail.php?id=<?= (int)$ct['ma_tour'] ?>"><?= e($ct['ten_tour']) ?></a></h2>
                                <ul class="mb-meta">
                                    <li><i class="bi bi-calendar-check"></i><span>Khởi hành: <strong><?= e($ngay_di) ?></strong></span></li>
                                    <?php if ($thoi_luong !== ''): ?><li><i class="bi bi-clock-history"></i><span>Thời gian: <strong><?= e($thoi_luong) ?></strong></span></li><?php endif; ?>
                                    <?php if (!empty($ct['diem_den'])): ?><li><i class="bi bi-geo-alt-fill"></i><span>Điểm đến: <strong><?= e($ct['diem_den']) ?></strong></span></li><?php endif; ?>
                                    <?php if (!empty($ct['noi_khoi_hanh'])): ?><li><i class="bi bi-pin-map-fill"></i><span>Điểm đón: <strong><?= e($ct['noi_khoi_hanh']) ?></strong></span></li><?php endif; ?>
                                    <li><i class="bi bi-bus-front"></i><span>Phương tiện: <strong><?= e($ten_pt_xe) ?></strong></span></li>
                                </ul>
                            </div>
                        </div>
                    </section>

                    <section class="mb-card mb-ct-khoi" aria-labelledby="ctKhach">
                        <h2 class="mb-ct-h" id="ctKhach"><i class="bi bi-person-lines-fill"></i> Thông tin người đặt và hành khách</h2>
                        <dl class="mb-ct-dl">
                            <dt>Người đặt</dt><dd><?= e($ct['ten_khach_hang'] ?? '') ?></dd>
                            <dt>Số điện thoại</dt><dd><?= e($ct['so_dien_thoai'] ?? '') ?></dd>
                            <?php if (!empty($ct['email_lien_he'])): ?><dt>Email</dt><dd><?= e($ct['email_lien_he']) ?></dd><?php endif; ?>
                            <?php if (!empty($ct['dia_chi_lien_he'])): ?><dt>Địa chỉ</dt><dd><?= e($ct['dia_chi_lien_he']) ?></dd><?php endif; ?>
                            <dt>Hành khách</dt>
                            <dd>
                                <strong><?= (int)$ct['so_nguoi'] ?> khách</strong>
                                <?php if ($co_chi_tiet_khach): ?>
                                    <ul class="mb-ct-ds">
                                        <?php if ($nl > 0): ?><li><?= $nl ?> người lớn<?php if (!empty($ct['don_gia_nguoi_lon'])): ?> <small>× <?= e($tien($ct['don_gia_nguoi_lon'])) ?></small><?php endif; ?></li><?php endif; ?>
                                        <?php if ($te > 0): ?><li><?= $te ?> trẻ em (2–11 tuổi)<?php if (!empty($ct['don_gia_tre_em'])): ?> <small>× <?= e($tien($ct['don_gia_tre_em'])) ?></small><?php endif; ?></li><?php endif; ?>
                                        <?php if ($eb > 0): ?><li><?= $eb ?> em bé (dưới 2 tuổi) <small><?= (float)($ct['don_gia_em_be'] ?? 0) > 0 ? '× ' . e($tien($ct['don_gia_em_be'])) : '· không tính phí, không chiếm chỗ' ?></small></li><?php endif; ?>
                                    </ul>
                                <?php endif; ?>
                            </dd>
                            <?php if (!empty($ct['ghi_chu_khach'])): ?><dt>Ghi chú</dt><dd><?= nl2br(e($ct['ghi_chu_khach'])) ?></dd><?php endif; ?>
                        </dl>
                    </section>

                    <section class="mb-card mb-ct-khoi" aria-labelledby="ctMoc">
                        <h2 class="mb-ct-h" id="ctMoc"><i class="bi bi-clock-history"></i> Tiến trình đơn</h2>
                        <ul class="mb-ct-moc">
                            <?php if (!empty($ct['ngay_dat'])): ?><li><strong>Đặt tour</strong><span><?= e(date('H:i d/m/Y', strtotime((string)$ct['ngay_dat']))) ?></span></li><?php endif; ?>
                            <?php if (!empty($ct['bao_ck_luc'])): ?><li><strong>Khách báo đã chuyển khoản</strong><span><?= e(date('H:i d/m/Y', strtotime((string)$ct['bao_ck_luc']))) ?></span></li><?php endif; ?>
                            <?php if ($pay_status === TT_TT_KHONG_HOP_LE): ?><li><strong>Thanh toán không hợp lệ</strong><span>Nhân viên chưa xác nhận được khoản chuyển khoản, vui lòng thanh toán lại</span></li><?php endif; ?>
                            <?php if (($ha['duoc_tt'] || $ha['cho_xn']) && !empty($ct['han_giu_cho'])): ?><li><strong>Giữ chỗ đến</strong><?= mb_giu_cho_html($ct, 'tour', '', 'mb-hold-in') ?></li><?php endif; ?>
                            <?php if ($muc === 'duyet'): ?><li><strong>Quản trị đã xác nhận đơn</strong><span>Tour được giữ chỗ cho bạn</span></li><?php endif; ?>
                            <?php if (!empty($ct['thoi_gian_tt'])): ?><li><strong>Thanh toán thành công</strong><span><?= e(date('H:i d/m/Y', strtotime((string)$ct['thoi_gian_tt']))) ?></span></li><?php endif; ?>
                            <?php if ($muc === 'huy'): ?><li><strong>Đã hủy</strong><span><?= !empty($ct['ngay_huy']) ? e(date('H:i d/m/Y', strtotime((string)$ct['ngay_huy']))) : '' ?><?= !empty($ct['ly_do_huy']) ? ' · ' . e(mb_ly_do_huy_hien_thi($ct['ly_do_huy'])) : '' ?></span></li><?php endif; ?>
                        </ul>
                    </section>

                    <?php if ($ct_gd): ?>
                    <section class="mb-card mb-ct-khoi" aria-labelledby="ctGd">
                        <h2 class="mb-ct-h" id="ctGd"><i class="bi bi-receipt"></i> Lịch sử giao dịch</h2>
                        <div class="mb-ct-bang">
                            <table>
                                <thead><tr><th>Mã giao dịch</th><th>Số tiền</th><th>Trạng thái</th><th>Thời gian</th></tr></thead>
                                <tbody>
                                <?php foreach ($ct_gd as $gd):
                                    [$gd_nhan, $gd_lop] = $nhan_gd[$gd['trang_thai']] ?? [(string)$gd['trang_thai'], 'refund'];
                                    if ($gd['trang_thai'] === 'Pending' && !empty($gd['khach_bao_chuyen_luc'])) { [$gd_nhan, $gd_lop] = ['Chờ xác nhận', 'wait']; }
                                    if ($gd['trang_thai'] === 'Failed' && !empty($gd['ma_quan_tri_xu_ly'])) { [$gd_nhan, $gd_lop] = ['Không hợp lệ', 'invalid']; }
                                    $gd_tg = !empty($gd['thoi_gian_thanh_toan']) ? $gd['thoi_gian_thanh_toan'] : $gd['ngay_tao']; ?>
                                    <tr>
                                        <td data-nhan="Mã giao dịch"><span class="mb-ct-ma"><?= e($gd['ma_don_hang']) ?></span></td>
                                        <td data-nhan="Số tiền"><?= e($tien($gd['so_tien'])) ?></td>
                                        <td data-nhan="Trạng thái"><span class="mb-chip mb-chip-<?= e($gd_lop) ?>"><?= e($gd_nhan) ?></span></td>
                                        <td data-nhan="Thời gian"><?= !empty($gd_tg) ? e(date('H:i d/m/Y', strtotime((string)$gd_tg))) : '' ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <aside class="mb-side" aria-label="Thanh toán và thao tác">
                        <div class="mb-stat">
                            <h2><i class="bi bi-cash-stack me-1"></i> Chi tiết thanh toán</h2>
                            <?php if ($goc > 0 && $giam > 0): ?>
                                <div class="mb-stat-row"><span>Giá niêm yết</span><strong><?= e($tien($goc)) ?></strong></div>
                                <?php if ($giam_khac > 0): ?><div class="mb-stat-row"><span>Giảm giá (ưu đãi giờ chót)</span><strong>−<?= e($tien($giam_khac)) ?></strong></div><?php endif; ?>
                                <?php if ($giam_vc > 0): ?><div class="mb-stat-row"><span>Mã giảm giá<?= $ct_voucher !== '' ? ' ' . e($ct_voucher) : '' ?></span><strong>−<?= e($tien($giam_vc)) ?></strong></div><?php endif; ?>
                            <?php endif; ?>
                            <div class="mb-stat-row is-total"><span>Tổng thanh toán</span><strong><?= e($tien($ct['tong_tien'])) ?></strong></div>
                            <div class="mb-stat-row"><span>Phương thức</span><strong><?= e($pt) ?></strong></div>
                            <div class="mb-stat-row"><span>Trạng thái thanh toán</span>
                                <?php if ($da_tt_don): ?><span class="mb-chip mb-chip-paid"><i class="bi bi-check-circle-fill"></i> Đã thanh toán</span>
                                <?php elseif ($pay_status === 'Hoàn tiền'): ?><span class="mb-chip mb-chip-refund"><i class="bi bi-arrow-counterclockwise"></i> Hoàn tiền</span>
                                <?php elseif ($pay_status === TT_TT_CHO_XAC_NHAN): ?><span class="mb-chip mb-chip-wait"><i class="bi bi-bank"></i> <?= $muc === 'huy' ? 'Chờ đối chiếu tiền' : 'Chờ xác nhận thanh toán' ?></span>
                                <?php elseif ($pay_status === TT_TT_KHONG_HOP_LE): ?><span class="mb-chip mb-chip-invalid"><i class="bi bi-exclamation-triangle-fill"></i> Thanh toán không hợp lệ</span>
                                <?php else: ?><span class="mb-chip mb-chip-unpaid"><i class="bi bi-hourglass-split"></i> <?= e(nhan_thanh_toan($pay_status, (string)($ct['trang_thai'] ?? ''))) ?></span><?php endif; ?>
                            </div>

                            <div class="mb-ct-nut">
                                <?php if ($ha['nut_tt'] !== null): ?>
                                    <a href="<?= e($ha['nut_tt'][0]) ?>" class="mb-btn mb-btn-pri js-hanh-dong-tt"><i class="bi <?= e($ha['nut_tt'][2]) ?>"></i> <?= e($ha['nut_tt'][1]) ?></a>
                                <?php elseif ($ha['vnpay_chua']): ?>
                                    <p class="mb-note">Cổng VNPay tạm thời chưa sẵn sàng, vui lòng liên hệ hotline để được hỗ trợ.</p>
                                <?php elseif (($muc === 'cho' || $muc === 'tt') && $da_tt_don): ?>
                                    <p class="mb-note">Đã thanh toán, đang chờ xác nhận.<?php if ($mb_hotline !== ''): ?> Cần đổi hoặc hủy, vui lòng gọi <?= e($mb_hotline) ?>.<?php endif; ?></p>
                                <?php elseif (($muc === 'cho' || $muc === 'tt') && $pt === 'Tiền mặt'): ?>
                                    <p class="mb-note">Thanh toán tiền mặt trực tiếp với nhân viên tư vấn.</p>
                                <?php elseif ($muc === 'huy' && $da_tt_don && empty($mb_yc['tour:' . $ma_don])): ?>
                                    <p class="mb-note">Khoản đã thanh toán chưa được hoàn tự động<?= $mb_hotline !== '' ? ', vui lòng gọi ' . e($mb_hotline) . ' để được hoàn tiền' : '' ?>.</p>
                                <?php endif; ?>

                                <?= mb_hoan_tien_html($ct, $mb_yc['tour:' . $ma_don] ?? null) ?>

                                <?php if ($ha['huy_duoc']): ?>
                                    <?php if ($ha['sua_huy']): ?><a href="edit_booking.php?id=<?= $ma_don ?>" class="mb-btn mb-btn-out js-hanh-dong-tt"><i class="bi bi-pencil-square"></i> Đổi số khách / ngày đi</a><?php endif; ?>
                                    <form method="POST" action="my_bookings.php" class="mb-form js-hanh-dong-tt">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="booking_id" value="<?= $ma_don ?>">
                                        <button type="submit" name="cancel_booking" class="mb-btn mb-btn-del"
                                                onclick="return confirm(<?= mb_cau_xac_nhan_huy((string)$muc, (bool)$ha['cho_xn'], 'đơn tour', $ma_don) ?>);">
                                            <i class="bi bi-trash3"></i> <?= $muc === 'tt' ? 'Hủy yêu cầu' : 'Hủy đơn' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php if ($muc === 'duyet' || (($muc === 'cho' || $muc === 'tt') && $da_tt_don)): ?>
                                    <a href="export_pdf.php?id=<?= $ma_don ?>" target="_blank" rel="noopener" class="mb-btn mb-btn-out"><i class="bi bi-file-earmark-pdf-fill"></i> Tải vé PDF</a>
                                <?php endif; ?>
                                <?php if ($muc === 'duyet'): ?>
                                    <a href="detail.php?id=<?= (int)$ct['ma_tour'] ?>#review-section" class="mb-btn mb-btn-out"><i class="bi bi-star-fill text-warning"></i> Đánh giá chuyến đi</a>
                                <?php endif; ?>
                                <a href="detail.php?id=<?= (int)$ct['ma_tour'] ?>" class="mb-btn mb-btn-out"><i class="bi <?= $muc === 'huy' ? 'bi-arrow-repeat' : 'bi-arrow-up-right-circle' ?>"></i> <?= $muc === 'huy' ? 'Đặt lại tour này' : 'Xem tour' ?></a>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>

        <?php elseif ($total_count > 0): ?>

            <nav class="mb-tabs" role="tablist" aria-label="Lọc đơn theo trạng thái">
                <?php foreach ($mb_muc as $k => $m): ?>
                    <a href="my_bookings.php<?= $k === 'all' ? '' : '?tt=' . $k ?>"
                       class="mb-tab<?= $mb_chon === $k ? ' active' : '' ?>"
                       role="tab" aria-selected="<?= $mb_chon === $k ? 'true' : 'false' ?>" aria-controls="bookingList"
                       data-tt="<?= $k ?>">
                        <?= e($m[0]) ?> <span class="mb-count"><?= (int)$mb_dem[$k] ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>

            <div class="row g-4">
                
                <div class="col-lg-8">
                    <div id="bookingList" role="tabpanel">
                        <?php foreach ($bookings as $row):
                            // ── Đơn khách sạn / vé máy bay: thẻ riêng, cùng bố cục và 4 mục trạng thái với đơn tour ──
                            if (($row['_loai'] ?? 'tour') !== 'tour'):
                                $loai_dv    = $row['_loai'];
                                $la_ve      = $loai_dv === 've';
                                $muc        = $row['_muc'];
                                $tt_db      = (string)($row['trang_thai'] ?? '');
                                $nhan_tt    = in_array($tt_db, ['Chờ báo giá', 'Đã xuất vé', 'Hoàn thành'], true) ? $tt_db : ($mb_muc[$muc][0] ?? $tt_db);
                                $ma_don     = (int)$row['ma_don'];
                                $pt         = trim((string)($row['phuong_thuc_thanh_toan'] ?? '')) ?: 'Tiền mặt';
                                $pay_status = $row['trang_thai_thanh_toan'] ?? 'Chưa thanh toán';
                                $da_tt_don  = $pay_status === 'Đã thanh toán';
                                $ngay_dat   = !empty($row['ngay_dat']) ? date('d/m/Y H:i', strtotime($row['ngay_dat'])) : '';
                                $ha         = mb_hanh_dong($row, $vnpay_san_sang, $loai_dv);
                                $nut_tt     = $ha['nut_tt'];
                                $cho_bao_gia = $la_ve && $row['tong_tien'] === null;
                                $d_ngay     = static function ($v): string { return !empty($v) ? date('d/m/Y', strtotime((string)$v)) : ''; };
                                if ($la_ve) {
                                    $hang_ghe_ten = ['ECONOMY' => 'Phổ thông', 'PREMIUM_ECONOMY' => 'Phổ thông đặc biệt', 'BUSINESS' => 'Thương gia'];
                                    $di_ten  = trim(($row['tp_di'] ?? '') . ' (' . $row['san_bay_di'] . ')');
                                    $den_ten = trim(($row['tp_den'] ?? '') . ' (' . $row['san_bay_den'] . ')');
                                    $tieu_dv = $di_ten . ' → ' . $den_ten;
                                    $kh_ve = [];
                                    if ((int)$row['so_nguoi_lon'] > 0) { $kh_ve[] = (int)$row['so_nguoi_lon'] . ' người lớn'; }
                                    if ((int)$row['so_tre_em'] > 0) { $kh_ve[] = (int)$row['so_tre_em'] . ' trẻ em'; }
                                    if ((int)$row['so_em_be'] > 0) { $kh_ve[] = (int)$row['so_em_be'] . ' em bé'; }
                                } else {
                                    $tieu_dv = trim((string)($row['ten_khach_san'] ?? 'Khách sạn') . (!empty($row['ten_loai_phong']) ? ' - ' . $row['ten_loai_phong'] : ''));
                                }
                        ?>
                            <article class="mb-card" id="don-<?= e($loai_dv) ?>-<?= $ma_don ?>" data-tt="<?= e($muc) ?>"<?= ($mb_chon !== 'all' && $muc !== $mb_chon) ? ' hidden' : '' ?>>
                                <div class="mb-head">
                                    <div class="mb-head-l">
                                        <span class="mb-code"><i class="bi <?= $la_ve ? 'bi-airplane-fill' : 'bi-building' ?> me-1"></i><?= $la_ve ? 'Vé máy bay' : 'Đơn phòng' ?> #<?= $ma_don ?></span>
                                        <?php if ($la_ve && !empty($row['ma_dat_cho'])): ?><span>Mã đặt chỗ: <strong><?= e($row['ma_dat_cho']) ?></strong></span><?php endif; ?>
                                        <?php if ($ngay_dat !== ''): ?><span><i class="bi bi-calendar-event me-1"></i>Đặt ngày <?= e($ngay_dat) ?></span><?php endif; ?>
                                    </div>
                                    <span class="mb-status mb-st-<?= e($muc) ?>">
                                        <?php if (($muc === 'cho' || $muc === 'tt')): ?><i class="bi bi-hourglass-split"></i>
                                        <?php elseif ($muc === 'duyet'): ?><i class="bi bi-patch-check-fill"></i>
                                        <?php elseif ($muc === 'huy'): ?><i class="bi bi-x-circle-fill"></i>
                                        <?php endif; ?>
                                        <?= e($nhan_tt) ?>
                                    </span>
                                </div>

                                <div class="mb-body">
                                    <?php if ($la_ve): ?>
                                        <a class="mb-thumb mb-thumb-ve" href="flights.php" tabindex="-1" aria-hidden="true"><i class="bi bi-airplane-engines-fill"></i></a>
                                    <?php else: ?>
                                        <a class="mb-thumb" href="hotel_detail.php?id=<?= (int)$row['ma_khach_san'] ?>" tabindex="-1" aria-hidden="true">
                                            <img src="<?= e(!empty($row['anh_ks']) ? $row['anh_ks'] : 'image/khong-co-anh.svg') ?>" alt="" loading="lazy"
                                                 onerror="this.onerror=null;this.src='image/khong-co-anh.svg';">
                                        </a>
                                    <?php endif; ?>
                                    <div class="mb-info">
                                        <h3 class="mb-title">
                                            <?php if ($la_ve): ?><a href="flights.php" title="<?= e($tieu_dv) ?>"><?= e($tieu_dv) ?></a>
                                            <?php else: ?><a href="hotel_detail.php?id=<?= (int)$row['ma_khach_san'] ?>" title="<?= e($tieu_dv) ?>"><?= e($tieu_dv) ?></a><?php endif; ?>
                                        </h3>
                                        <ul class="mb-meta">
                                            <?php if ($la_ve): ?>
                                                <li><i class="bi bi-airplane"></i><span>Ngày đi: <strong><?= e($d_ngay($row['ngay_di'])) ?></strong><?php if ($row['loai_hanh_trinh'] === 'roundtrip' && !empty($row['ngay_ve'])): ?> · Ngày về: <strong><?= e($d_ngay($row['ngay_ve'])) ?></strong><?php endif; ?> <small>(<?= $row['loai_hanh_trinh'] === 'roundtrip' ? 'khứ hồi' : 'một chiều' ?>)</small></span></li>
                                                <li><i class="bi bi-people-fill"></i><span>Hành khách: <strong><?= (int)$row['so_hanh_khach'] ?></strong><?php if ($kh_ve): ?> <small>(<?= e(implode(', ', $kh_ve)) ?>)</small><?php endif; ?></span></li>
                                                <li><i class="bi bi-person-badge"></i><span>Hạng ghế: <strong><?= e($hang_ghe_ten[$row['hang_ghe']] ?? (string)$row['hang_ghe']) ?></strong></span></li>
                                            <?php else: ?>
                                                <li><i class="bi bi-calendar-check"></i><span>Nhận phòng: <strong><?= e($d_ngay($row['ngay_nhan_phong'])) ?></strong> · Trả phòng: <strong><?= e($d_ngay($row['ngay_tra_phong'])) ?></strong></span></li>
                                                <li><i class="bi bi-moon-stars"></i><span><strong><?= (int)$row['tong_so_dem'] ?></strong> đêm · <strong><?= (int)$row['so_phong'] ?></strong> phòng · <strong><?= (int)$row['so_khach'] ?></strong> khách</span></li>
                                                <?php if (!empty($row['thanh_pho'])): ?><li><i class="bi bi-geo-alt-fill"></i><span>Địa điểm: <strong><?= e($row['thanh_pho']) ?></strong></span></li><?php endif; ?>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>

                                <div class="mb-pay">
                                    <div class="mb-pay-l">
                                        <span><i class="bi bi-wallet2 me-1"></i><strong><?= e($pt) ?></strong></span>
                                        <?php if ($da_tt_don): ?>
                                            <span class="mb-chip mb-chip-paid"><i class="bi bi-check-circle-fill"></i> Đã thanh toán</span>
                                            <?php if (!empty($row['thoi_gian_tt'])): ?><small class="text-muted">lúc <?= e(date('H:i d/m/Y', strtotime((string)$row['thoi_gian_tt']))) ?></small><?php endif; ?>
                                        <?php elseif ($pay_status === 'Hoàn tiền'): ?>
                                            <span class="mb-chip mb-chip-refund"><i class="bi bi-arrow-counterclockwise"></i> Hoàn tiền</span>
                                        <?php elseif ($pay_status === TT_TT_CHO_XAC_NHAN): ?>
                                            <span class="mb-chip mb-chip-wait"><i class="bi bi-bank"></i> <?= $muc === 'huy' ? 'Chờ đối chiếu tiền' : 'Chờ xác nhận thanh toán' ?></span>
                                        <?php elseif ($pay_status === TT_TT_KHONG_HOP_LE): ?>
                                            <span class="mb-chip mb-chip-invalid"><i class="bi bi-exclamation-triangle-fill"></i> Thanh toán không hợp lệ</span>
                                        <?php else: ?>
                                            <span class="mb-chip mb-chip-unpaid"><i class="bi bi-hourglass-split"></i> <?= e(nhan_thanh_toan($pay_status, (string)($row['trang_thai'] ?? ''))) ?></span>
                                        <?php endif; ?>
                                        <?php if (($ha['duoc_tt'] || $ha['cho_xn']) && !empty($row['han_giu_cho'])): ?>
                                            <?= mb_giu_cho_html($row, $loai_dv) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mb-total">Tổng tiền<strong><?= $cho_bao_gia ? 'Chờ báo giá' : number_format((float)$row['tong_tien'], 0, ',', '.') . ' ₫' ?></strong></div>
                                </div>

                                <div class="mb-actions">
                                    <?php if ($muc === 'huy'): ?>
                                        <span class="mb-note">
                                            Đơn đã hủy<?php if (!empty($row['ngay_huy'])): ?> lúc <?= e(date('H:i d/m/Y', strtotime((string)$row['ngay_huy']))) ?><?php endif; ?><?php if (!empty($row['ly_do_huy'])): ?>. Lý do: <?= e(mb_ly_do_huy_hien_thi($row['ly_do_huy'])) ?><?php endif; ?>.<?php if ($da_tt_don && empty($mb_yc[$loai_dv . ':' . $ma_don])): ?> Khoản đã thanh toán chưa được hoàn tự động<?= $mb_hotline !== '' ? ', vui lòng gọi ' . e($mb_hotline) . ' để được hoàn tiền' : '' ?>.<?php endif; ?>
                                        </span>
                                    <?php elseif ($da_tt_don && ($muc === 'cho' || $muc === 'tt')): ?>
                                        <span class="mb-note">Đã thanh toán, đang chờ xác nhận.<?php if ($mb_hotline !== ''): ?> Cần đổi hoặc hủy, vui lòng gọi <?= e($mb_hotline) ?>.<?php endif; ?></span>
<?php elseif ($ha['cho_xn']): ?>
<span class="mb-note">Bạn đã báo chuyển khoản. Nhân viên sẽ xác nhận khi nhận được tiền. Nếu không muốn đặt nữa, bạn vẫn hủy được: nếu đã chuyển tiền, chúng tôi sẽ đối chiếu và hoàn lại cho bạn.</span>
                                    <?php elseif ($cho_bao_gia): ?>
                                        <span class="mb-note">Nhân viên sẽ báo giá và liên hệ qua số điện thoại bạn đã để lại.</span>
                                    <?php elseif ($ha['vnpay_chua']): ?>
                                        <span class="mb-note">Cổng VNPay tạm thời chưa sẵn sàng, vui lòng liên hệ hotline để được hỗ trợ.</span>
                                    <?php elseif (($muc === 'cho' || $muc === 'tt') && $pt === 'Tiền mặt'): ?>
                                        <span class="mb-note">Thanh toán tiền mặt trực tiếp với nhân viên tư vấn.</span>
                                    <?php endif; ?>

                                    <?= mb_hoan_tien_html($row, $mb_yc[$loai_dv . ':' . $ma_don] ?? null, $loai_dv) ?>

                                    <?php if ($nut_tt !== null): ?>
                                        <a href="<?= e($nut_tt[0]) ?>" class="mb-btn mb-btn-pri js-hanh-dong-tt"><i class="bi <?= e($nut_tt[2]) ?>"></i> <?= e($nut_tt[1]) ?></a>
                                    <?php endif; ?>

                                    <?php if ($ha['huy_duoc']): ?>
                                        <form method="POST" action="my_bookings.php" class="mb-form js-hanh-dong-tt">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="loai" value="<?= e($loai_dv) ?>">
                                            <input type="hidden" name="booking_id" value="<?= $ma_don ?>">
                                            <button type="submit" name="cancel_dich_vu" class="mb-btn mb-btn-del"
                                                    onclick="return confirm(<?= mb_cau_xac_nhan_huy((string)$muc, (bool)$ha['cho_xn'], $la_ve ? 'đơn vé máy bay' : 'đơn đặt phòng', $ma_don) ?>);">
                                                <i class="bi bi-trash3"></i> <?= $muc === 'tt' ? 'Hủy yêu cầu' : 'Hủy đơn' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <a href="export_pdf.php?loai=<?= e($loai_dv) ?>&amp;id=<?= $ma_don ?>&amp;format=html" target="_blank" rel="noopener" class="mb-btn mb-btn-out"><i class="bi bi-receipt"></i> Chi tiết đơn</a>
                                    <a href="export_pdf.php?loai=<?= e($loai_dv) ?>&amp;id=<?= $ma_don ?>&amp;format=pdf" target="_blank" rel="noopener" class="mb-btn mb-btn-out"><i class="bi bi-file-earmark-pdf-fill"></i> Tải PDF</a>
                                    <?php if ($la_ve): ?>
                                        <a href="flights.php" class="mb-btn mb-btn-out"><i class="bi bi-airplane"></i> <?= $muc === 'huy' ? 'Đặt lại vé' : 'Tìm vé khác' ?></a>
                                    <?php else: ?>
                                        <a href="hotel_detail.php?id=<?= (int)$row['ma_khach_san'] ?>" class="mb-btn mb-btn-out"><i class="bi bi-arrow-up-right-circle"></i> <?= $muc === 'huy' ? 'Đặt lại khách sạn này' : 'Xem khách sạn' ?></a>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php
                                continue;
                            endif;
                            $muc        = $row['_muc'];
                            $status_raw = (string)($row['trang_thai'] ?? '');
                            // Nhãn hiển thị: 'Đã duyệt' trong DB => 'Đã xác nhận'
                            $nhan_tt    = $mb_muc[$muc][0] ?? $status_raw;
                            $ma_don     = (int)$row['ma_don'];
                            $pt         = trim((string)($row['phuong_thuc_thanh_toan'] ?? '')) ?: 'Tiền mặt';
                            $pay_status = $row['trang_thai_thanh_toan'] ?? 'Chưa thanh toán';
                            $da_tt_don  = $pay_status === 'Đã thanh toán';

                            $img_src = !empty($row['anh_dai_dien']) ? $row['anh_dai_dien'] : 'image/khong-co-anh.svg';
                            $ngay_di = !empty($row['ngay_khoi_hanh']) ? date('d/m/Y', strtotime($row['ngay_khoi_hanh'])) : 'Liên hệ';
                            $ngay_dat = !empty($row['ngay_dat']) ? date('d/m/Y H:i', strtotime($row['ngay_dat'])) : '';

                            // Số khách: tổng + chi tiết từng nhóm (đơn cũ chưa có chi tiết thì chỉ hiện tổng)
                            $nl = (int)($row['so_nguoi_lon'] ?? 0);
                            $te = (int)($row['so_tre_em'] ?? 0);
                            $eb = (int)($row['so_em_be'] ?? 0);
                            $chi_tiet_khach = [];
                            if ($nl + $te + $eb > 0) {
                                if ($nl > 0) { $chi_tiet_khach[] = $nl . ' người lớn'; }
                                if ($te > 0) { $chi_tiet_khach[] = $te . ' trẻ em'; }
                                if ($eb > 0) { $chi_tiet_khach[] = $eb . ' em bé'; }
                            }

                            // Hành động khả dụng (thanh toán / sửa / hủy) tính bằng hàm chung với trang chi tiết đơn
                            $ha = mb_hanh_dong($row, $vnpay_san_sang);
                            $duoc_tt = $ha['duoc_tt'];
                            $nut_tt = $ha['nut_tt'];
                            $vnpay_chua_san_sang = $ha['vnpay_chua'];
                            $sua_huy_duoc = $ha['sua_huy'];
                        ?>
                            <article class="mb-card" id="don-<?= $ma_don ?>" data-tt="<?= e($muc) ?>"<?= ($mb_chon !== 'all' && $muc !== $mb_chon) ? ' hidden' : '' ?>>

                                <div class="mb-head">
                                    <div class="mb-head-l">
                                        <a class="mb-code" href="my_bookings.php?don=<?= $ma_don ?>" title="Xem chi tiết đơn"><i class="bi bi-ticket-perforated-fill me-1"></i>Mã đơn #<?= $ma_don ?></a>
                                        <?php if (!empty($row['ma_dat_cho'])): ?>
                                            <span>Mã đặt chỗ: <strong><?= e($row['ma_dat_cho']) ?></strong></span>
                                        <?php endif; ?>
                                        <?php if ($ngay_dat !== ''): ?>
                                            <span><i class="bi bi-calendar-event me-1"></i>Đặt ngày <?= e($ngay_dat) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="mb-status mb-st-<?= e($muc) ?>">
                                        <?php if (($muc === 'cho' || $muc === 'tt')): ?><i class="bi bi-hourglass-split"></i>
                                        <?php elseif ($muc === 'duyet'): ?><i class="bi bi-patch-check-fill"></i>
                                        <?php elseif ($muc === 'huy'): ?><i class="bi bi-x-circle-fill"></i>
                                        <?php endif; ?>
                                        <?= e($nhan_tt) ?>
                                    </span>
                                </div>

                                <div class="mb-body">
                                    <a class="mb-thumb" href="detail.php?id=<?= (int)$row['ma_tour'] ?>" tabindex="-1" aria-hidden="true">
                                        <img src="<?= e($img_src) ?>" alt="" loading="lazy"
                                             onerror="this.onerror=null;this.src='image/khong-co-anh.svg';">
                                    </a>
                                    <div class="mb-info">
                                        <h3 class="mb-title">
                                            <a href="detail.php?id=<?= (int)$row['ma_tour'] ?>" title="<?= e($row['ten_tour']) ?>"><?= e($row['ten_tour']) ?></a>
                                        </h3>
                                        <ul class="mb-meta">
                                            <li><i class="bi bi-calendar-check"></i><span>Khởi hành: <strong><?= e($ngay_di) ?></strong></span></li>
                                            <li><i class="bi bi-people-fill"></i><span>Số khách: <strong><?= (int)$row['so_nguoi'] ?></strong><?php if ($chi_tiet_khach): ?> <small>(<?= e(implode(', ', $chi_tiet_khach)) ?>)</small><?php endif; ?></span></li>
                                            <?php if (!empty($row['diem_den'])): ?>
                                                <li><i class="bi bi-geo-alt-fill"></i><span>Điểm đến: <strong><?= e($row['diem_den']) ?></strong></span></li>
                                            <?php endif; ?>
                                            <?php if (!empty($row['noi_khoi_hanh'])): ?>
                                                <li><i class="bi bi-pin-map-fill"></i><span>Điểm đón: <strong><?= e($row['noi_khoi_hanh']) ?></strong></span></li>
                                            <?php endif; ?>
                                        </ul>
                                    </div>
                                </div>

                                <div class="mb-pay">
                                    <div class="mb-pay-l">
                                        <span><i class="bi bi-wallet2 me-1"></i><strong><?= e($pt) ?></strong></span>
                                        <?php if ($da_tt_don): ?>
                                            <span class="mb-chip mb-chip-paid"><i class="bi bi-check-circle-fill"></i> Đã thanh toán</span>
                                            <?php if (!empty($row['thoi_gian_tt'])): ?>
                                                <small class="text-muted">lúc <?= e(date('H:i d/m/Y', strtotime((string)$row['thoi_gian_tt']))) ?></small>
                                            <?php endif; ?>
                                        <?php elseif ($pay_status === 'Hoàn tiền'): ?>
                                            <span class="mb-chip mb-chip-refund"><i class="bi bi-arrow-counterclockwise"></i> Hoàn tiền</span>
                                        <?php elseif ($pay_status === TT_TT_CHO_XAC_NHAN): ?>
                                            <span class="mb-chip mb-chip-wait"><i class="bi bi-bank"></i> <?= $muc === 'huy' ? 'Chờ đối chiếu tiền' : 'Chờ xác nhận thanh toán' ?></span>
                                        <?php elseif ($pay_status === TT_TT_KHONG_HOP_LE): ?>
                                            <span class="mb-chip mb-chip-invalid"><i class="bi bi-exclamation-triangle-fill"></i> Thanh toán không hợp lệ</span>
                                        <?php else: ?>
                                            <span class="mb-chip mb-chip-unpaid"><i class="bi bi-hourglass-split"></i> <?= e(nhan_thanh_toan($pay_status, (string)($row['trang_thai'] ?? ''))) ?></span>
                                        <?php endif; ?>
                                        <?php if (($duoc_tt || $ha['cho_xn']) && !empty($row['han_giu_cho'])): ?>
                                            <?= mb_giu_cho_html($row, 'tour') ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mb-total">Tổng tiền<strong><?= number_format((float)$row['tong_tien'], 0, ',', '.') ?> ₫</strong></div>
                                </div>

                                <div class="mb-actions">
                                    <?php if (($muc === 'cho' || $muc === 'tt')): ?>
                                        <?php if ($da_tt_don): ?>
                                            <span class="mb-note">Đã thanh toán, đang chờ xác nhận.<?php if ($mb_hotline !== ''): ?> Cần đổi hoặc hủy, vui lòng gọi <?= e($mb_hotline) ?>.<?php endif; ?></span>
<?php elseif ($ha['cho_xn']): ?>
<span class="mb-note">Bạn đã báo chuyển khoản. Nhân viên sẽ xác nhận khi nhận được tiền. Nếu không muốn đặt nữa, bạn vẫn hủy được: nếu đã chuyển tiền, chúng tôi sẽ đối chiếu và hoàn lại cho bạn.</span>
                                        <?php elseif ($vnpay_chua_san_sang): ?>
                                            <span class="mb-note">Cổng VNPay tạm thời chưa sẵn sàng, vui lòng liên hệ hotline để được hỗ trợ.</span>
                                        <?php elseif ($pt === 'Tiền mặt'): ?>
                                            <span class="mb-note">Thanh toán tiền mặt trực tiếp với nhân viên tư vấn.</span>
                                        <?php endif; ?>
                                    <?php elseif ($muc === 'duyet' && $vnpay_chua_san_sang): ?>
                                        <span class="mb-note">Cổng VNPay tạm thời chưa sẵn sàng, vui lòng liên hệ hotline để được hỗ trợ.</span>
                                    <?php elseif ($muc === 'huy'): ?>
                                        <span class="mb-note">
                                            Đơn đã hủy<?php if (!empty($row['ngay_huy'])): ?> lúc <?= e(date('H:i d/m/Y', strtotime((string)$row['ngay_huy']))) ?><?php endif; ?><?php if (!empty($row['ly_do_huy'])): ?>. Lý do: <?= e(mb_ly_do_huy_hien_thi($row['ly_do_huy'])) ?><?php endif; ?>.<?php if ($da_tt_don && empty($mb_yc['tour:' . $ma_don])): ?> Khoản đã thanh toán chưa được hoàn tự động<?= $mb_hotline !== '' ? ', vui lòng gọi ' . e($mb_hotline) . ' để được hoàn tiền' : '' ?>.<?php endif; ?>
                                        </span>
                                    <?php endif; ?>

                                    <?= mb_hoan_tien_html($row, $mb_yc['tour:' . $ma_don] ?? null) ?>
                                    <a href="my_bookings.php?don=<?= $ma_don ?>" class="mb-btn mb-btn-out"><i class="bi bi-file-earmark-text"></i> Xem chi tiết</a>

                                    <?php if ($nut_tt !== null): ?>
                                        <a href="<?= e($nut_tt[0]) ?>" class="mb-btn mb-btn-pri js-hanh-dong-tt"><i class="bi <?= e($nut_tt[2]) ?>"></i> <?= e($nut_tt[1]) ?></a>
                                    <?php endif; ?>

                                    <?php if ($ha['huy_duoc']): ?>
                                        <?php if ($sua_huy_duoc): ?><a href="edit_booking.php?id=<?= $ma_don ?>" class="mb-btn mb-btn-out js-hanh-dong-tt"><i class="bi bi-pencil-square"></i> Đổi số khách / ngày đi</a><?php endif; ?>
                                        <form method="POST" action="my_bookings.php" class="mb-form js-hanh-dong-tt">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="booking_id" value="<?= $ma_don ?>">
                                            <button type="submit" name="cancel_booking" class="mb-btn mb-btn-del"
                                                    onclick="return confirm(<?= mb_cau_xac_nhan_huy((string)$muc, (bool)$ha['cho_xn'], 'đơn tour', $ma_don) ?>);">
                                                <i class="bi bi-trash3"></i> <?= $muc === 'tt' ? 'Hủy yêu cầu' : 'Hủy đơn' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($muc === 'duyet' || (($muc === 'cho' || $muc === 'tt') && $da_tt_don)): ?>
                                        <a href="export_pdf.php?id=<?= $ma_don ?>" target="_blank" rel="noopener" class="mb-btn mb-btn-out"><i class="bi bi-file-earmark-pdf-fill"></i> Tải vé PDF</a>
                                    <?php endif; ?>

                                    <?php if ($muc === 'duyet'): ?>
                                        <a href="detail.php?id=<?= (int)$row['ma_tour'] ?>#review-section" class="mb-btn mb-btn-out"><i class="bi bi-star-fill text-warning"></i> Đánh giá</a>
                                    <?php endif; ?>

                                    <?php if ($muc === 'huy'): ?>
                                        <a href="detail.php?id=<?= (int)$row['ma_tour'] ?>" class="mb-btn mb-btn-out"><i class="bi bi-arrow-repeat"></i> Đặt lại tour này</a>
                                    <?php else: ?>
                                        <a href="detail.php?id=<?= (int)$row['ma_tour'] ?>" class="mb-btn mb-btn-out"><i class="bi bi-arrow-up-right-circle"></i> Xem tour</a>
                                    <?php endif; ?>
                                </div>

                            </article>
                        <?php endforeach; ?>

                        <?php
                        $mb_rong = [
                            'tt'    => ['bi-credit-card', 'Bạn không có yêu cầu nào đang chờ thanh toán.'],
                            'cho'   => ['bi-hourglass-split', 'Bạn không có đơn nào đang chờ xác nhận.'],
                            'duyet' => ['bi-patch-check', 'Chưa có đơn nào được xác nhận.'],
                            'huy'   => ['bi-x-circle', 'Bạn chưa hủy đơn nào.'],
                        ];
                        foreach ($mb_rong as $k => $m): ?>
                            <div class="mb-empty" data-tt="<?= $k ?>"<?= ($mb_chon === $k && $mb_dem[$k] === 0) ? '' : ' hidden' ?>>
                                <i class="bi <?= $m[0] ?>"></i>
                                <p><?= e($m[1]) ?></p>
                                <a href="index.php" class="mb-btn mb-btn-pri"><i class="bi bi-compass"></i> Khám phá tour</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="col-lg-4">
                    <aside class="mb-side" aria-label="Thống kê đơn">
                        <div class="mb-stat">
                            <h2><i class="bi bi-receipt-cutoff me-1"></i> Tổng quan đơn</h2>
                            <div class="mb-stat-row">
                                <span>Tổng số đơn</span>
                                <strong><?= $total_count ?></strong>
                            </div>
                            <div class="mb-stat-row is-total">
                                <span>Tổng giá trị <small class="text-muted">(không tính đơn hủy)</small></span>
                                <strong><?= number_format($tong_gia_tri, 0, ',', '.') ?> ₫</strong>
                            </div>
                            <div class="mb-stat-row is-paid">
                                <span>Đã thanh toán</span>
                                <strong><?= number_format($da_thanh_toan, 0, ',', '.') ?> ₫</strong>
                            </div>
                            <div class="mb-stat-row">
                                <span>Chưa thanh toán</span>
                                <strong><?= number_format($chua_thanh_toan, 0, ',', '.') ?> ₫</strong>
                            </div>
                            <?php if ($da_hoan_tien > 0): ?>
                                <div class="mb-stat-row">
                                    <span>Hoàn tiền</span>
                                    <strong><?= number_format($da_hoan_tien, 0, ',', '.') ?> ₫</strong>
                                </div>
                            <?php endif; ?>
                            <a href="index.php" class="mb-stat-link"><i class="bi bi-compass"></i> Khám phá thêm tour</a>
                        </div>
                    </aside>
                </div>

            </div>

        <?php else: ?>

            <div class="cart-empty-wrapper">
                <div class="empty-icon-circle">
                    <i class="bi bi-bag-x"></i>
                </div>
                <h3>Giỏ hàng của bạn đang trống</h3>
                <p>Bạn chưa có chuyến đi nào được đặt. Hãy khám phá vẻ đẹp miệt vườn sông nước miền Tây và chọn cho mình kỳ nghỉ lý tưởng ngay hôm nay!</p>
                
                <a href="index.php" class="mb-btn mb-btn-pri px-5" style="min-height:48px;">
                    <i class="bi bi-compass me-2"></i> Khám phá Tour ngay
                </a>

                <div class="empty-popular-tags">
                    <span class="text-muted small me-2"><i class="bi bi-fire text-danger"></i> Gợi ý yêu thích:</span>
                    <a href="index.php?search=Cần+Thơ" class="popular-tag">Chợ nổi Cái Răng</a>
                    <a href="index.php?search=Bến+Tre" class="popular-tag">Miệt vườn Bến Tre</a>
                    <a href="index.php?search=An+Giang" class="popular-tag">Rừng Tràm Trà Sư</a>
                    <a href="index.php?search=Phú+Quốc" class="popular-tag">Đảo Ngọc Kiên Giang</a>
                </div>
            </div>

        <?php endif; ?>

    </main>

    <?php include VIEW_PATH . '/layouts/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/giu-cho.js" defer></script>

    <script>
        // Đổi mục trạng thái ngay trên trang (không tải lại). Không có JS thì liên kết ?tt=... vẫn lọc phía máy chủ.
        (function () {
            var tabs = document.querySelectorAll('.mb-tab');
            var cards = document.querySelectorAll('.mb-card');
            var rong = document.querySelectorAll('.mb-empty');
            if (!tabs.length) { return; }

            function chon(tt) {
                var n = 0;
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-tt') === tt;
                    t.classList.toggle('active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                });
                cards.forEach(function (c) {
                    var ok = tt === 'all' || c.getAttribute('data-tt') === tt;
                    c.hidden = !ok;
                    if (ok) { n++; }
                });
                rong.forEach(function (r) {
                    r.hidden = !(n === 0 && r.getAttribute('data-tt') === tt);
                });
            }

            tabs.forEach(function (t) {
                t.addEventListener('click', function (ev) {
                    ev.preventDefault();
                    var tt = t.getAttribute('data-tt');
                    chon(tt);
                    if (window.history && history.replaceState) {
                        history.replaceState(null, '', tt === 'all' ? 'my_bookings.php' : 'my_bookings.php?tt=' + tt);
                    }
                    if (t.scrollIntoView) { t.scrollIntoView({ inline: 'center', block: 'nearest' }); }
                });
            });
        })();
    </script>
</body>
</html>
