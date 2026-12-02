<?php
declare(strict_types=1);
$v = '20261202_14';
$base = 'https://tilakcha.vexa.uz';
$title = 'Tilakcha — Yangi Yil Archasi';
$desc = 'Archangizni bezating, do‘stlaringizdan 2027-yil uchun samimiy tilaklar yig‘ing. Telegram’da @TilakchaBot.';
?><!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?= $title ?></title>
    <meta name="description" content="<?= $desc ?>">
    <meta name="theme-color" content="#071a31">
    <meta name="color-scheme" content="dark">
    <meta name="format-detection" content="telephone=no">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Tilakcha">
    <meta property="og:locale" content="uz_UZ">
    <meta property="og:title" content="<?= $title ?>">
    <meta property="og:description" content="<?= $desc ?>">
    <meta property="og:url" content="<?= $base ?>/">
    <meta property="og:image" content="<?= $base ?>/assets/og-cover.png?v=<?= $v ?>">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="Tilakcha — bezatilgan Yangi yil archasi">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $title ?>">
    <meta name="twitter:description" content="<?= $desc ?>">
    <meta name="twitter:image" content="<?= $base ?>/assets/og-cover.png?v=<?= $v ?>">

    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@500;600;700;800;900&display=swap">
    <link rel="preload" href="/assets/logo.svg" as="image" type="image/svg+xml">
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <link rel="stylesheet" href="/assets/app.css?v=<?= $v ?>">
</head>
<body data-tab="tab-tree">
    <!-- Shared ornament shading gradients (referenced by icons.js ornaments) -->
    <svg id="orn-defs" aria-hidden="true" focusable="false">
        <defs>
            <radialGradient id="og-red" cx="35%" cy="30%" r="75%"><stop offset="0" stop-color="#fecaca"/><stop offset=".45" stop-color="#ef4444"/><stop offset="1" stop-color="#991b1b"/></radialGradient>
            <radialGradient id="og-gold" cx="35%" cy="30%" r="75%"><stop offset="0" stop-color="#fffbeb"/><stop offset=".45" stop-color="#fbbf24"/><stop offset="1" stop-color="#b45309"/></radialGradient>
            <radialGradient id="og-blue" cx="35%" cy="30%" r="75%"><stop offset="0" stop-color="#e0f2fe"/><stop offset=".45" stop-color="#3b82f6"/><stop offset="1" stop-color="#1e3a8a"/></radialGradient>
            <radialGradient id="og-orange" cx="35%" cy="30%" r="75%"><stop offset="0" stop-color="#ffedd5"/><stop offset=".45" stop-color="#f97316"/><stop offset="1" stop-color="#9a3412"/></radialGradient>
            <radialGradient id="og-snow" cx="35%" cy="30%" r="75%"><stop offset="0" stop-color="#ffffff"/><stop offset=".7" stop-color="#e2e8f0"/><stop offset="1" stop-color="#94a3b8"/></radialGradient>
            <radialGradient id="og-ice" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#7dd3fc"/><stop offset="1" stop-color="#7dd3fc" stop-opacity="0"/></radialGradient>
            <linearGradient id="og-cap" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fde68a"/><stop offset="1" stop-color="#b45309"/></linearGradient>
        </defs>
    </svg>

    <div class="sky" aria-hidden="true"></div>
    <canvas id="snow-canvas" aria-hidden="true"></canvas>

    <div class="garland" aria-hidden="true">
        <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
    </div>

    <div id="app" class="app-shell">
        <header class="topbar">
            <div class="brand">
                <img class="brand-logo" src="/assets/logo.svg" alt="" width="42" height="42">
                <div class="brand-text">
                    <div class="brand-title">Tilakcha</div>
                    <div class="brand-sub" id="header-sub">Yangi Yil Archasi · 2027</div>
                </div>
            </div>
            <div class="topbar-actions">
                <button id="my-tree-btn" class="chip-btn hidden" type="button">
                    <span class="ico-wrap" data-ico="arrowLeft"></span><span class="chip-label">Mening archam</span>
                </button>
                <button id="sound-toggle" class="icon-btn" type="button" aria-label="Musiqa" data-ico="volumeOff"></button>
            </div>
        </header>

        <!-- Splash -->
        <div id="loading-view" class="splash">
            <div class="splash-logo">
                <span class="splash-halo"></span>
                <img src="/assets/logo.svg" alt="Tilakcha" width="112" height="112">
            </div>
            <div class="splash-title">Tilakcha</div>
            <div class="splash-sub">Yangi Yil Archasi</div>
            <div class="splash-bar"><i></i></div>
            <p class="muted small" id="splash-note">Archa bezatilmoqda...</p>
        </div>

        <!-- Subscription Gate -->
        <div id="sub-gate" class="center-card card hidden">
            <div class="hero-icon-badge" data-ico="megaphone"></div>
            <h2>Homiy kanallarga obuna bo‘ling</h2>
            <p class="muted">Archalar va o‘yinni ochish uchun quyidagi kanallarga qo‘shiling:</p>
            <div id="sub-channels-list" class="stack-list"></div>
            <button id="sub-check-btn" class="btn btn-primary btn-block mt-12" type="button">
                <span class="ico-wrap" data-ico="checkCircle"></span> Obuna bo‘ldim, tekshirish
            </button>
        </div>

        <!-- Outside Telegram -->
        <div id="outside-tg" class="center-card card hidden">
            <img class="outside-logo" src="/assets/logo.svg" alt="" width="88" height="88">
            <h2>Telegram orqali oching</h2>
            <p class="muted">Bu ilova faqat Telegram ichida <b>@TilakchaBot</b> orqali ishlaydi.</p>
            <a href="https://t.me/TilakchaBot" class="btn btn-primary btn-block">
                <span class="ico-wrap" data-ico="send"></span> @TilakchaBot ga o‘tish
            </a>
        </div>

        <main id="main-views" class="hidden">
            <!-- TAB 1: TREE -->
            <section id="tab-tree" class="tab-view">
                <div class="tree-head card">
                    <div class="tree-head-row">
                        <div class="tree-head-text">
                            <h1 id="tree-title">Mening archam</h1>
                            <div class="level-row">
                                <span id="tree-level-badge" class="badge badge-gold"><span class="ico-wrap" data-ico="crown"></span><span id="tree-level-text">1-daraja</span></span>
                                <span id="tree-count-label" class="muted small">0 ta o‘yinchoq</span>
                            </div>
                        </div>
                        <button id="share-tree-btn" class="btn btn-gold btn-sm" type="button">
                            <span class="ico-wrap" data-ico="share"></span><span class="hide-xs">Ulashish</span>
                        </button>
                    </div>
                    <div class="level-progress" aria-hidden="true">
                        <div class="lp-track"><i id="lp-fill"></i></div>
                        <div id="lp-caption" class="lp-caption">Keyingi darajagacha 5 ta</div>
                    </div>
                </div>

                <div class="tree-stage card" id="tree-stage" data-level="1">
                    <div class="tree-canvas" id="tree-canvas">
                        <svg viewBox="0 0 320 380" class="tree-svg" id="tree-svg" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <linearGradient id="tr-t1" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#4ade80"/><stop offset="1" stop-color="#16a34a"/></linearGradient>
                                <linearGradient id="tr-t2" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#34d399"/><stop offset="1" stop-color="#059669"/></linearGradient>
                                <linearGradient id="tr-t3" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#22c55e"/><stop offset="1" stop-color="#065f46"/></linearGradient>
                                <linearGradient id="tr-gold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fffbeb"/><stop offset=".45" stop-color="#fcd34d"/><stop offset="1" stop-color="#f59e0b"/></linearGradient>
                                <radialGradient id="tr-glow" cx="50%" cy="50%" r="50%"><stop offset="0" stop-color="#fde68a" stop-opacity=".9"/><stop offset=".4" stop-color="#f59e0b" stop-opacity=".28"/><stop offset="1" stop-color="#f59e0b" stop-opacity="0"/></radialGradient>
                                <radialGradient id="tr-aura" cx="50%" cy="55%" r="50%"><stop offset="0" stop-color="#34d399" stop-opacity=".35"/><stop offset="1" stop-color="#34d399" stop-opacity="0"/></radialGradient>
                                <filter id="tr-blur" x="-1" y="-1" width="3" height="3"><feGaussianBlur stdDeviation="3"/></filter>
                            </defs>
                            <ellipse class="tree-aura" cx="160" cy="200" rx="170" ry="190" fill="url(#tr-aura)"/>
                            <ellipse cx="160" cy="356" rx="138" ry="16" fill="#e0f2fe" opacity=".14"/>
                            <ellipse cx="160" cy="352" rx="100" ry="9" fill="#000" opacity=".3"/>
                            <rect x="143" y="312" width="34" height="42" rx="6" fill="#78350f"/>
                            <rect x="143" y="312" width="15" height="42" rx="6" fill="#a16207" opacity=".7"/>
                            <g class="tree-body">
                                <path class="tier" d="M160 150 L36 318 Q56.7 331 77.3 318 Q98 331 118.7 318 Q139.3 331 160 318 Q180.7 331 201.3 318 Q222 331 242.7 318 Q263.3 331 284 318 Z" fill="url(#tr-t3)"/>
                                <path d="M160 150 L160 323 Q180.7 331 201.3 318 Q222 331 242.7 318 Q263.3 331 284 318 Z" fill="#022c22" opacity=".22"/>
                                <path class="snow-trim" d="M39 317 Q56.7 328 77.3 317 Q98 328 118.7 317 Q139.3 328 160 317 Q180.7 328 201.3 317 Q222 328 242.7 317 Q263.3 328 281 317"/>
                                <path class="tier" d="M160 92 L64 236 Q80 249 96 236 Q112 249 128 236 Q144 249 160 236 Q176 249 192 236 Q208 249 224 236 Q240 249 256 236 Z" fill="url(#tr-t2)"/>
                                <path d="M160 92 L160 241 Q176 249 192 236 Q208 249 224 236 Q240 249 256 236 Z" fill="#022c22" opacity=".22"/>
                                <path class="snow-trim" d="M67 235 Q80 246 96 235 Q112 246 128 235 Q144 246 160 235 Q176 246 192 235 Q208 246 224 235 Q240 246 253 235"/>
                                <path class="tier" d="M160 38 L94 150 Q105 163 116 150 Q127 163 138 150 Q149 163 160 150 Q171 163 182 150 Q193 163 204 150 Q215 163 226 150 Z" fill="url(#tr-t1)"/>
                                <path d="M160 38 L160 155 Q171 163 182 150 Q193 163 204 150 Q215 163 226 150 Z" fill="#022c22" opacity=".22"/>
                                <path class="snow-trim" d="M97 149 Q105 160 116 149 Q127 160 138 149 Q149 160 160 149 Q171 160 182 149 Q193 160 204 149 Q215 160 223 149"/>
                            </g>
                            <g class="tinsel">
                                <path d="M112 112 Q160 136 206 104"/>
                                <path d="M86 190 Q160 222 234 178"/>
                                <path d="M64 270 Q160 304 256 258"/>
                            </g>
                            <g class="garlands">
                                <path class="garland-path" d="M107.2 128 Q160 158 212.8 118"/>
                                <path class="garland-path" d="M83.2 214 Q160 244 236.8 202"/>
                                <path class="garland-path" d="M60.8 296 Q160 326 259.2 282"/>
                            </g>
                            <g class="bulbs" id="tree-bulbs"></g>
                            <g class="presents">
                                <g><rect x="62" y="326" width="44" height="32" rx="5" fill="#dc2626"/><rect x="59" y="321" width="50" height="10" rx="3" fill="#ef4444"/><rect x="80" y="321" width="8" height="37" fill="#fcd34d"/><path d="M84 321c-9-12-19-8-13-1Zm0 0c9-12 19-8 13-1Z" fill="#fcd34d"/></g>
                                <g><rect x="216" y="334" width="40" height="24" rx="5" fill="#2563eb"/><rect x="213" y="329" width="46" height="9" rx="3" fill="#3b82f6"/><rect x="232" y="329" width="7" height="29" fill="#f8fafc"/></g>
                                <g><rect x="258" y="342" width="26" height="16" rx="4" fill="#16a34a"/><rect x="256" y="339" width="30" height="6" rx="2" fill="#22c55e"/><rect x="268" y="339" width="5" height="19" fill="#fcd34d"/></g>
                            </g>
                            <g class="star-group">
                                <circle class="star-glow" cx="160" cy="32" r="44" fill="url(#tr-glow)"/>
                                <g class="star-rays">
                                    <line x1="160" y1="2" x2="160" y2="-10"/><line x1="190" y1="32" x2="202" y2="32"/><line x1="130" y1="32" x2="118" y2="32"/>
                                    <line x1="181" y1="11" x2="190" y2="2"/><line x1="139" y1="11" x2="130" y2="2"/><line x1="181" y1="53" x2="190" y2="62"/><line x1="139" y1="53" x2="130" y2="62"/>
                                </g>
                                <polygon class="star" points="160.0,8.0 165.9,23.9 182.8,24.6 169.5,35.1 174.1,51.4 160.0,42.0 145.9,51.4 150.5,35.1 137.2,24.6 154.1,23.9" fill="url(#tr-gold)" stroke="#fffbeb" stroke-width="2" stroke-linejoin="round"/>
                            </g>
                        </svg>
                        <div id="ornaments-layer" class="ornaments-layer"></div>
                        <div id="place-ghost" class="place-ghost hidden"></div>
                    </div>
                    <div id="place-hint" class="place-hint hidden" role="status">
                        <span class="ico-wrap" data-ico="pointer"></span>
                        <span class="place-hint-text">Archaning istalgan joyiga bosing</span>
                        <button id="place-cancel-btn" class="chip-btn" type="button">Bekor</button>
                    </div>
                </div>

                <div class="action-row">
                    <button id="hang-ornament-btn" class="btn btn-primary btn-block btn-lg" type="button">
                        <span class="ico-wrap" data-ico="gift"></span> <span id="hang-label">Bezak va tilak qo‘shish</span>
                    </button>
                    <div class="action-split">
                        <button id="greet-btn" class="btn btn-gold" type="button">
                            <span class="ico-wrap" data-ico="sparkles"></span> Tabriklash
                        </button>
                        <button id="share-story-btn" class="btn btn-ghost hidden" type="button">
                            <span class="ico-wrap" data-ico="camera"></span> Story
                        </button>
                    </div>
                </div>

                <!-- Sponsor banner (inline, never covers content) -->
                <div id="webapp-banner" class="webapp-banner hidden" role="link" tabindex="0">
                    <img id="banner-img" src="" alt="" class="hidden">
                    <span id="banner-fallback-ico" class="banner-ico" data-ico="megaphone"></span>
                    <div class="banner-body">
                        <div class="banner-tag">Homiy</div>
                        <div id="banner-title" class="banner-title"></div>
                        <div id="banner-sub" class="banner-sub"></div>
                    </div>
                    <span id="banner-cta" class="banner-cta">Ochish</span>
                </div>

                <div class="card section-card">
                    <div class="section-head">
                        <h3 class="title-with-ico"><span class="ico-wrap gold" data-ico="mail"></span> Archadagi tilaklar</h3>
                        <span id="wishes-count-pill" class="badge">0</span>
                    </div>
                    <div id="wishes-list" class="wishes-list"></div>
                </div>
            </section>

            <!-- TAB 2: MINI-GAME -->
            <section id="tab-game" class="tab-view hidden">
                <div class="card section-card game-card">
                    <div class="section-head">
                        <div>
                            <h2 class="title-with-ico"><span class="ico-wrap gold" data-ico="gamepad"></span> Sovg‘a tutish</h2>
                            <p class="muted small mt-4">20 soniyada iloji boricha ko‘p sovg‘a tuting</p>
                        </div>
                        <div class="record-box">
                            <span class="ico-wrap gold" data-ico="trophy"></span>
                            <div><small>Rekord</small><strong id="game-best-score">0</strong></div>
                        </div>
                    </div>

                    <div class="game-hud">
                        <div class="hud-pill"><span class="ico-wrap gold" data-ico="target"></span><span>Ball</span><b id="game-score">0</b></div>
                        <div class="hud-pill"><span class="ico-wrap gold" data-ico="clock"></span><span>Vaqt</span><b><span id="game-timer">20</span>s</b></div>
                    </div>
                    <div class="game-timebar"><i id="game-timebar-fill"></i></div>

                    <div class="game-canvas-wrap" id="game-canvas-wrap">
                        <canvas id="game-canvas"></canvas>
                        <div id="game-overlay" class="game-overlay">
                            <div id="game-overlay-content" class="game-overlay-content">
                                <div class="hero-icon-badge" data-ico="gift"></div>
                                <h3>Tayyormisiz?</h3>
                                <div class="legend">
                                    <span class="lg-item"><i class="lg-dot red"></i>Sovg‘a +10</span>
                                    <span class="lg-item"><i class="lg-dot orange"></i>Mandarin +15</span>
                                    <span class="lg-item"><i class="lg-dot gold"></i>Yulduz +25</span>
                                    <span class="lg-item bad"><i class="lg-dot ice"></i>Muz −10</span>
                                    <span class="lg-item bad"><i class="lg-dot dark"></i>Bomba −20</span>
                                </div>
                                <button id="start-game-btn" class="btn btn-primary" type="button">
                                    <span class="ico-wrap" data-ico="play"></span> O‘yinni boshlash
                                </button>
                                <p class="muted small mt-8">Qopni barmoq bilan chapga-o‘ngga suring</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: RANK & PREDICTION -->
            <section id="tab-rank" class="tab-view hidden">
                <div class="card section-card prediction-card">
                    <div class="section-head">
                        <div>
                            <h2 class="title-with-ico"><span class="ico-wrap gold" data-ico="sparkles"></span> 2027-yil bashorati</h2>
                            <p class="muted small mt-4">Har kuni bitta sehrli quticha</p>
                        </div>
                        <span class="badge"><span class="ico-wrap" data-ico="calendar"></span> Bugun</span>
                    </div>
                    <div id="prediction-box" class="prediction-box">
                        <div class="gift-box" id="gift-box" aria-hidden="true">
                            <span class="gb-glow"></span>
                            <svg viewBox="0 0 120 120">
                                <g class="gb-body">
                                    <rect x="22" y="52" width="76" height="58" rx="8" fill="url(#og-red)"/>
                                    <rect x="54" y="52" width="12" height="58" fill="url(#og-gold)"/>
                                    <rect x="28" y="60" width="10" height="40" rx="4" fill="#fff" opacity=".16"/>
                                </g>
                                <g class="gb-lid">
                                    <rect x="16" y="38" width="88" height="18" rx="6" fill="#dc2626"/>
                                    <rect x="54" y="38" width="12" height="18" fill="url(#og-gold)"/>
                                    <path d="M60 38c-8-16-26-16-22-4 2 5 12 4 22 4Z" fill="url(#og-gold)"/>
                                    <path d="M60 38c8-16 26-16 22-4-2 5-12 4-22 4Z" fill="url(#og-gold)"/>
                                    <circle cx="60" cy="37" r="5" fill="#f59e0b"/>
                                </g>
                            </svg>
                            <div class="gb-burst" id="gb-burst"></div>
                        </div>
                        <div class="prediction-reveal" id="prediction-reveal">
                            <span class="ico-wrap gold quote-ico" data-ico="quote"></span>
                            <p id="prediction-text" class="prediction-text">2027-yilda sizni nima kutayotganini bilish uchun qutini oching!</p>
                            <div id="prediction-word" class="prediction-word hidden"></div>
                        </div>
                        <button id="open-prediction-btn" class="btn btn-primary" type="button">
                            <span class="ico-wrap" data-ico="sparkles"></span> Qutini ochish
                        </button>
                    </div>
                </div>

                <div class="card section-card">
                    <div class="section-head">
                        <h3 class="title-with-ico"><span class="ico-wrap gold" data-ico="trophy"></span> Top-20</h3>
                        <div class="seg" role="tablist">
                            <button class="seg-btn active" data-rank="players" type="button">Ballar</button>
                            <button class="seg-btn" data-rank="trees" type="button">Archalar</button>
                        </div>
                    </div>
                    <div id="leaderboard-list" class="rank-list">
                        <div class="skeleton-row"></div><div class="skeleton-row"></div><div class="skeleton-row"></div>
                    </div>
                </div>
            </section>

            <!-- TAB 4: ADMIN (ADMIN_IDS only) -->
            <section id="tab-admin" class="tab-view hidden">
                <div class="card section-card">
                    <div class="section-head">
                        <h2 class="title-with-ico"><span class="ico-wrap gold" data-ico="settings"></span> Boshqaruv</h2>
                        <button id="admin-refresh-btn" class="chip-btn" type="button">
                            <span class="ico-wrap" data-ico="refresh"></span><span class="chip-label">Yangilash</span>
                        </button>
                    </div>
                    <div id="admin-stats-grid" class="stats-grid"></div>
                </div>

                <div class="card section-card">
                    <h3 class="title-with-ico"><span class="ico-wrap gold" data-ico="megaphone"></span> Reklama rassilkasi</h3>
                    <p class="muted small mt-4">Matn (HTML: &lt;b&gt;, &lt;i&gt;), rasm yoki video va tugma bilan hammaga yuboring.</p>
                    <form id="broadcast-form" class="form mt-12">
                        <label class="field">
                            <span class="field-label">Xabar matni</span>
                            <textarea id="bc-text" rows="4" placeholder="Reklama matnini yozing..."></textarea>
                        </label>
                        <label class="file-drop">
                            <span class="ico-wrap" data-ico="paperclip"></span>
                            <span class="file-drop-text" data-default="Rasm yoki video biriktirish (max 25MB)">Rasm yoki video biriktirish (max 25MB)</span>
                            <input type="file" id="bc-media" accept="image/*,video/mp4">
                        </label>
                        <div class="two-cols">
                            <label class="field"><span class="field-label">Tugma matni</span><input type="text" id="bc-btn-text" placeholder="Ixtiyoriy"></label>
                            <label class="field"><span class="field-label">Tugma havolasi</span><input type="url" id="bc-btn-url" placeholder="https://t.me/..."></label>
                        </div>
                        <div class="two-cols">
                            <button type="button" id="bc-test-btn" class="btn btn-ghost">
                                <span class="ico-wrap" data-ico="flask"></span> O‘zimga test
                            </button>
                            <button type="button" id="bc-send-btn" class="btn btn-primary">
                                <span class="ico-wrap" data-ico="send"></span> Hammaga yuborish
                            </button>
                        </div>
                    </form>
                    <div class="sub-head mt-16">Oxirgi rassilkalar</div>
                    <div id="broadcast-history" class="stack-list"></div>
                </div>

                <div class="card section-card">
                    <h3 class="title-with-ico"><span class="ico-wrap gold" data-ico="users"></span> Majburiy obuna kanallari</h3>
                    <form id="channel-form" class="form mt-12">
                        <label class="field"><span class="field-label">Kanal ID yoki @username</span><input type="text" id="ch-id" placeholder="@kanalim" required></label>
                        <label class="field"><span class="field-label">Tugma nomi</span><input type="text" id="ch-title" placeholder="Yangiliklar kanali" required></label>
                        <label class="field"><span class="field-label">Taklif havolasi</span><input type="url" id="ch-url" placeholder="https://t.me/..." required></label>
                        <button type="submit" class="btn btn-primary">
                            <span class="ico-wrap" data-ico="plus"></span> Kanal qo‘shish
                        </button>
                    </form>
                    <div id="admin-channels-list" class="stack-list mt-12"></div>
                </div>

                <div class="card section-card">
                    <h3 class="title-with-ico"><span class="ico-wrap gold" data-ico="image"></span> Web App banneri</h3>
                    <form id="banner-form" class="form mt-12">
                        <label class="field"><span class="field-label">Sarlavha</span><input type="text" id="bn-title" placeholder="Banner sarlavhasi" required></label>
                        <label class="field"><span class="field-label">Qisqa izoh</span><input type="text" id="bn-sub" placeholder="Ixtiyoriy"></label>
                        <div class="two-cols">
                            <label class="field"><span class="field-label">Tugma matni</span><input type="text" id="bn-btn" placeholder="Ochish" value="Ochish"></label>
                            <label class="field"><span class="field-label">Havola</span><input type="url" id="bn-url" placeholder="https://..." required></label>
                        </div>
                        <label class="file-drop">
                            <span class="ico-wrap" data-ico="image"></span>
                            <span class="file-drop-text" data-default="Banner rasmi (ixtiyoriy)">Banner rasmi (ixtiyoriy)</span>
                            <input type="file" id="bn-image" accept="image/*">
                        </label>
                        <button type="submit" class="btn btn-primary">
                            <span class="ico-wrap" data-ico="save"></span> Bannerni saqlash
                        </button>
                    </form>
                    <div id="admin-banners-list" class="stack-list mt-12"></div>
                </div>
            </section>
        </main>

        <!-- Bottom navigation -->
        <nav id="bottom-nav" class="bottom-nav hidden" aria-label="Bo‘limlar">
            <button class="nav-item active" data-tab="tab-tree" type="button">
                <span class="nav-ico" data-ico="tree"></span><small>Archa</small>
            </button>
            <button class="nav-item" data-tab="tab-game" type="button">
                <span class="nav-ico" data-ico="gamepad"></span><small>O‘yin</small>
            </button>
            <button class="nav-item" data-tab="tab-rank" type="button">
                <span class="nav-ico" data-ico="trophy"></span><small>Reyting</small>
            </button>
            <button class="nav-item hidden" id="nav-admin-btn" data-tab="tab-admin" type="button">
                <span class="nav-ico" data-ico="settings"></span><small>Admin</small>
            </button>
        </nav>
    </div>

    <!-- Modal: view wish -->
    <div id="wish-modal" class="modal hidden" role="dialog" aria-modal="true">
        <div class="modal-backdrop" data-close="wish-modal"></div>
        <div class="modal-card">
            <span class="sheet-grip"></span>
            <button class="modal-close" data-close="wish-modal" data-ico="close" type="button" aria-label="Yopish"></button>
            <div class="wm-ornament-wrap"><span class="wm-ray"></span><div id="wm-emoji"></div></div>
            <h3 id="wm-author" class="wm-author">Do‘st</h3>
            <p id="wm-date" class="muted small wm-date"></p>
            <div id="wm-message" class="wm-message"></div>
            <button id="wm-share-btn" class="btn btn-primary btn-block mt-16" type="button">Men ham archa yarataman</button>
        </div>
    </div>

    <!-- Modal: hang ornament -->
    <div id="add-modal" class="modal hidden" role="dialog" aria-modal="true">
        <div class="modal-backdrop" data-close="add-modal"></div>
        <div class="modal-card">
            <span class="sheet-grip"></span>
            <button class="modal-close" data-close="add-modal" data-ico="close" type="button" aria-label="Yopish"></button>
            <h3 class="title-with-ico modal-title"><span class="ico-wrap gold" data-ico="gift"></span> O‘yinchoq va tilak</h3>
            <p class="muted small mt-4">O‘yinchoq tanlang: <b id="picked-label" class="gold-text">Oltin yulduz</b></p>
            <div id="ornament-picker" class="ornament-picker"></div>
            <label class="field">
                <span class="field-label field-label-row">Tilagingiz <span id="wish-counter" class="muted">0/240</span></span>
                <textarea id="wish-input" rows="3" maxlength="240" placeholder="2027-yil uchun samimiy tilak yozing..."></textarea>
            </label>
            <label class="switch-row">
                <input type="checkbox" id="wish-anon">
                <span class="switch" aria-hidden="true"></span>
                <span class="title-with-ico"><span class="ico-wrap" data-ico="userMask"></span> Ismsiz (sirli do‘st) bo‘lib yuborish</span>
            </label>
            <div class="place-mode" role="radiogroup" aria-label="Joylashuv">
                <label class="place-opt">
                    <input type="radio" name="place-mode" value="auto" checked>
                    <span class="place-opt-body"><span class="ico-wrap" data-ico="shuffle"></span><b>Avtomatik</b><small>Chiroyli joyga o‘zi osiladi</small></span>
                </label>
                <label class="place-opt">
                    <input type="radio" name="place-mode" value="manual">
                    <span class="place-opt-body"><span class="ico-wrap" data-ico="pointer"></span><b>O‘zim tanlayman</b><small>Archaga bosib joylang</small></span>
                </label>
            </div>
            <button id="submit-ornament-btn" class="btn btn-primary btn-block btn-lg" type="button">
                <span class="ico-wrap" data-ico="sparkles"></span> <span id="submit-ornament-label">Archaga osish</span>
            </button>
        </div>
    </div>

    <div id="toast" class="toast hidden" role="status" aria-live="polite"></div>

    <script src="/assets/icons.js?v=<?= $v ?>"></script>
    <script src="/assets/app.js?v=<?= $v ?>"></script>
</body>
</html>
