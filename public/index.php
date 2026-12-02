<?php
declare(strict_types=1);
$v = '20261202_2';
?><!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Tilakcha — Yangi Yil Archasi 🎄</title>
    <script src="https://telegram.org/js/telegram-web-app.js"></script>
    <link rel="stylesheet" href="/assets/app.css?v=<?= $v ?>">
</head>
<body>
    <canvas id="snow-canvas"></canvas>

    <!-- Garland lights -->
    <div class="garland" aria-hidden="true">
        <span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span><span></span>
        <span></span><span></span><span></span><span></span>
    </div>

    <div id="app" class="app-shell">
        <!-- Header -->
        <header class="topbar">
            <div class="brand">
                <span class="brand-icon">🎄</span>
                <div>
                    <div class="brand-title">Tilakcha</div>
                    <div class="brand-sub" id="header-sub">Yangi yil shukuhi 2027</div>
                </div>
            </div>
            <div class="topbar-actions">
                <button id="sound-toggle" class="icon-btn" title="Musiqa">🔇</button>
                <button id="my-tree-btn" class="pill-btn hidden">✨ Mening archam</button>
            </div>
        </header>

        <!-- Loading -->
        <div id="loading-view" class="center-card">
            <div class="spinner">🎄</div>
            <p>Archa tayyorlanmoqda...</p>
        </div>

        <!-- Subscription Gate -->
        <div id="sub-gate" class="center-card hidden">
            <div class="gate-emoji">📢</div>
            <h2>Homiy kanallarga obuna bo‘ling</h2>
            <p class="muted">Archalar va o‘yinni ochish uchun quyidagi kanallarga qo‘shiling:</p>
            <div id="sub-channels-list" class="stack-list"></div>
            <button id="sub-check-btn" class="primary-btn full-btn">✅ Obuna bo‘ldim, tekshirish</button>
        </div>

        <!-- Outside Telegram notice -->
        <div id="outside-tg" class="center-card hidden">
            <div class="gate-emoji">🤖</div>
            <h2>Telegram orqali oching</h2>
            <p class="muted">Bu Web App faqat Telegram ichida <b>@TilakchaBot</b> orqali ishlaydi.</p>
            <a href="https://t.me/TilakchaBot" class="primary-btn full-btn">🎄 @TilakchaBot ga o‘tish</a>
        </div>

        <!-- Main Views -->
        <main id="main-views" class="hidden">
            <!-- TAB 1: TREE -->
            <section id="tab-tree" class="tab-view active">
                <div class="tree-header-card glass">
                    <div>
                        <h1 id="tree-title">Mening Archam</h1>
                        <div class="level-row">
                            <span id="tree-level-badge" class="badge">1-daraja</span>
                            <span id="tree-count-label" class="muted">0 ta o‘yinchoq</span>
                        </div>
                    </div>
                    <button id="share-tree-btn" class="share-btn">📤 Ulashish</button>
                </div>

                <!-- Interactive SVG Christmas Tree -->
                <div class="tree-stage glass" id="tree-stage">
                    <svg viewBox="0 0 320 380" class="christmas-tree-svg" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <radialGradient id="starGlow" cx="50%" cy="50%" r="50%">
                                <stop offset="0%" stop-color="#fff7ae" stop-opacity="1"/>
                                <stop offset="100%" stop-color="#f59e0b" stop-opacity="0"/>
                            </radialGradient>
                            <linearGradient id="treeGrad1" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#22c55e"/>
                                <stop offset="100%" stop-color="#15803d"/>
                            </linearGradient>
                            <linearGradient id="treeGrad2" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#16a34a"/>
                                <stop offset="100%" stop-color="#166534"/>
                            </linearGradient>
                            <linearGradient id="treeGrad3" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stop-color="#15803d"/>
                                <stop offset="100%" stop-color="#0f5132"/>
                            </linearGradient>
                        </defs>
                        <!-- Shadow -->
                        <ellipse cx="160" cy="356" rx="95" ry="14" fill="rgba(0,0,0,0.35)"/>
                        <!-- Trunk -->
                        <rect x="142" y="305" width="36" height="48" rx="6" fill="#78350f"/>
                        <!-- Bottom Tier -->
                        <path d="M160 155 L42 315 Q160 335 278 315 Z" fill="url(#treeGrad3)"/>
                        <!-- Middle Tier -->
                        <path d="M160 95 L64 240 Q160 258 256 240 Z" fill="url(#treeGrad2)"/>
                        <!-- Top Tier -->
                        <path d="M160 40 L90 165 Q160 180 230 165 Z" fill="url(#treeGrad1)"/>
                        <!-- Garland ribbons -->
                        <path d="M108 150 Q160 175 212 150" fill="none" stroke="#fde047" stroke-width="3" stroke-dasharray="5 6" opacity="0.8"/>
                        <path d="M84 225 Q160 255 236 225" fill="none" stroke="#f87171" stroke-width="3.5" stroke-dasharray="6 7" opacity="0.85"/>
                        <path d="M62 298 Q160 330 258 298" fill="none" stroke="#60a5fa" stroke-width="4" stroke-dasharray="7 7" opacity="0.85"/>
                        <!-- Top Star -->
                        <circle cx="160" cy="34" r="24" fill="url(#starGlow)"/>
                        <polygon points="160,12 166,26 181,27 169,37 173,52 160,44 147,52 151,37 139,27 154,26" fill="#facc15" stroke="#fef08a" stroke-width="1.5"/>
                    </svg>
                    <div id="ornaments-layer" class="ornaments-layer"></div>
                </div>

                <!-- Primary Tree Actions -->
                <div class="action-row">
                    <button id="hang-ornament-btn" class="primary-btn full-btn">🎁 O‘yinchoq osish va tilak yozish</button>
                    <button id="share-story-btn" class="secondary-btn full-btn mt-12 hidden">📸 Telegram Story ga qo‘yish</button>
                </div>

                <!-- Wishes List -->
                <div class="glass section-card">
                    <div class="section-head">
                        <h3>💌 Archadagi tilaklar</h3>
                        <span id="wishes-count-pill" class="badge">0</span>
                    </div>
                    <div id="wishes-list" class="wishes-list">
                        <p class="muted center-text">Hozircha tilaklar yo‘q. Linkni do‘stlaringizga yuboring!</p>
                    </div>
                </div>
            </section>

            <!-- TAB 2: MINI-GAME -->
            <section id="tab-game" class="tab-view hidden">
                <div class="glass section-card">
                    <div class="section-head">
                        <div>
                            <h2>🎮 Sovg‘a Tutish</h2>
                            <p class="muted small">20 soniya ichida sovg‘alarni tutib rekord o‘rnating!</p>
                        </div>
                        <div class="record-box">
                            <span class="muted small">Rekord</span>
                            <strong id="game-best-score">0</strong>
                        </div>
                    </div>

                    <div class="game-hud">
                        <div class="hud-pill">🎯 Ball: <b id="game-score">0</b></div>
                        <div class="hud-pill">⏱ Vaqt: <b id="game-timer">20</b>s</div>
                    </div>

                    <div class="game-canvas-wrap">
                        <canvas id="game-canvas" width="340" height="400"></canvas>
                        <div id="game-overlay" class="game-overlay">
                            <div id="game-overlay-content">
                                <div class="gate-emoji">🎅🎁</div>
                                <h3>Tayyormisiz?</h3>
                                <p class="muted small">🎁 +10 | 🍊 +15 | ⭐ +25 | ❄️ -10 | 💣 -20</p>
                                <button id="start-game-btn" class="primary-btn">▶️ O‘yinni boshlash</button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- TAB 3: LEADERBOARD & PREDICTION -->
            <section id="tab-rank" class="tab-view hidden">
                <!-- 2027 Prediction Card -->
                <div class="glass section-card prediction-card">
                    <div class="section-head">
                        <div>
                            <h2>🔮 2027-yil Bashorati</h2>
                            <p class="muted small">Har kuni bitta sehrli quticha oching</p>
                        </div>
                    </div>
                    <div id="prediction-box" class="prediction-box">
                        <div class="prediction-gift" id="prediction-gift-icon">🎁</div>
                        <p id="prediction-text" class="prediction-text">2027-yilda sizni nima kutayotganini bilish uchun qutini oching!</p>
                        <div id="prediction-word" class="prediction-word hidden"></div>
                        <button id="open-prediction-btn" class="primary-btn">✨ Qutini ochish</button>
                    </div>
                </div>

                <!-- Leaderboard -->
                <div class="glass section-card">
                    <div class="section-head">
                        <h3>🏆 Top-20 Reyting</h3>
                        <div class="seg-btns">
                            <button class="seg-btn active" data-rank="players">🎮 Ballar</button>
                            <button class="seg-btn" data-rank="trees">🎄 Archalar</button>
                        </div>
                    </div>
                    <div id="leaderboard-list" class="rank-list">
                        <p class="muted center-text">Yuklanmoqda...</p>
                    </div>
                </div>
            </section>

            <!-- TAB 4: ADMIN PANEL (Visible only to ADMIN_IDS) -->
            <section id="tab-admin" class="tab-view hidden">
                <div class="glass section-card">
                    <div class="section-head">
                        <h2>⚙️ Admin Panel</h2>
                        <button id="admin-refresh-btn" class="pill-btn">🔄 Yangilash</button>
                    </div>
                    <div id="admin-stats-grid" class="stats-grid"></div>
                </div>

                <!-- Broadcast Builder -->
                <div class="glass section-card">
                    <h3>📢 Reklama Rassilkasi</h3>
                    <p class="muted small">Matn (HTML qo‘llaydi), rasm/video va tugma qo‘shib barchaga yuboring.</p>
                    <form id="broadcast-form" class="admin-form">
                        <textarea id="bc-text" rows="4" placeholder="Reklama matnini yozing (<b>qalin</b>, <i>kursiv</i> mumkin)..."></textarea>
                        <label class="file-label">
                            <span>📎 Rasm yoki Video (ixtiyoriy, max 25MB):</span>
                            <input type="file" id="bc-media" accept="image/*,video/mp4">
                        </label>
                        <div class="two-cols">
                            <input type="text" id="bc-btn-text" placeholder="Tugma matni (ixtiyoriy)">
                            <input type="url" id="bc-btn-url" placeholder="https://t.me/...">
                        </div>
                        <div class="two-cols">
                            <button type="button" id="bc-test-btn" class="secondary-btn">🧪 O‘zimga test</button>
                            <button type="button" id="bc-send-btn" class="primary-btn">🚀 Barchaga yuborish</button>
                        </div>
                    </form>
                    <div id="broadcast-history" class="stack-list mt-12"></div>
                </div>

                <!-- Sponsor Channels -->
                <div class="glass section-card">
                    <h3>📢 Majburiy Obuna Kanallari</h3>
                    <form id="channel-form" class="admin-form">
                        <input type="text" id="ch-id" placeholder="Kanal ID yoki @username (masalan: @kanalim)" required>
                        <input type="text" id="ch-title" placeholder="Tugma nomi (masalan: Yangiliklar kanali)" required>
                        <input type="url" id="ch-url" placeholder="Taklif havolasi (https://t.me/...)" required>
                        <button type="submit" class="primary-btn">➕ Kanal qo‘shish</button>
                    </form>
                    <div id="admin-channels-list" class="stack-list mt-12"></div>
                </div>

                <!-- Web App Banner -->
                <div class="glass section-card">
                    <h3>🖼 Web App Banneri</h3>
                    <form id="banner-form" class="admin-form">
                        <input type="text" id="bn-title" placeholder="Banner sarlavhasi" required>
                        <input type="text" id="bn-sub" placeholder="Qisqa izoh (ixtiyoriy)">
                        <input type="text" id="bn-btn" placeholder="Tugma matni (masalan: Kirish)" value="Ochish">
                        <input type="url" id="bn-url" placeholder="Havola (https://...)" required>
                        <label class="file-label">
                            <span>🖼 Banner rasmi (ixtiyoriy):</span>
                            <input type="file" id="bn-image" accept="image/*">
                        </label>
                        <button type="submit" class="primary-btn">💾 Bannerni saqlash</button>
                    </form>
                    <div id="admin-banners-list" class="stack-list mt-12"></div>
                </div>
            </section>
        </main>

        <!-- Sponsor Banner inside Web App -->
        <div id="webapp-banner" class="webapp-banner glass hidden">
            <img id="banner-img" src="" alt="" class="hidden">
            <div class="banner-body">
                <div id="banner-title" class="banner-title"></div>
                <div id="banner-sub" class="banner-sub muted small"></div>
            </div>
            <button id="banner-cta" class="pill-btn accent">Ochish</button>
        </div>

        <!-- Bottom Navigation -->
        <nav id="bottom-nav" class="bottom-nav hidden">
            <button class="nav-item active" data-tab="tab-tree"><span>🎄</span><small>Archa</small></button>
            <button class="nav-item" data-tab="tab-game"><span>🎮</span><small>O‘yin</small></button>
            <button class="nav-item" data-tab="tab-rank"><span>🏆</span><small>Reyting</small></button>
            <button class="nav-item hidden" id="nav-admin-btn" data-tab="tab-admin"><span>⚙️</span><small>Admin</small></button>
        </nav>
    </div>

    <!-- Modal: View Wish -->
    <div id="wish-modal" class="modal hidden">
        <div class="modal-card glass">
            <button class="modal-close" data-close="wish-modal">✕</button>
            <div id="wm-emoji" class="wm-emoji">🎁</div>
            <h3 id="wm-author">Do‘st</h3>
            <p id="wm-date" class="muted small"></p>
            <div id="wm-message" class="wm-message"></div>
            <button id="wm-share-btn" class="primary-btn full-btn mt-12">🎄 Men ham archa yarataman</button>
        </div>
    </div>

    <!-- Modal: Hang Ornament -->
    <div id="add-modal" class="modal hidden">
        <div class="modal-card glass">
            <button class="modal-close" data-close="add-modal">✕</button>
            <h3>🎁 O‘yinchoq va tilak qo‘shish</h3>
            <p class="muted small">O‘yinchoq tanlang va samimiy tilak yozing:</p>
            <div id="ornament-picker" class="ornament-picker"></div>
            <textarea id="wish-input" rows="3" maxlength="240" placeholder="2027-yil uchun tilagingizni yozing..."></textarea>
            <label class="checkbox-row">
                <input type="checkbox" id="wish-anon">
                <span>🎭 Ismsiz (sirli do‘st) bo‘lib yuborish</span>
            </label>
            <button id="submit-ornament-btn" class="primary-btn full-btn">✨ Archaga osish</button>
        </div>
    </div>

    <div id="toast" class="toast hidden"></div>

    <script src="/assets/app.js?v=<?= $v ?>"></script>
</body>
</html>
