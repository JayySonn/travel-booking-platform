<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= news_e($page_title) ?></title>
    <meta name="description" content="<?= news_e($meta_desc) ?>">
    <?php if ($noindex): ?><meta name="robots" content="noindex, follow"><?php endif; ?>
    <link rel="canonical" href="<?= news_e($canonical) ?>">

    <meta property="og:site_name" content="Miền Tây Travel">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:type" content="<?= news_e($og_type) ?>">
    <meta property="og:title" content="<?= news_e($page_title) ?>">
    <meta property="og:description" content="<?= news_e($meta_desc) ?>">
    <meta property="og:url" content="<?= news_e($canonical) ?>">
    <?php if (!empty($og_image)): ?>
    <meta property="og:image" content="<?= news_e(news_og_url($og_image)) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <?php else: ?>
    <meta name="twitter:card" content="summary">
    <?php endif; ?>

    <?php if ($is_detail && $article): ?>
    <?php
        // Dữ liệu cấu trúc NewsArticle chỉ gồm trường có thật trong database (không bịa tác giả/đánh giá)
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => mb_substr($article['tieu_de'], 0, 110, 'UTF-8'),
            'datePublished' => date('c', strtotime($article['ngay_dang'] ?: 'now')),
            'mainEntityOfPage' => $canonical,
            'publisher' => ['@type' => 'Organization', 'name' => 'Miền Tây Travel'],
        ];
        if (!empty($og_image)) { $ld['image'] = [news_og_url($og_image)]; }
        if ($meta_desc !== '') { $ld['description'] = $meta_desc; }
    ?>
    <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
    <?php endif; ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Lexend:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        /* ═══════════════════════════════════════════════════════════════════
           NEWS PAGE ADVANCED STYLING (Scope: .news-page-wrapper)
           ═══════════════════════════════════════════════════════════════════ */
        .news-page-wrapper {
            background-color: var(--bg-main, #F8FAFC);
            min-height: 80vh;
            color: var(--text-body, #475569);
            overflow-x: clip;
        }

        /* ── HERO BANNER ── */
        .news-hero-section {
            position: relative;
            background: linear-gradient(135deg, #001B34 0%, #1a3c6e 50%, #004071 100%);
            padding: 70px 0 65px;
            overflow: hidden;
            color: #FFFFFF;
        }

        /* Lớp nền hoa văn / ánh sáng nước tinh tế */
        .news-hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 600px;
            height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(2, 132, 199, 0.25) 0%, rgba(0, 40, 77, 0) 70%);
            pointer-events: none;
            filter: blur(40px);
        }

        .news-hero-section::after {
            content: '';
            position: absolute;
            bottom: -30%;
            left: -10%;
            width: 450px;
            height: 450px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(255, 134, 46, 0.15) 0%, rgba(0, 40, 77, 0) 70%);
            pointer-events: none;
            filter: blur(35px);
        }

        .news-hero-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 16px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            font-size: 0.82rem;
            font-weight: 600;
            color: #FED7AA;
            backdrop-filter: blur(8px);
            margin-bottom: 18px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .news-hero-title {
            font-family: 'Lexend', sans-serif;
            font-size: 2.5rem;
            font-weight: 800;
            line-height: 1.25;
            color: #FFFFFF;
            margin-bottom: 16px;
        }

        .news-hero-title span {
            color: #FF6B00;
        }

        .news-hero-desc {
            font-size: 1.05rem;
            color: rgba(255, 255, 255, 0.85);
            max-width: 640px;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        /* ── FEATURED NEWS CARD IN HERO ── */
        .hero-featured-card {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 20px;
            overflow: hidden;
            backdrop-filter: blur(12px);
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease, border-color 0.3s ease;
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 16px 40px rgba(0, 0, 0, 0.25);
        }

        .hero-featured-card:hover {
            transform: translateY(-5px);
            border-color: rgba(255, 134, 46, 0.6);
            box-shadow: 0 22px 50px rgba(0, 0, 0, 0.35);
            color: inherit;
        }

        .hero-featured-img-wrap {
            position: relative;
            height: 230px;
            overflow: hidden;
        }

        .hero-featured-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .hero-featured-card:hover .hero-featured-img {
            transform: scale(1.06);
        }

        .hero-featured-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            background: #FF6B00;
            color: #FFFFFF;
            font-size: 0.75rem;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 10px rgba(255, 134, 46, 0.4);
            z-index: 2;
        }

        .hero-featured-content {
            padding: 20px 24px;
            background: linear-gradient(180deg, rgba(0, 40, 77, 0.85) 0%, rgba(0, 27, 52, 0.95) 100%);
        }

        .hero-featured-meta {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 0.8rem;
            color: rgba(255, 255, 255, 0.65);
            margin-bottom: 10px;
        }

        .hero-featured-meta i {
            color: #FF6B00;
        }

        .hero-featured-title {
            font-family: 'Lexend', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1.4;
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            transition: color 0.2s ease;
        }

        .hero-featured-card:hover .hero-featured-title {
            color: #FED7AA;
        }

        .hero-featured-desc {
            font-size: 0.88rem;
            color: rgba(255, 255, 255, 0.75);
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin-bottom: 14px;
        }

        .hero-featured-link {
            font-size: 0.85rem;
            font-weight: 600;
            color: #38BDF8;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: gap 0.2s ease, color 0.2s ease;
        }

        .hero-featured-card:hover .hero-featured-link {
            gap: 10px;
            color: #FF6B00;
        }

        /* ── SEARCH & FILTER CONTROLS BAR ── */
        .news-controls-bar {
            background: #FFFFFF;
            border-radius: 18px;
            padding: 16px 22px;
            box-shadow: 0 10px 30px rgba(0, 40, 77, 0.06);
            border: 1px solid #E2E8F0;
            margin-top: -35px;
            position: relative;
            z-index: 10;
        }

        .news-search-form {
            position: relative;
            width: 100%;
        }

        .news-search-input {
            width: 100%;
            height: 48px;
            padding: 10px 48px 10px 42px;
            border-radius: 50px;
            border: 1.5px solid #E2E8F0;
            background: #F8FAFC;
            font-size: 0.92rem;
            color: var(--text-heading, #0F172A);
            transition: all 0.25s ease;
        }

        .news-search-input:focus {
            outline: none;
            border-color: #00558F;
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(0, 85, 143, 0.12);
        }

        .news-search-icon {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
            font-size: 1.05rem;
            pointer-events: none;
        }

        .news-search-submit {
            position: absolute;
            right: 5px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: #00558F;
            color: #FFFFFF;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .news-search-submit:hover {
            background: #003F6B;
            transform: translateY(-50%) scale(1.05);
        }

        /* Filter Chips */
        .news-chips-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .news-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            background: #F1F5F9;
            color: #475569;
            border: 1px solid transparent;
            transition: all 0.22s ease;
            white-space: nowrap;
        }

        .news-chip .chip-count {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 50px;
            font-size: 0.72rem;
            background: rgba(0, 0, 0, 0.06);
            color: inherit;
        }

        .news-chip:hover {
            background: #E2E8F0;
            color: #00558F;
            transform: translateY(-1px);
        }

        .news-chip.active {
            background: #00558F;
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(0, 85, 143, 0.25);
            border-color: #00558F;
        }

        .news-chip.active .chip-count {
            background: rgba(255, 255, 255, 0.25);
            color: #FFFFFF;
        }

        /* ── SECTION HEADER & STATS ── */
        .news-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 40px;
            margin-bottom: 25px;
        }

        .news-section-title {
            font-family: 'Lexend', sans-serif;
            font-size: 1.45rem;
            font-weight: 700;
            color: #1a3c6e;
            margin-bottom: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .news-section-title i {
            color: #FF6B00;
        }

        .news-count-badge {
            font-size: 0.85rem;
            color: #64748B;
            background: #FFFFFF;
            padding: 6px 14px;
            border-radius: 50px;
            border: 1px solid #E2E8F0;
            font-weight: 500;
        }

        /* ── NEWS CARD (LƯỚI 3 CỘT CAO CẤP) ── */
        .news-grid-card {
            background: #FFFFFF;
            border-radius: 18px;
            border: 1px solid #E8EEF5;
            overflow: hidden;
            height: 100%;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease, border-color 0.3s ease;
            box-shadow: 0 4px 14px rgba(0, 40, 77, 0.04);
            position: relative;
        }

        .news-grid-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 18px 36px rgba(0, 40, 77, 0.1);
            border-color: #CBD5E1;
        }

        .news-card-img-box {
            position: relative;
            width: 100%;
            height: 210px;
            overflow: hidden;
            background: #E2E8F0;
        }

        .news-card-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            display: block;
        }

        .news-grid-card:hover .news-card-img {
            transform: scale(1.08);
        }

        /* Overlay nhẹ trên ảnh */
        .news-card-img-box::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(0,0,0,0) 60%, rgba(0,0,0,0.3) 100%);
            pointer-events: none;
        }

        /* Badge danh mục */
        .news-card-cat-badge {
            position: absolute;
            top: 14px;
            left: 14px;
            background: #00558F;
            color: #FFFFFF;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 5px 12px;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            z-index: 2;
            box-shadow: 0 4px 10px rgba(0, 40, 77, 0.3);
            backdrop-filter: blur(4px);
        }

        .news-card-cat-badge.cat-cam-nang { background: #00558F; }
        .news-card-cat-badge.cat-kinh-nghiem { background: #0284C7; }
        .news-card-cat-badge.cat-le-hoi { background: #e55e00; }
        .news-card-cat-badge.cat-am-thuc { background: #059669; }

        /* Nút icon chia sẻ hoặc đọc nhanh trên ảnh */
        .news-card-source-tag {
            position: absolute;
            bottom: 12px;
            right: 12px;
            background: rgba(0, 0, 0, 0.65);
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.68rem;
            font-weight: 600;
            padding: 3px 8px;
            border-radius: 6px;
            z-index: 2;
            backdrop-filter: blur(4px);
        }

        .news-card-body {
            padding: 22px 22px 18px;
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }

        .news-card-meta {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 0.8rem;
            color: #94A3B8;
            margin-bottom: 10px;
        }

        .news-card-meta span {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .news-card-title {
            font-family: 'Lexend', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a3c6e;
            line-height: 1.45;
            margin-bottom: 10px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .news-card-title:hover {
            color: #FF6B00;
        }

        .news-card-desc {
            font-size: 0.88rem;
            color: #64748B;
            line-height: 1.6;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex-grow: 1;
        }

        .news-card-footer {
            border-top: 1px solid #F1F5F9;
            padding-top: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .news-btn-read {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.85rem;
            font-weight: 700;
            color: #00558F;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .news-btn-read i {
            transition: transform 0.2s ease;
        }

        .news-grid-card:hover .news-btn-read {
            color: #FF6B00;
        }

        .news-grid-card:hover .news-btn-read i {
            transform: translateX(4px);
        }

        .news-source-label {
            font-size: 0.76rem;
            color: #94A3B8;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        /* ── PAGINATION (PHÂN TRANG CHUYÊN NGHIỆP) ── */
        .news-pagination-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 50px;
            margin-bottom: 40px;
            flex-wrap: wrap;
        }

        .news-page-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 44px;
            height: 44px;
            padding: 0 14px;
            border-radius: 12px;
            background: #FFFFFF;
            border: 1.5px solid #E2E8F0;
            color: #475569;
            font-size: 0.92rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
        }

        .news-page-btn:hover:not(.disabled) {
            background: #00558F;
            color: #FFFFFF;
            border-color: #00558F;
            transform: translateY(-2px);
            box-shadow: 0 6px 14px rgba(0, 85, 143, 0.2);
        }

        .news-page-btn.active {
            background: #FF6B00;
            color: #FFFFFF;
            border-color: #FF6B00;
            box-shadow: 0 6px 14px rgba(255, 134, 46, 0.3);
            pointer-events: none;
        }

        .news-page-btn.disabled {
            opacity: 0.45;
            cursor: not-allowed;
            pointer-events: none;
            background: #F1F5F9;
        }

        /* ── EMPTY STATE (TRẠNG THÁI RỖNG) ── */
        .news-empty-state {
            background: #FFFFFF;
            border-radius: 20px;
            border: 1.5px dashed #CBD5E1;
            padding: 60px 30px;
            text-align: center;
            margin: 30px 0;
        }

        .news-empty-icon {
            width: 80px;
            height: 80px;
            background: #F1F5F9;
            color: #94A3B8;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 2.2rem;
            margin-bottom: 20px;
        }

        .news-empty-title {
            font-family: 'Lexend', sans-serif;
            font-size: 1.3rem;
            font-weight: 700;
            color: #1a3c6e;
            margin-bottom: 8px;
        }

        .news-empty-desc {
            font-size: 0.95rem;
            color: #64748B;
            max-width: 450px;
            margin: 0 auto 20px;
        }

        .news-btn-reset {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 50px;
            background: #00558F;
            color: #FFFFFF;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .news-btn-reset:hover {
            background: #003F6B;
            color: #FFFFFF;
            transform: translateY(-2px);
        }

        /* ── NEWSLETTER SUBSCRIPTION BOX TRONG TRANG TIN ── */
        .news-subscribe-card {
            background: linear-gradient(135deg, #1a3c6e 0%, #00558F 100%);
            border-radius: 22px;
            padding: 40px 35px;
            color: #FFFFFF;
            margin: 60px 0 20px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 16px 40px rgba(0, 40, 77, 0.12);
        }

        .news-subscribe-card::after {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            background: rgba(255, 134, 46, 0.18);
            pointer-events: none;
        }

        /* ── ANIMATIONS ── */
        .news-fade-in {
            opacity: 0;
            transform: translateY(22px);
            transition: opacity 0.6s cubic-bezier(0.16, 1, 0.3, 1), transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .news-fade-in.is-visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Stagger card delays */
        .news-delay-1 { transition-delay: 0.08s; }
        .news-delay-2 { transition-delay: 0.16s; }
        .news-delay-3 { transition-delay: 0.24s; }
        .news-delay-4 { transition-delay: 0.32s; }
        .news-delay-5 { transition-delay: 0.40s; }
        .news-delay-6 { transition-delay: 0.48s; }

        @media (prefers-reduced-motion: reduce) {
            .news-fade-in {
                opacity: 1 !important;
                transform: none !important;
                transition: none !important;
            }
            .news-grid-card, .hero-featured-card, .news-card-img, .hero-featured-img {
                transition: none !important;
                transform: none !important;
            }
        }

        /* Focus accessibility */
        .news-search-input:focus-visible,
        .news-chip:focus-visible,
        .news-page-btn:focus-visible,
        .news-card-title:focus-visible,
        .news-btn-read:focus-visible {
            outline: 2px solid #FF6B00;
            outline-offset: 2px;
        }

        @media (max-width: 991.98px) {
            .news-hero-section {
                padding: 50px 0 60px;
            }
            .news-hero-title {
                font-size: 2rem;
            }
            .news-controls-bar {
                margin-top: -25px;
            }
        }

        @media (max-width: 767.98px) {
            .news-hero-title {
                font-size: 1.7rem;
            }
            .news-card-img-box {
                height: 190px;
            }
            .news-controls-bar {
                padding: 14px 16px;
            }
            .news-chips-wrap {
                overflow-x: auto;
                flex-wrap: nowrap;
                padding-bottom: 6px;
                -webkit-overflow-scrolling: touch;
            }
        }

        /* ═══════════════════════════════════════════════════════════════════
           BỔ SUNG: HERO ẢNH NỀN, BÀI NỔI BẬT, VIDEO KHÁM PHÁ, CHI TIẾT BÀI VIẾT
           ═══════════════════════════════════════════════════════════════════ */
        .news-hero-bg {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0.7;
            /* Phía trái (có chữ) giữ lớp phủ đậm hơn để đọc rõ, phía phải ảnh hiện rõ */
            -webkit-mask-image: linear-gradient(100deg, rgba(0, 0, 0, 0.4) 0%, rgba(0, 0, 0, 0.75) 55%, #000 100%);
            mask-image: linear-gradient(100deg, rgba(0, 0, 0, 0.4) 0%, rgba(0, 0, 0, 0.75) 55%, #000 100%);
            pointer-events: none;
        }
        .news-hero-section > .container { position: relative; z-index: 2; }

        .news-hero-search { max-width: 560px; margin-bottom: 22px; }
        .news-hero-search .news-search-input { background: #FFFFFF; border-color: transparent; height: 54px; }

        /* Link bỏ qua để điều hướng bàn phím */
        .news-skip-link {
            position: absolute; left: -9999px; top: 8px; z-index: 2000;
            background: #FFFFFF; color: #1a3c6e; padding: 8px 14px; border-radius: 8px; font-weight: 600;
        }
        .news-skip-link:focus { left: 12px; }

        /* ── BÀI NỔI BẬT ── */
        .news-featured-section { margin-top: 44px; }
        .news-featured-main, .news-featured-side {
            position: relative; display: block; overflow: hidden; border-radius: 20px;
            background: #0F172A; color: #FFFFFF; text-decoration: none; height: 100%;
            box-shadow: 0 10px 28px rgba(0, 40, 77, 0.12);
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.3s ease;
        }
        .news-featured-main { min-height: 430px; }
        .news-featured-side { min-height: 205px; }
        .news-featured-main:hover, .news-featured-side:hover { transform: translateY(-5px); box-shadow: 0 18px 40px rgba(0, 40, 77, 0.2); color: #FFFFFF; }
        .news-featured-img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform 0.7s cubic-bezier(0.16, 1, 0.3, 1); }
        .news-featured-main:hover .news-featured-img, .news-featured-side:hover .news-featured-img { transform: scale(1.06); }
        .news-featured-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,20,40,0) 30%, rgba(0,20,40,0.88) 100%); }
        .news-featured-body { position: absolute; left: 0; right: 0; bottom: 0; padding: 24px 26px; z-index: 2; }
        .news-featured-side .news-featured-body { padding: 16px 18px; }
        .news-featured-tag {
            position: absolute; top: 16px; left: 16px; z-index: 3; display: inline-flex; align-items: center; gap: 6px;
            background: #FF6B00; color: #FFFFFF; font-size: 0.74rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 0.5px; padding: 5px 12px; border-radius: 50px;
        }
        .news-featured-title { font-family: 'Lexend', sans-serif; font-weight: 700; line-height: 1.35; margin: 6px 0 8px; color: #FFFFFF !important; text-shadow: 0 2px 8px rgba(0, 0, 0, 0.45); }
        .news-featured-meta, .news-featured-desc { text-shadow: 0 1px 4px rgba(0, 0, 0, 0.5); }
        .news-featured-main .news-featured-title { font-size: 1.65rem; }
        .news-featured-side .news-featured-title { font-size: 1.02rem; margin-bottom: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .news-featured-desc { font-size: 0.92rem; color: rgba(255,255,255,0.82); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin: 0; }
        .news-featured-meta { font-size: 0.78rem; color: rgba(255,255,255,0.75); display: flex; gap: 12px; flex-wrap: wrap; }

        /* Nhãn Video trên card */
        .news-card-video-tag {
            position: absolute; bottom: 12px; left: 12px; z-index: 2; background: rgba(220, 38, 38, 0.92); color: #FFFFFF;
            font-size: 0.7rem; font-weight: 700; padding: 3px 9px; border-radius: 6px; display: inline-flex; align-items: center; gap: 4px;
        }

        /* ── VIDEO KHÁM PHÁ ── */
        .news-video-band {
            background: linear-gradient(135deg, #001B34 0%, #1a3c6e 60%, #00406F 100%);
            padding: 64px 0 70px; margin-top: 56px; color: #FFFFFF; position: relative; overflow: hidden;
        }
        .news-video-band .news-section-title { color: #FFFFFF; }
        .news-video-band .news-video-sub { color: rgba(255,255,255,0.72); max-width: 620px; }
        .news-video-card {
            display: block; width: 100%; text-align: left; padding: 0; border: 0; background: transparent; color: inherit; cursor: pointer;
            border-radius: 18px; overflow: hidden; text-decoration: none; height: 100%;
        }
        .news-video-thumb { position: relative; aspect-ratio: 16 / 9; overflow: hidden; border-radius: 18px; background: #0B2540; }
        .news-video-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1), filter 0.3s ease; }
        .news-video-card:hover .news-video-thumb img { transform: scale(1.06); filter: brightness(0.85); }
        .news-play-btn {
            position: absolute; top: 50%; left: 50%; width: 66px; height: 66px; margin: -33px 0 0 -33px; border-radius: 50%;
            background: #FF6B00; color: #FFFFFF; display: flex; align-items: center; justify-content: center; font-size: 1.9rem;
            box-shadow: 0 8px 22px rgba(0,0,0,0.35); transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), background 0.2s ease;
        }
        .news-play-btn i { margin-left: 4px; }
        .news-play-btn::after { content: ''; position: absolute; inset: -8px; border-radius: 50%; border: 2px solid rgba(255,134,46,0.55); opacity: 0; transform: scale(0.85); transition: opacity 0.25s ease, transform 0.25s ease; }
        .news-video-card:hover .news-play-btn { transform: scale(1.1); background: #e55e00; }
        .news-video-card:hover .news-play-btn::after { opacity: 1; transform: scale(1); }
        .news-video-card:focus-visible { outline: 3px solid #FF6B00; outline-offset: 4px; }
        .news-video-info { padding: 14px 4px 0; }
        .news-video-title { font-family: 'Lexend', sans-serif; font-size: 1.02rem; font-weight: 600; color: #FFFFFF; line-height: 1.4; margin: 0 0 6px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .news-video-desc { font-size: 0.85rem; color: rgba(255,255,255,0.68); margin: 0; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .news-video-empty { border: 1.5px dashed rgba(255,255,255,0.28); border-radius: 18px; padding: 38px 24px; text-align: center; color: rgba(255,255,255,0.8); }
        .news-video-empty i { font-size: 2.2rem; color: #FF6B00; display: block; margin-bottom: 10px; }
        .news-video-modal .modal-content { background: #000000; border: 0; border-radius: 16px; overflow: hidden; }
        .news-video-modal .modal-header { background: #0F172A; border: 0; color: #FFFFFF; }
        .news-video-modal .modal-footer { background: #0F172A; border: 0; }
        .news-video-modal .btn-close { filter: invert(1); }
        .news-video-frame iframe { width: 100%; height: 100%; border: 0; }

        /* ── CHI TIẾT BÀI VIẾT ── */
        .news-breadcrumb { padding: 22px 0 8px; font-size: 0.86rem; }
        .news-breadcrumb .breadcrumb { margin: 0; flex-wrap: wrap; }
        .news-breadcrumb a { color: #00558F; text-decoration: none; }
        .news-breadcrumb a:hover { color: #FF6B00; text-decoration: underline; }
        .news-article { background: #FFFFFF; border: 1px solid #E8EEF5; border-radius: 22px; padding: 34px 38px; box-shadow: 0 6px 20px rgba(0,40,77,0.05); }
        .news-article-title { font-family: 'Lexend', sans-serif; font-size: 2.1rem; font-weight: 800; color: #1a3c6e; line-height: 1.3; margin: 12px 0 14px; overflow-wrap: anywhere; }
        .news-article-meta { display: flex; flex-wrap: wrap; gap: 16px; color: #64748B; font-size: 0.88rem; margin-bottom: 22px; }
        .news-article-meta i { color: #FF6B00; margin-right: 5px; }
        .news-article-cover { width: 100%; max-height: 460px; object-fit: cover; border-radius: 16px; margin-bottom: 26px; background: #E2E8F0; }
        .news-article-lead { font-size: 1.1rem; line-height: 1.75; color: #1E293B; font-weight: 500; margin-bottom: 20px; overflow-wrap: anywhere; }
        .news-article-content { font-size: 1.04rem; line-height: 1.85; color: #334155; overflow-wrap: anywhere; }
        .news-article-content p { margin-bottom: 1.1rem; }
        .news-article-content h2 { font-family: 'Lexend', sans-serif; font-size: 1.45rem; font-weight: 700; color: #1a3c6e; margin: 2rem 0 .9rem; line-height: 1.35; }
        .news-article-content h3 { font-size: 1.15rem; font-weight: 700; color: #1a3c6e; margin: 1.5rem 0 .7rem; }
        .news-article-content ul { padding-left: 1.3rem; margin-bottom: 1.1rem; }
        .news-article-content li { margin-bottom: .4rem; }
        .news-article-content strong { color: #1E293B; }
        .news-figure { margin: 1.4rem 0 1.6rem; text-align: center; }
        .news-figure img { max-width: 100%; height: auto; max-height: 520px; border-radius: 12px; background: #E2E8F0; }
        .news-figure figcaption { font-size: .88rem; color: #6c757d; font-style: italic; margin-top: .55rem; }
        .news-article-source { background: #F0F7FF; border-left: 4px solid #00558F; border-radius: 10px; padding: 14px 18px; margin: 24px 0; font-size: 0.92rem; color: #334155; }
        .news-article-video { margin: 26px 0; }
        .news-article-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; border-top: 1px solid #F1F5F9; padding-top: 20px; margin-top: 26px; }
        .news-share-btn {
            display: inline-flex; align-items: center; gap: 8px; padding: 9px 18px; border-radius: 50px; border: 1.5px solid #CBD5E1;
            background: #FFFFFF; color: #1a3c6e; font-size: 0.88rem; font-weight: 600; text-decoration: none; cursor: pointer; transition: all 0.2s ease;
        }
        .news-share-btn:hover { background: #00558F; border-color: #00558F; color: #FFFFFF; transform: translateY(-2px); }
        .news-share-btn:focus-visible { outline: 2px solid #FF6B00; outline-offset: 2px; }
        .news-side-card { background: #FFFFFF; border: 1px solid #E8EEF5; border-radius: 18px; padding: 20px; }
        .news-side-title { font-family: 'Lexend', sans-serif; font-size: 1.05rem; font-weight: 700; color: #1a3c6e; margin-bottom: 14px; }
        .news-related-item { display: flex; gap: 12px; text-decoration: none; color: inherit; padding: 10px 0; border-bottom: 1px solid #F1F5F9; }
        .news-related-item:last-child { border-bottom: 0; }
        .news-related-item img { width: 88px; height: 64px; object-fit: cover; border-radius: 10px; flex-shrink: 0; background: #E2E8F0; }
        .news-related-item span { font-size: 0.9rem; font-weight: 600; color: #1a3c6e; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .news-related-item:hover span { color: #FF6B00; }
        .news-error-state { background: #FEF2F2; border: 1px solid #FECACA; color: #991B1B; border-radius: 14px; padding: 16px 20px; margin: 28px 0 0; }
        .news-skeleton { background: linear-gradient(90deg, #E2E8F0 25%, #F1F5F9 37%, #E2E8F0 63%); background-size: 400% 100%; animation: newsSkeleton 1.4s ease infinite; }
        @keyframes newsSkeleton { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }
        .news-video-thumb.news-skeleton img { opacity: 0; }

        @media (max-width: 991.98px) {
            .news-featured-main { min-height: 340px; }
            .news-featured-main .news-featured-title { font-size: 1.35rem; }
            .news-article { padding: 24px 20px; }
            .news-article-title { font-size: 1.6rem; }
        }
        @media (max-width: 575.98px) {
            .news-play-btn { width: 54px; height: 54px; margin: -27px 0 0 -27px; font-size: 1.5rem; }
            .news-video-band { padding: 44px 0 48px; }
            .news-article-title { font-size: 1.4rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .news-featured-main, .news-featured-side, .news-featured-img, .news-video-thumb img, .news-play-btn, .news-share-btn { transition: none !important; transform: none !important; }
            .news-skeleton { animation: none; }
        }
    </style>
</head>
<body>
    <a class="news-skip-link" href="#newsMain">Bỏ qua điều hướng, tới nội dung chính</a>

    <?php include VIEW_PATH . '/layouts/navbar.php'; ?>

    <main class="news-page-wrapper" id="newsMain">

<?php if ($is_detail): ?>
<?php /* ═══════════════════════ CHẾ ĐỘ CHI TIẾT BÀI VIẾT ═══════════════════════ */ ?>
        <div class="container">
            <nav class="news-breadcrumb" aria-label="Breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
                    <li class="breadcrumb-item"><a href="news.php">Kinh nghiệm du lịch</a></li>
                    <li class="breadcrumb-item active" aria-current="page"><?= $article ? news_e(mb_strimwidth($article['tieu_de'], 0, 60, '…', 'UTF-8')) : 'Không tìm thấy' ?></li>
                </ol>
            </nav>

<?php if ($load_error): ?>
            <div class="news-error-state" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>Hệ thống đang gặp sự cố khi tải bài viết. Vui lòng thử lại sau ít phút.
            </div>
<?php elseif (!$article): ?>
            <div class="news-empty-state my-4">
                <div class="news-empty-icon"><i class="bi bi-journal-x"></i></div>
                <h1 class="news-empty-title">Không tìm thấy bài viết</h1>
                <p class="news-empty-desc">Bài viết bạn tìm không tồn tại hoặc đã được gỡ khỏi hệ thống.</p>
                <a href="news.php" class="news-btn-reset"><i class="bi bi-arrow-left"></i> Quay lại tin tức</a>
            </div>
<?php else:
    $a_img = news_safe_url($article['anh_dai_dien'] ?? '');
    $a_src = news_safe_url($article['duong_dan_nguon'] ?? '');
    $a_host = news_source_host($article['duong_dan_nguon'] ?? '');
    $a_content = news_render_content($article['noi_dung'] ?? '');
?>
            <div class="row g-4 pb-5">
                <div class="col-lg-8">
                    <article class="news-article">
                        <?php if (!empty($article['chuyen_muc'])): ?>
                            <a href="news.php?category=<?= urlencode($article['chuyen_muc']) ?>" class="badge rounded-pill text-decoration-none" style="background:#00558F;font-size:0.78rem;"><?= news_e($article['chuyen_muc']) ?></a>
                        <?php endif; ?>
                        <h1 class="news-article-title"><?= news_e($article['tieu_de']) ?></h1>
                        <div class="news-article-meta">
                            <?php if (!empty($article['ngay_dang'])): ?>
                                <span><i class="bi bi-calendar3"></i><time datetime="<?= news_e($article['ngay_dang']) ?>"><?= news_e(date('d/m/Y', strtotime($article['ngay_dang']))) ?></time></span>
                            <?php endif; ?>
                            <?php if ($a_host !== ''): ?>
                                <span><i class="bi bi-link-45deg"></i>Nguồn: <?= news_e($a_host) ?></span>
                            <?php endif; ?>
                        </div>

                        <?php if ($a_img !== ''): ?>
                            <img src="<?= news_e($a_img) ?>" alt="<?= news_e($article['tieu_de']) ?>" class="news-article-cover" fetchpriority="high"
                                 onerror="this.onerror=null; this.src='<?= news_e($news_fallback_img) ?>';">
                        <?php endif; ?>

                        <?php if (!empty($article['mo_ta'])): ?>
                            <p class="news-article-lead"><?= nl2br(news_e($article['mo_ta']), false) ?></p>
                        <?php endif; ?>

                        <?php if ($a_content !== ''): ?>
                            <div class="news-article-content"><?= $a_content ?></div>
                        <?php endif; ?>

                        <?php if ($article_video_id !== null): ?>
                            <div class="news-article-video">
                                <h2 class="h5 fw-bold text-navy mb-3"><i class="bi bi-play-circle-fill text-danger me-2"></i>Video liên quan</h2>
                                <a href="https://www.youtube.com/watch?v=<?= news_e($article_video_id) ?>" target="_blank" rel="noopener noreferrer"
                                   class="news-video-card js-video-play" data-video-id="<?= news_e($article_video_id) ?>" data-video-title="<?= news_e($article['tieu_de']) ?>">
                                    <span class="news-video-thumb news-skeleton">
                                        <img src="https://i.ytimg.com/vi/<?= news_e($article_video_id) ?>/hqdefault.jpg" alt="Ảnh xem trước video: <?= news_e($article['tieu_de']) ?>" loading="lazy"
                                             onload="this.parentNode.classList.remove('news-skeleton')" onerror="this.style.display='none';this.parentNode.classList.remove('news-skeleton')">
                                        <span class="news-play-btn" aria-hidden="true"><i class="bi bi-play-fill"></i></span>
                                    </span>
                                    <span class="visually-hidden">Phát video</span>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($a_src !== '' && $a_content !== ''): ?>
                            <p class="small text-muted mt-4 mb-0"><i class="bi bi-journal-text me-1"></i>Nguồn tham khảo: <a href="<?= news_e($a_src) ?>" target="_blank" rel="noopener noreferrer nofollow"><?= news_e($a_host) ?></a></p>
                        <?php elseif ($a_src !== ''): ?>
                            <div class="news-article-source">
                                <i class="bi bi-info-circle-fill text-primary me-2"></i>
                                Nội dung đầy đủ của bài viết được đăng tải tại <strong><?= news_e($a_host) ?></strong>.
                                <a href="<?= news_e($a_src) ?>" target="_blank" rel="noopener noreferrer nofollow" class="fw-bold ms-1">Đọc bài gốc <i class="bi bi-box-arrow-up-right"></i></a>
                            </div>
                        <?php endif; ?>

                        <div class="news-article-actions">
                            <a href="news.php" class="news-share-btn"><i class="bi bi-arrow-left"></i> Quay lại tin tức</a>
                            <button type="button" class="news-share-btn" id="btnShareArticle"
                                    data-title="<?= news_e($article['tieu_de']) ?>" data-url="<?= news_e($canonical) ?>" data-text="<?= news_e($meta_desc) ?>">
                                <i class="bi bi-share"></i> <span>Chia sẻ</span>
                            </button>
                            <a class="news-share-btn" target="_blank" rel="noopener noreferrer"
                               href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($canonical) ?>"><i class="bi bi-facebook"></i> Facebook</a>
                            <span class="small text-muted" id="shareStatus" role="status" aria-live="polite"></span>
                        </div>
                    </article>
                </div>

                <aside class="col-lg-4">
                    <div class="news-side-card mb-4">
                        <div class="news-side-title"><i class="bi bi-newspaper text-warning me-2"></i>Bài viết liên quan</div>
                        <?php if (count($related_news) > 0): foreach ($related_news as $rel):
                            $r_img = news_safe_url($rel['anh_dai_dien'] ?? ''); ?>
                            <a class="news-related-item" href="news.php?id=<?= (int)$rel['ma_tin'] ?>">
                                <img src="<?= news_e($r_img !== '' ? $r_img : $news_fallback_img) ?>" alt="" loading="lazy" onerror="this.onerror=null; this.src='<?= news_e($news_fallback_img) ?>';">
                                <span><?= news_e($rel['tieu_de']) ?></span>
                            </a>
                        <?php endforeach; else: ?>
                            <p class="small text-muted mb-0">Chưa có bài viết liên quan.</p>
                        <?php endif; ?>
                    </div>
                    <div class="news-side-card" style="background:linear-gradient(135deg,#1a3c6e,#00558F);color:#fff;border:0;">
                        <div class="news-side-title text-white">Khám phá tour miền Tây</div>
                        <p class="small mb-3" style="color:rgba(255,255,255,.8)">Xem các tour đang mở bán cùng giá cập nhật từ hệ thống.</p>
                        <a href="list_tours.php" class="btn btn-warning fw-bold rounded-pill text-white" style="background:#FF6B00;border-color:#FF6B00;">Xem danh sách tour</a>
                    </div>
                </aside>
            </div>
<?php endif; ?>
        </div>

<?php else: ?>
<?php /* ═══════════════════════ CHẾ ĐỘ DANH SÁCH ═══════════════════════ */
    $hero_bg = !empty($featured_list) ? news_safe_url($featured_list[0]['anh_dai_dien'] ?? '') : '';
?>
        <section class="news-hero-section" aria-label="Banner cẩm nang du lịch">
            <?php if ($hero_bg !== ''): ?><div class="news-hero-bg" style="background-image:url('<?= news_e(news_css_url($hero_bg)) ?>')" aria-hidden="true"></div><?php endif; ?>
            <div class="container">
                <div class="row">
                    <div class="col-lg-8 news-fade-in is-visible">
                        <div class="news-hero-badge"><i class="bi bi-compass"></i> Khám phá & Trải nghiệm</div>
                        <h1 class="news-hero-title">Cẩm nang <span>du lịch</span></h1>
                        <p class="news-hero-desc">Kinh nghiệm, lễ hội, ẩm thực và những điểm đến đáng đi, được tuyển chọn từ các nguồn báo chí du lịch và cập nhật liên tục.</p>
                        <form action="news.php#newsListSection" method="GET" class="news-search-form news-hero-search" role="search">
                            <label for="newsSearchInput" class="visually-hidden">Tìm kiếm bài viết</label>
                            <i class="bi bi-search news-search-icon" aria-hidden="true"></i>
                            <input type="search" id="newsSearchInput" name="search" class="news-search-input" maxlength="100"
                                   placeholder="Tìm bài viết, điểm đến, ẩm thực..." value="<?= news_e($search) ?>">
                            <?php if ($category !== 'all'): ?><input type="hidden" name="category" value="<?= news_e($category) ?>"><?php endif; ?>
                            <button type="submit" class="news-search-submit" aria-label="Tìm kiếm"><i class="bi bi-arrow-right"></i></button>
                        </form>
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <a href="#newsListSection" class="btn btn-warning fw-bold px-4 py-2 rounded-pill shadow-sm text-white" style="background:#FF6B00;border-color:#FF6B00;"><i class="bi bi-arrow-down-circle me-1"></i> Đọc tin mới nhất</a>
                            <?php if (count($video_items) > 0): ?>
                                <a href="#videoSection" class="btn btn-outline-light fw-bold px-4 py-2 rounded-pill"><i class="bi bi-play-circle me-1"></i> Xem video</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <div class="container" id="newsListSection">
            <?php if ($load_error): ?>
                <div class="news-error-state" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i>Hệ thống đang gặp sự cố khi tải tin tức. Vui lòng thử lại sau ít phút.</div>
            <?php endif; ?>

            <div class="news-controls-bar">
                <div class="news-chips-wrap" role="navigation" aria-label="Chuyên mục tin tức">
                    <?php $all_url = 'news.php?' . http_build_query(array_filter(['search' => $search], 'strlen')) . '#newsListSection'; ?>
                    <a href="<?= news_e($all_url) ?>" class="news-chip <?= $category === 'all' ? 'active' : '' ?>" <?= $category === 'all' ? 'aria-current="true"' : '' ?>>
                        <i class="bi bi-grid-fill"></i> Tất cả <span class="chip-count"><?= (int)$total_all_news ?></span>
                    </a>
                    <?php foreach ($categories_list as $cat_item):
                        $cat_url = 'news.php?' . http_build_query(array_filter(['search' => $search, 'category' => $cat_item['chuyen_muc']], 'strlen')) . '#newsListSection'; ?>
                        <a href="<?= news_e($cat_url) ?>" class="news-chip <?= $category === $cat_item['chuyen_muc'] ? 'active' : '' ?>" <?= $category === $cat_item['chuyen_muc'] ? 'aria-current="true"' : '' ?>>
                            <?= news_e($cat_item['chuyen_muc']) ?> <span class="chip-count"><?= (int)$cat_item['total'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

<?php if (count($featured_list) > 0):
    $f_main = $featured_list[0];
    $f_sides = array_slice($featured_list, 1, 2); ?>
            <section class="news-featured-section" aria-labelledby="featuredHeading">
                <div class="news-section-header" style="margin-top:0">
                    <h2 class="news-section-title" id="featuredHeading"><i class="bi bi-stars"></i> Bài viết nổi bật</h2>
                </div>
                <div class="row g-4">
                    <div class="col-lg-7 news-fade-in">
                        <a class="news-featured-main" href="news.php?id=<?= (int)$f_main['ma_tin'] ?>">
                            <img class="news-featured-img" src="<?= news_e(news_safe_url($f_main['anh_dai_dien']) ?: $news_fallback_img) ?>" alt="<?= news_e($f_main['tieu_de']) ?>" fetchpriority="high"
                                 onerror="this.onerror=null; this.src='<?= news_e($news_fallback_img) ?>';">
                            <span class="news-featured-overlay"></span>
                            <span class="news-featured-tag"><i class="bi bi-star-fill"></i> Nổi bật</span>
                            <span class="news-featured-body">
                                <span class="news-featured-meta">
                                    <span><i class="bi bi-calendar3"></i> <?= news_e(date('d/m/Y', strtotime($f_main['ngay_dang']))) ?></span>
                                    <span><i class="bi bi-tag-fill"></i> <?= news_e($f_main['chuyen_muc']) ?></span>
                                </span>
                                <h3 class="news-featured-title"><?= news_e($f_main['tieu_de']) ?></h3>
                                <p class="news-featured-desc"><?= news_e($f_main['mo_ta']) ?></p>
                            </span>
                        </a>
                    </div>
                    <div class="col-lg-5">
                        <div class="row g-4 h-100">
                            <?php foreach ($f_sides as $fs_item): ?>
                            <div class="col-12 news-fade-in news-delay-2">
                                <a class="news-featured-side" href="news.php?id=<?= (int)$fs_item['ma_tin'] ?>">
                                    <img class="news-featured-img" src="<?= news_e(news_safe_url($fs_item['anh_dai_dien']) ?: $news_fallback_img) ?>" alt="<?= news_e($fs_item['tieu_de']) ?>" loading="lazy"
                                         onerror="this.onerror=null; this.src='<?= news_e($news_fallback_img) ?>';">
                                    <span class="news-featured-overlay"></span>
                                    <span class="news-featured-tag"><i class="bi bi-star-fill"></i> Nổi bật</span>
                                    <span class="news-featured-body">
                                        <span class="news-featured-meta"><span><?= news_e($fs_item['chuyen_muc']) ?></span><span><?= news_e(date('d/m/Y', strtotime($fs_item['ngay_dang']))) ?></span></span>
                                        <h3 class="news-featured-title"><?= news_e($fs_item['tieu_de']) ?></h3>
                                    </span>
                                </a>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>
<?php endif; ?>

            <div class="news-section-header">
                <h2 class="news-section-title">
                    <i class="bi bi-newspaper"></i>
                    <?php
                    if ($search !== '') { echo 'Kết quả cho: “' . news_e($search) . '”'; }
                    elseif ($category !== 'all') { echo 'Chuyên mục: ' . news_e($category); }
                    elseif (count($featured_list) > 0) { echo 'Các bài viết khác'; }
                    else { echo 'Bài viết du lịch mới nhất'; }
                    ?>
                </h2>
                <div class="news-count-badge" role="status">
                    Hiển thị <strong><?= count($news_rows) ?></strong> / <strong><?= (int)$total_items ?></strong> bài viết
                </div>
            </div>

            <div class="row g-4" id="newsGrid">
                <?php if (count($news_rows) > 0):
                    $card_idx = 0;
                    foreach ($news_rows as $news_row):
                        $card_idx++;
                        $delay_class = 'news-delay-' . (($card_idx % 6) + 1);
                        $cat_slug = 'cat-cam-nang';
                        if ($news_row['chuyen_muc'] === 'Kinh nghiệm') $cat_slug = 'cat-kinh-nghiem';
                        elseif ($news_row['chuyen_muc'] === 'Lễ hội') $cat_slug = 'cat-le-hoi';
                        elseif ($news_row['chuyen_muc'] === 'Ẩm thực') $cat_slug = 'cat-am-thuc';
                        $detail_url = 'news.php?id=' . (int)$news_row['ma_tin'];
                        $img_src = news_safe_url($news_row['anh_dai_dien'] ?? '') ?: $news_fallback_img;
                        $src_host = news_source_host($news_row['duong_dan_nguon'] ?? '');
                        $has_vid = news_youtube_id($news_row['duong_dan_video'] ?? '') !== null;
                ?>
                <div class="col-lg-4 col-md-6 news-fade-in <?= $delay_class ?>">
                    <article class="news-grid-card">
                        <div class="news-card-img-box">
                            <span class="news-card-cat-badge <?= $cat_slug ?>"><?= news_e($news_row['chuyen_muc']) ?></span>
                            <img src="<?= news_e($img_src) ?>" alt="<?= news_e($news_row['tieu_de']) ?>" class="news-card-img" loading="lazy"
                                 onerror="this.onerror=null; this.src='<?= news_e($news_fallback_img) ?>';">
                            <?php if ($has_vid): ?><span class="news-card-video-tag"><i class="bi bi-play-fill"></i> Video</span><?php endif; ?>
                        </div>
                        <div class="news-card-body">
                            <div class="news-card-meta">
                                <span><i class="bi bi-calendar3 text-primary"></i> <?= news_e(date('d/m/Y', strtotime($news_row['ngay_dang']))) ?></span>
                                <?php if ($src_host !== ''): ?><span><i class="bi bi-link-45deg text-warning"></i> <?= news_e($src_host) ?></span><?php endif; ?>
                            </div>
                            <a href="<?= news_e($detail_url) ?>" class="news-card-title" title="<?= news_e($news_row['tieu_de']) ?>"><?= news_e($news_row['tieu_de']) ?></a>
                            <p class="news-card-desc"><?= !empty($news_row['mo_ta']) ? news_e($news_row['mo_ta']) : 'Xem chi tiết bài viết để biết thêm thông tin.' ?></p>
                            <div class="news-card-footer">
                                <a href="<?= news_e($detail_url) ?>" class="news-btn-read" aria-label="Đọc tiếp: <?= news_e($news_row['tieu_de']) ?>">ĐỌC TIẾP <i class="bi bi-arrow-right"></i></a>
                            </div>
                        </div>
                    </article>
                </div>
                <?php endforeach;
                elseif (!$load_error): ?>
                <div class="col-12 news-fade-in is-visible">
                    <div class="news-empty-state">
                        <div class="news-empty-icon"><i class="bi bi-journal-x"></i></div>
                        <h3 class="news-empty-title"><?= $total_all_news === 0 ? 'Chưa có bài viết nào' : 'Không tìm thấy bài viết nào' ?></h3>
                        <p class="news-empty-desc"><?= $total_all_news === 0 ? 'Các bài viết cẩm nang sẽ sớm được cập nhật. Bạn quay lại sau nhé.' : 'Không có kết quả phù hợp với bộ lọc hoặc từ khóa của bạn. Hãy thử từ khóa khác hoặc xem toàn bộ tin tức.' ?></p>
                        <a href="news.php#newsListSection" class="news-btn-reset"><i class="bi bi-arrow-counterclockwise"></i> Xem tất cả tin tức</a>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($total_pages > 1):
                $qs = function (int $p) use ($search, $category) {
                    $q = [];
                    if ($search !== '') $q['search'] = $search;
                    if ($category !== 'all') $q['category'] = $category;
                    if ($p > 1) $q['page'] = $p;
                    return 'news.php' . ($q ? '?' . http_build_query($q) : '') . '#newsListSection';
                };
                $p_from = max(1, $page - 2);
                $p_to = min($total_pages, $page + 2);
            ?>
            <nav aria-label="Phân trang tin tức">
                <div class="news-pagination-wrap">
                    <a href="<?= news_e($qs(max(1, $page - 1))) ?>" class="news-page-btn <?= $page <= 1 ? 'disabled' : '' ?>" aria-label="Trang trước"><i class="bi bi-chevron-left"></i></a>
                    <?php if ($p_from > 1): ?><a href="<?= news_e($qs(1)) ?>" class="news-page-btn">1</a><?php if ($p_from > 2): ?><span class="px-1">…</span><?php endif; endif; ?>
                    <?php for ($p = $p_from; $p <= $p_to; $p++): ?>
                        <a href="<?= news_e($qs($p)) ?>" class="news-page-btn <?= $p === $page ? 'active' : '' ?>" <?= $p === $page ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                    <?php endfor; ?>
                    <?php if ($p_to < $total_pages): if ($p_to < $total_pages - 1): ?><span class="px-1">…</span><?php endif; ?><a href="<?= news_e($qs($total_pages)) ?>" class="news-page-btn"><?= $total_pages ?></a><?php endif; ?>
                    <a href="<?= news_e($qs(min($total_pages, $page + 1))) ?>" class="news-page-btn <?= $page >= $total_pages ? 'disabled' : '' ?>" aria-label="Trang sau"><i class="bi bi-chevron-right"></i></a>
                </div>
            </nav>
            <?php endif; ?>
        </div>

<?php if ($search === ''): ?>
        <section class="news-video-band" id="videoSection" aria-labelledby="videoHeading">
            <div class="container">
                <div class="news-section-header" style="margin-top:0">
                    <div>
                        <h2 class="news-section-title" id="videoHeading"><i class="bi bi-play-circle-fill"></i> Video khám phá</h2>
                        <p class="news-video-sub mt-2 mb-0">Những khoảnh khắc đẹp từ các điểm đến.</p>
                    </div>
                </div>
                <?php if (count($video_items) > 0): ?>
                <div class="row g-4">
                    <?php foreach ($video_items as $vi): ?>
                    <div class="col-lg-4 col-md-6 news-fade-in">
                        <a href="https://www.youtube.com/watch?v=<?= news_e($vi['video_id']) ?>" target="_blank" rel="noopener noreferrer"
                           class="news-video-card js-video-play" data-video-id="<?= news_e($vi['video_id']) ?>" data-video-title="<?= news_e($vi['tieu_de']) ?>">
                            <span class="news-video-thumb news-skeleton">
                                <img src="https://i.ytimg.com/vi/<?= news_e($vi['video_id']) ?>/hqdefault.jpg" alt="Ảnh xem trước video: <?= news_e($vi['tieu_de']) ?>" loading="lazy"
                                     onload="this.parentNode.classList.remove('news-skeleton')" onerror="this.style.display='none';this.parentNode.classList.remove('news-skeleton')">
                                <span class="news-play-btn" aria-hidden="true"><i class="bi bi-play-fill"></i></span>
                            </span>
                            <span class="news-video-info d-block">
                                <span class="news-video-title d-block"><?= news_e($vi['tieu_de']) ?></span>
                                <?php if (!empty($vi['mo_ta'])): ?><span class="news-video-desc d-block"><?= news_e($vi['mo_ta']) ?></span><?php endif; ?>
                            </span>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="news-video-empty">
                    <i class="bi bi-camera-video-off"></i>
                    <strong>Chưa có video nào.</strong>
                    <div class="small mt-1">Video du lịch sẽ sớm được cập nhật.</div>
                </div>
                <?php endif; ?>
            </div>
        </section>
<?php endif; ?>

        <div class="container">
            <div class="news-subscribe-card news-fade-in" id="newsletterSection">
                <div class="row align-items-center g-4">
                    <div class="col-lg-7">
                        <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-bold mb-2">BẢN TIN MIỀN TÂY</span>
                        <h3 class="fw-bold text-white mb-2" style="font-family:'Lexend',sans-serif;">Đăng ký nhận cẩm nang du lịch mới</h3>
                        <p class="text-white-50 mb-0 small">Để lại email để nhận thông tin bài viết và tour mới từ Miền Tây Travel.</p>
                    </div>
                    <div class="col-lg-5">
                        <form id="newsSubscribeForm" method="POST" action="news.php#newsletterSection" novalidate>
                            <input type="hidden" name="csrf_token" id="subscribeCsrfToken" value="<?= news_e(csrf_token()) ?>">
                            <input type="hidden" name="action" value="subscribe_newsletter">
                            <label for="subscribeEmail" class="visually-hidden">Địa chỉ email</label>
                            <div class="input-group">
                                <input type="email" id="subscribeEmail" name="email" class="form-control py-3 px-3 rounded-start-pill border-0" placeholder="Nhập địa chỉ email của bạn..." required autocomplete="email" maxlength="100" style="font-size:0.9rem;">
                                <button id="btnSubscribeNews" name="btnSubscribeNews" class="btn btn-warning fw-bold px-4 rounded-end-pill text-white d-inline-flex align-items-center justify-content-center" type="submit" style="background:#FF6B00;border-color:#FF6B00;min-width:130px;">
                                    <span class="btn-text">ĐĂNG KÝ</span>
                                    <span class="spinner-border spinner-border-sm ms-2 d-none" role="status" aria-hidden="true"></span>
                                </button>
                            </div>
                            <div id="subscribeAlertBox" class="mt-3 <?= $subscribe_result ? '' : 'd-none' ?>" role="status" aria-live="polite">
                                <?php if ($subscribe_result):
                                    $alert_class = 'alert-info'; $alert_icon = 'bi-info-circle-fill';
                                    if ($subscribe_result['status'] === 'success') { $alert_class = 'alert-success'; $alert_icon = 'bi-check-circle-fill'; }
                                    elseif (in_array($subscribe_result['status'], ['partial_success', 'already_subscribed'], true)) { $alert_class = 'alert-warning'; $alert_icon = 'bi-exclamation-triangle-fill'; }
                                    elseif (in_array($subscribe_result['status'], ['error', 'invalid_email'], true)) { $alert_class = 'alert-danger'; $alert_icon = 'bi-x-circle-fill'; }
                                ?>
                                    <div class="alert <?= $alert_class ?> py-2 px-3 rounded-4 small mb-0 border-0 shadow-sm d-flex align-items-center gap-2">
                                        <i class="bi <?= $alert_icon ?> fs-5 flex-shrink-0"></i>
                                        <div><?= $subscribe_result['message'] /* đã được escape khi tạo */ ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
<?php endif; ?>

    </main>

    <div class="modal fade news-video-modal" id="videoModal" tabindex="-1" aria-labelledby="videoModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6" id="videoModalTitle">Video</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng video"></button>
                </div>
                <div class="modal-body p-0">
                    <div class="ratio ratio-16x9 news-video-frame" id="videoFrameWrap"></div>
                    <div class="d-none text-center text-white-50 p-4" id="videoError">Không thể phát video này trên trang. Bạn có thể xem trực tiếp trên YouTube.</div>
                </div>
                <div class="modal-footer justify-content-between">
                    <span class="small text-white-50">Video được nhúng từ YouTube.</span>
                    <a id="videoYoutubeLink" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-light rounded-pill">Mở trên YouTube <i class="bi bi-box-arrow-up-right"></i></a>
                </div>
            </div>
        </div>
    </div>

    <?php include VIEW_PATH . '/layouts/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        // ── Hiệu ứng xuất hiện khi cuộn (tôn trọng prefers-reduced-motion) ──
        var fadeEls = document.querySelectorAll('.news-fade-in');
        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (!reduce && 'IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries, obs) {
                entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('is-visible'); obs.unobserve(en.target); } });
            }, { rootMargin: '0px 0px -40px 0px', threshold: 0.1 });
            fadeEls.forEach(function (el) { io.observe(el); });
        } else {
            fadeEls.forEach(function (el) { el.classList.add('is-visible'); });
        }

        // ── Phát video: chỉ tạo iframe sau khi người dùng bấm; ID phải đúng 11 ký tự [A-Za-z0-9_-] ──
        var modalEl = document.getElementById('videoModal');
        if (modalEl && window.bootstrap) {
            var modal = new bootstrap.Modal(modalEl);
            var wrap = document.getElementById('videoFrameWrap');
            var errBox = document.getElementById('videoError');
            var ytLink = document.getElementById('videoYoutubeLink');
            var titleEl = document.getElementById('videoModalTitle');
            var lastTrigger = null;

            document.querySelectorAll('.js-video-play').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    var id = btn.getAttribute('data-video-id') || '';
                    if (!/^[A-Za-z0-9_-]{11}$/.test(id)) { return; } // ID lạ: để liên kết mở YouTube bình thường
                    e.preventDefault();
                    lastTrigger = btn;
                    titleEl.textContent = btn.getAttribute('data-video-title') || 'Video';
                    ytLink.href = 'https://www.youtube.com/watch?v=' + id;
                    errBox.classList.add('d-none');
                    wrap.classList.remove('d-none');
                    wrap.innerHTML = '';
                    var f = document.createElement('iframe');
                    f.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0';
                    f.title = titleEl.textContent;
                    f.allow = 'accelerometer; autoplay; encrypted-media; picture-in-picture; web-share';
                    f.setAttribute('allowfullscreen', '');
                    f.referrerPolicy = 'strict-origin-when-cross-origin';
                    f.addEventListener('error', function () { wrap.classList.add('d-none'); errBox.classList.remove('d-none'); });
                    wrap.appendChild(f);
                    modal.show();
                });
            });
            modalEl.addEventListener('hidden.bs.modal', function () {
                wrap.innerHTML = ''; // dừng video khi đóng
                if (lastTrigger) { lastTrigger.focus(); }
            });
        }

        // ── Chia sẻ bài viết: Web Share API, dự phòng sao chép liên kết ──
        var shareBtn = document.getElementById('btnShareArticle');
        if (shareBtn) {
            var status = document.getElementById('shareStatus');
            shareBtn.addEventListener('click', function () {
                var data = { title: shareBtn.dataset.title, text: shareBtn.dataset.text, url: shareBtn.dataset.url };
                if (navigator.share) {
                    navigator.share(data).catch(function () {});
                } else if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(data.url).then(function () { status.textContent = 'Đã sao chép liên kết bài viết.'; },
                        function () { status.textContent = 'Không sao chép được. Hãy sao chép địa chỉ trên thanh trình duyệt.'; });
                } else {
                    window.prompt('Sao chép liên kết bài viết:', data.url);
                }
            });
        }

        // ── Đăng ký nhận bản tin (AJAX + chống gửi lặp) ──
        var form = document.getElementById('newsSubscribeForm');
        var emailInput = document.getElementById('subscribeEmail');
        var submitBtn = document.getElementById('btnSubscribeNews');
        var alertBox = document.getElementById('subscribeAlertBox');
        var csrfInput = document.getElementById('subscribeCsrfToken');
        if (form && emailInput && submitBtn && alertBox) {
            var map = { success: ['alert-success', 'bi-check-circle-fill'], partial_success: ['alert-warning', 'bi-exclamation-triangle-fill'],
                        already_subscribed: ['alert-warning', 'bi-exclamation-triangle-fill'], invalid_email: ['alert-danger', 'bi-x-circle-fill'],
                        error: ['alert-danger', 'bi-x-circle-fill'] };
            function show(type, message, isHtml) {
                var m = map[type] || ['alert-info', 'bi-info-circle-fill'];
                alertBox.innerHTML = '<div class="alert ' + m[0] + ' py-2 px-3 rounded-4 small mb-0 border-0 shadow-sm d-flex align-items-center gap-2"><i class="bi ' + m[1] + ' fs-5 flex-shrink-0"></i><div></div></div>';
                // message từ server đã được escape HTML; dùng innerHTML để hiển thị đúng các ký tự đã escape
                alertBox.querySelector('div > div').innerHTML = message;
                alertBox.classList.remove('d-none');
            }
            function loading(on) {
                submitBtn.disabled = on; emailInput.readOnly = on;
                submitBtn.querySelector('.btn-text').textContent = on ? 'ĐANG XỬ LÝ...' : 'ĐĂNG KÝ';
                submitBtn.querySelector('.spinner-border').classList.toggle('d-none', !on);
            }
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                var v = emailInput.value.trim();
                emailInput.value = v;
                if (!v) { show('invalid_email', 'Vui lòng nhập địa chỉ email của bạn!'); emailInput.focus(); return; }
                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { show('invalid_email', 'Địa chỉ email không đúng định dạng (ví dụ: hoten@gmail.com).'); emailInput.focus(); return; }
                var fd = new FormData(form);
                fd.set('email', v); fd.append('ajax', '1');
                loading(true); alertBox.classList.add('d-none');
                fetch('news.php', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (r) { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
                    .then(function (d) {
                        if (d.csrf_token && csrfInput) { csrfInput.value = d.csrf_token; }
                        show(d.status, d.message || 'Đã có lỗi xảy ra. Vui lòng thử lại!');
                        if (d.status === 'success' || d.status === 'partial_success') { emailInput.value = ''; }
                    })
                    .catch(function () { show('error', 'Không kết nối được máy chủ. Vui lòng kiểm tra mạng và thử lại.'); })
                    .finally(function () { loading(false); });
            });
        }
    });
    </script>
</body>
</html>
