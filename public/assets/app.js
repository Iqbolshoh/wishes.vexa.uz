(() => {
    'use strict';

    const tg = window.Telegram && window.Telegram.WebApp ? window.Telegram.WebApp : null;
    const ICONS = window.UI_ICONS || {};
    const ornIcon = window.renderOrnamentIcon || (() => '');
    const $ = (id) => document.getElementById(id);
    const root = document.documentElement;

    const state = {
        initData: tg ? tg.initData : '',
        me: null,
        tree: null,
        ornamentTypes: {},
        selectedOrnament: 'star',
        placeMode: 'auto',
        placing: null,
        banner: null,
        leaderboard: { top_players: [], top_trees: [] },
        rankMode: 'players',
        adminPollTimer: null,
        soundOn: false,
        audioCtx: null,
        melodyTimer: null,
        viewportH: window.innerHeight,
    };

    /* ------------------------------------------------------------------
       Helpers
       ------------------------------------------------------------------ */
    const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
    const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
    const fmt = (n) => String(Number(n) || 0).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // Server-side copy (errors, predictions) may carry emoji; the UI never shows them.
    function cleanText(str) {
        return String(str ?? '')
            .replace(/[\p{Extended_Pictographic}\u{FE0F}\u{200D}\u{20E3}\u{1F1E6}-\u{1F1FF}]/gu, '')
            .replace(/\s{2,}/g, ' ')
            .trim();
    }

    const MONTHS = ['yan', 'fev', 'mar', 'apr', 'may', 'iyn', 'iyl', 'avg', 'sen', 'okt', 'noy', 'dek'];
    function formatDate(s) {
        const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
        if (!m) return '';
        return `${Number(m[3])}-${MONTHS[Number(m[2]) - 1]}, ${m[4]}:${m[5]}`;
    }

    function firstLetter(name) {
        const ch = Array.from(cleanText(name) || '?')[0] || '?';
        return ch.toUpperCase();
    }

    const AVATAR_GRADS = [
        ['#ef4444', '#b91c1c'], ['#f59e0b', '#b45309'], ['#10b981', '#047857'],
        ['#3b82f6', '#1d4ed8'], ['#a855f7', '#7e22ce'], ['#ec4899', '#be185d'], ['#14b8a6', '#0f766e'],
    ];
    function avatarStyle(seed) {
        let h = 0;
        for (const c of String(seed)) h = (h * 31 + c.codePointAt(0)) >>> 0;
        const [a, b] = AVATAR_GRADS[h % AVATAR_GRADS.length];
        return `background:linear-gradient(135deg,${a},${b})`;
    }

    function hydrateStaticIcons(scope = document) {
        scope.querySelectorAll('[data-ico]').forEach((el) => {
            const key = el.dataset.ico;
            if (ICONS[key]) el.innerHTML = ICONS[key];
        });
    }

    const TOAST_ICONS = { info: 'info', error: 'alert', success: 'checkCircle' };
    function showToast(msg, type = 'info') {
        const el = $('toast');
        const text = cleanText(msg) || 'Xatolik yuz berdi';
        el.className = `toast ${type}`;
        el.innerHTML = `${ICONS[TOAST_ICONS[type]] || ''}<span></span>`;
        el.querySelector('span').textContent = text;
        clearTimeout(el._t);
        el._t = setTimeout(() => el.classList.add('hidden'), 2800);
    }

    function haptic(type = 'light') {
        try {
            if (type === 'success' || type === 'error' || type === 'warning') {
                tg?.HapticFeedback?.notificationOccurred(type);
            } else if (type === 'select') {
                tg?.HapticFeedback?.selectionChanged();
            } else {
                tg?.HapticFeedback?.impactOccurred(type);
            }
        } catch (_) {}
    }

    function confirmAsk(msg) {
        return new Promise((resolve) => {
            if (typeof tg?.showConfirm === 'function' && tg.isVersionAtLeast?.('6.2')) {
                tg.showConfirm(msg, (ok) => resolve(Boolean(ok)));
            } else {
                resolve(window.confirm(msg));
            }
        });
    }

    async function apiFetch(url, options = {}) {
        const headers = new Headers(options.headers || {});
        headers.set('X-Telegram-Init-Data', state.initData);
        const res = await fetch(url, { ...options, headers });
        const data = await res.json().catch(() => ({ ok: false, error: 'Server javobi notöğri' }));
        if (!res.ok || data.ok === false) {
            throw new Error(cleanText(data.error) || 'Xatolik yuz berdi');
        }
        return data;
    }

    const postJson = (url, body) => apiFetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    });

    /* ------------------------------------------------------------------
       Telegram viewport, safe areas and theme
       ------------------------------------------------------------------ */
    function applyViewport() {
        const h = (tg && (tg.viewportStableHeight || tg.viewportHeight)) || window.innerHeight;
        state.viewportH = h;
        root.style.setProperty('--app-h', `${Math.round(h)}px`);
        if (tg) {
            const sa = tg.safeAreaInset || {};
            const ca = tg.contentSafeAreaInset || {};
            const full = Boolean(tg.isFullscreen);
            root.style.setProperty('--tg-top', `${full ? (sa.top || 0) + (ca.top || 0) : 0}px`);
            root.style.setProperty('--tg-bottom', `${(sa.bottom || 0) + (ca.bottom || 0)}px`);
        }
    }

    function setupTelegram() {
        if (!tg) return;
        tg.ready();
        tg.expand();
        try {
            if (tg.isVersionAtLeast?.('6.1')) {
                tg.setHeaderColor('#0c2a4a');
                tg.setBackgroundColor('#071a31');
            }
            if (tg.isVersionAtLeast?.('7.10') && typeof tg.setBottomBarColor === 'function') {
                tg.setBottomBarColor('#061120');
            }
        } catch (_) {}
        ['viewportChanged', 'safeAreaChanged', 'contentSafeAreaChanged', 'fullscreenChanged'].forEach((ev) => {
            try { tg.onEvent(ev, applyViewport); } catch (_) {}
        });
    }

    function setVerticalSwipes(enabled) {
        try {
            if (!tg?.isVersionAtLeast?.('7.7')) return;
            if (enabled) tg.enableVerticalSwipes(); else tg.disableVerticalSwipes();
        } catch (_) {}
    }

    // Keep content clear of the fixed bottom nav + sponsor banner.
    function measureStack() {
        const nav = $('bottom-nav');
        const navH = nav.classList.contains('hidden') ? 0 : nav.offsetHeight;
        root.style.setProperty('--nav-h', `${navH}px`);
        root.style.setProperty('--stack-h', `${navH ? navH + 8 : 0}px`);
    }

    /* ------------------------------------------------------------------
       Snowfall background (DPR-aware, paused when hidden)
       ------------------------------------------------------------------ */
    function startSnow() {
        const canvas = $('snow-canvas');
        const ctx = canvas.getContext('2d');
        let w = 0, h = 0, flakes = [], last = 0;

        function resize() {
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            w = window.innerWidth;
            h = window.innerHeight;
            canvas.width = Math.round(w * dpr);
            canvas.height = Math.round(h * dpr);
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            const count = clamp(Math.round((w * h) / 9000), 30, 90);
            flakes = Array.from({ length: count }, () => ({
                x: Math.random() * w,
                y: Math.random() * h,
                r: 0.8 + Math.random() * 2.4,
                s: 18 + Math.random() * 42,
                d: Math.random() * Math.PI * 2,
                o: 0.35 + Math.random() * 0.55,
            }));
        }
        resize();
        window.addEventListener('resize', resize);

        function tick(t) {
            const dt = Math.min(0.05, (t - last) / 1000 || 0.016);
            last = t;
            if (!document.hidden) {
                ctx.clearRect(0, 0, w, h);
                for (const f of flakes) {
                    f.y += f.s * dt;
                    f.d += dt * 0.9;
                    f.x += Math.sin(f.d) * 12 * dt;
                    if (f.y > h + 4) { f.y = -4; f.x = Math.random() * w; }
                    ctx.globalAlpha = f.o;
                    ctx.fillStyle = '#ffffff';
                    ctx.beginPath();
                    ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                    ctx.fill();
                }
                ctx.globalAlpha = 1;
            }
            requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
    }

    /* ------------------------------------------------------------------
       Music (soft synth Jingle Bells)
       ------------------------------------------------------------------ */
    function toggleSound() {
        state.soundOn = !state.soundOn;
        const btn = $('sound-toggle');
        btn.innerHTML = state.soundOn ? ICONS.volumeOn : ICONS.volumeOff;
        btn.classList.toggle('on', state.soundOn);
        haptic('select');
        if (!state.soundOn) {
            clearInterval(state.melodyTimer);
            state.melodyTimer = null;
            return;
        }
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (!AudioCtx) return;
        if (!state.audioCtx) state.audioCtx = new AudioCtx();
        if (state.audioCtx.state === 'suspended') state.audioCtx.resume();

        const notes = [
            659.25, 659.25, 659.25, 0, 659.25, 659.25, 659.25, 0,
            659.25, 783.99, 523.25, 587.33, 659.25, 0, 0, 0,
            698.46, 698.46, 698.46, 698.46, 698.46, 659.25, 659.25, 659.25,
            659.25, 587.33, 587.33, 659.25, 587.33, 783.99, 0, 0,
        ];
        let idx = 0;
        const playNote = () => {
            if (!state.soundOn) return;
            const freq = notes[idx++ % notes.length];
            if (!freq) return;
            const ac = state.audioCtx;
            const osc = ac.createOscillator();
            const gain = ac.createGain();
            osc.type = 'triangle';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.03, ac.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.0008, ac.currentTime + 0.34);
            osc.connect(gain);
            gain.connect(ac.destination);
            osc.start();
            osc.stop(ac.currentTime + 0.35);
        };
        playNote();
        clearInterval(state.melodyTimer);
        state.melodyTimer = setInterval(playNote, 320);
    }

    /* ------------------------------------------------------------------
       Sharing
       ------------------------------------------------------------------ */
    const SHARE_TEXT = 'Mening Yangi yil arçamga öyinçoq osib, 2027-yil uçun tilagingizni yozib qoldiring!';

    function shareLink(url, text) {
        haptic('medium');
        const full = `https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(text)}`;
        if (tg && typeof tg.openTelegramLink === 'function') {
            tg.openTelegramLink(full);
        } else {
            window.open(full, '_blank');
        }
        try { navigator.clipboard?.writeText(url); } catch (_) {}
    }

    // Public invite page: its link preview shows the owner's personal card.
    function inviteUrl(ownerId) {
        const id = Number(ownerId);
        if (!id) return '';
        const n = state.tree && Number(state.tree.owner.telegram_id) === id ? state.tree.total_ornaments : null;
        return `${window.location.origin}/t/${id}${n !== null ? `?n=${n}` : ''}`;
    }

    // Sends a card (photo + caption + buttons) to any chat/group via
    // Telegram.WebApp.shareMessage (Bot API 8.0). Older clients get a link
    // whose preview shows the same personal card.
    async function shareCard(kind, ownerId, fallbackText = SHARE_TEXT) {
        haptic('medium');
        const canShareMessage = tg && typeof tg.shareMessage === 'function' && tg.isVersionAtLeast?.('8.0');
        if (canShareMessage) {
            try {
                const res = await postJson('/api/share.php', { kind, owner_id: Number(ownerId) || undefined });
                tg.shareMessage(res.id, (sent) => {
                    if (sent) {
                        haptic('success');
                        showToast(kind === 'greet' ? 'Tabrik yuborildi!' : 'Taklif yuborildi!', 'success');
                    }
                });
                return;
            } catch (err) {
                showToast(err.message, 'error');
            }
        }
        shareLink(inviteUrl(ownerId || state.me?.telegram_id), fallbackText);
    }

    function shareTreeSmart(ownerId, url, text) {
        shareCard('invite', ownerId, text);
    }

    function shareGreeting() {
        shareCard('greet', state.me?.telegram_id, 'Yangi yilingiz bilan! Mening arçamga öyinçoq osib, 2027-yil uçun tilagingizni yozib qoldiring!');
    }

    function openExternal(url) {
        // Only web links are opened (a javascript: or data: URL would run in this page).
        if (!/^https?:\/\//i.test(String(url || ''))) return;
        if (tg && url.startsWith('https://t.me/')) {
            tg.openTelegramLink(url);
        } else if (tg && typeof tg.openLink === 'function') {
            tg.openLink(url);
        } else {
            window.open(url, '_blank');
        }
    }

    /* ------------------------------------------------------------------
       Back button & modals
       ------------------------------------------------------------------ */
    const isOpen = (id) => !$(id).classList.contains('hidden');

    function openModal(id) {
        $(id).classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        syncBackButton();
    }

    function closeModal(id) {
        $(id).classList.add('hidden');
        if (!isOpen('wish-modal') && !isOpen('add-modal')) document.body.style.overflow = '';
        syncBackButton();
    }

    function syncBackButton() {
        if (!tg?.BackButton) return;
        const modalOpen = isOpen('wish-modal') || isOpen('add-modal');
        const viewingOtherTree = Boolean(state.tree && !state.tree.owner.is_self);
        if (modalOpen || state.placing || viewingOtherTree) tg.BackButton.show();
        else tg.BackButton.hide();
    }

    if (tg?.BackButton) {
        tg.BackButton.onClick(() => {
            if (isOpen('wish-modal')) return closeModal('wish-modal');
            if (isOpen('add-modal')) return closeModal('add-modal');
            if (state.placing) return cancelPlacing();
            if (state.tree && !state.tree.owner.is_self) switchToMyTree();
        });
    }

    /* ------------------------------------------------------------------
       Subscription gate & banner
       ------------------------------------------------------------------ */
    function renderSubscriptionGate(channels) {
        $('loading-view').classList.add('hidden');
        $('main-views').classList.add('hidden');
        $('bottom-nav').classList.add('hidden');
        $('sub-gate').classList.remove('hidden');
        measureStack();

        const list = $('sub-channels-list');
        list.innerHTML = channels.map((ch) => `
            <button class="btn btn-ghost btn-block sub-link-btn" type="button" data-url="${escapeHtml(ch.invite_url)}">
                <span class="sub-link-name"><span class="ico-wrap gold">${ICONS.megaphone}</span>${escapeHtml(ch.title)}</span>
                <span class="badge badge-gold">Obuna ${ICONS.chevronRight}</span>
            </button>
        `).join('');
        list.querySelectorAll('.sub-link-btn').forEach((btn) => {
            btn.addEventListener('click', () => openExternal(btn.dataset.url));
        });
    }

    function renderBanner() {
        const b = state.banner;
        const box = $('webapp-banner');
        if (!b) {
            box.classList.add('hidden');
            measureStack();
            return;
        }
        box.classList.remove('hidden');
        $('banner-title').textContent = cleanText(b.title);
        $('banner-sub').textContent = cleanText(b.subtitle || '');
        $('banner-sub').classList.toggle('hidden', !b.subtitle);
        $('banner-cta').textContent = cleanText(b.button_text) || 'Ochish';
        const img = $('banner-img');
        if (b.image_url) {
            img.src = b.image_url;
            img.classList.remove('hidden');
            $('banner-fallback-ico').classList.add('hidden');
        } else {
            img.classList.add('hidden');
            $('banner-fallback-ico').classList.remove('hidden');
        }
        box.onclick = () => {
            postJson('/api/banner_click.php', { id: b.id }).catch(() => {});
            openExternal(b.target_url);
        };
        measureStack();
    }

    /* ------------------------------------------------------------------
       Tree
       ------------------------------------------------------------------ */
    const LEVEL_FLOORS = [0, 0, 5, 15, 30];
    // Tier silhouettes in tree-svg viewBox units (320x380): apex y, base y, base half-width.
    const TIERS = [
        { apex: 38, base: 150, half: 66 },
        { apex: 92, base: 236, half: 96 },
        { apex: 150, base: 318, half: 124 },
    ];
    // Backend clamps pos_x to 18..82 and pos_y to 20..84 (percent).
    const POS_BOUNDS = { x0: 18, x1: 82, y0: 20, y1: 84 };

    function insideTree(px, py, margin = 8) {
        if (px < POS_BOUNDS.x0 || px > POS_BOUNDS.x1 || py < POS_BOUNDS.y0 || py > POS_BOUNDS.y1) return false;
        const x = (px / 100) * 320;
        const y = (py / 100) * 380;
        return TIERS.some((t) => {
            if (y < t.apex + 10 || y > t.base - 2) return false;
            const half = ((y - t.apex) / (t.base - t.apex)) * t.half;
            return Math.abs(x - 160) <= half - margin;
        });
    }

    function autoCoordinates() {
        const existing = (state.tree?.ornaments || []).map((o) => ({ x: o.pos_x * 3.2, y: o.pos_y * 3.8 }));
        let best = null;
        let bestScore = -1;
        for (let i = 0; i < 400 && (best === null || i < 60); i++) {
            const px = POS_BOUNDS.x0 + Math.random() * (POS_BOUNDS.x1 - POS_BOUNDS.x0);
            const py = 24 + Math.random() * (POS_BOUNDS.y1 - 26);
            if (!insideTree(px, py, 12)) continue;
            const x = px * 3.2, y = py * 3.8;
            let score = 999;
            for (const e of existing) score = Math.min(score, Math.hypot(e.x - x, e.y - y));
            score += Math.random() * 6;
            if (score > bestScore) { bestScore = score; best = { px, py }; }
        }
        if (!best) best = { px: 50, py: 60 };
        return { pos_x: Number(best.px.toFixed(1)), pos_y: Number(best.py.toFixed(1)) };
    }

    function buildBulbs() {
        const g = $('tree-bulbs');
        if (!g || g.childElementCount) return;
        const colors = ['#fde047', '#f87171', '#4ade80', '#7dd3fc', '#f0abfc'];
        const ns = 'http://www.w3.org/2000/svg';
        let ci = 0;
        document.querySelectorAll('#tree-svg .garland-path').forEach((path, row) => {
            const len = path.getTotalLength();
            const count = 6 + row * 2;
            for (let k = 0; k < count; k++) {
                const p = path.getPointAtLength(((k + 0.5) / count) * len);
                const color = colors[ci++ % colors.length];
                const delay = `${((k * 0.37 + row * 0.5) % 2.2).toFixed(2)}s`;
                const halo = document.createElementNS(ns, 'circle');
                halo.setAttribute('class', 'bulb-halo');
                halo.setAttribute('cx', p.x.toFixed(1));
                halo.setAttribute('cy', p.y.toFixed(1));
                halo.setAttribute('r', '7');
                halo.setAttribute('fill', color);
                halo.setAttribute('filter', 'url(#tr-blur)');
                halo.style.animationDelay = delay;
                const bulb = document.createElementNS(ns, 'circle');
                bulb.setAttribute('class', 'bulb');
                bulb.setAttribute('cx', p.x.toFixed(1));
                bulb.setAttribute('cy', p.y.toFixed(1));
                bulb.setAttribute('r', '3.4');
                bulb.setAttribute('fill', color);
                bulb.style.animationDelay = delay;
                g.append(halo, bulb);
            }
        });
    }

    function renderLevel(tree) {
        const lvl = tree.level.level;
        const count = tree.total_ornaments;
        $('tree-stage').dataset.level = String(lvl);
        $('tree-level-text').textContent = `${lvl}-daraja · ${cleanText(tree.level.title)}`;
        const fill = $('lp-fill');
        const caption = $('lp-caption');
        if (tree.level.next_at) {
            const floor = LEVEL_FLOORS[lvl] || 0;
            const pct = clamp(((count - floor) / (tree.level.next_at - floor)) * 100, 3, 100);
            fill.style.width = `${pct}%`;
            caption.textContent = `${lvl + 1}-darajagaça yana ${tree.level.next_at - count} ta öyinçoq`;
        } else {
            fill.style.width = '100%';
            caption.textContent = 'Eng yuqori daraja — afsonaviy arça!';
        }
    }

    function renderTree(tree, opts = {}) {
        state.tree = tree;
        const isSelf = tree.owner.is_self;
        const ownerName = cleanText(tree.owner.first_name) || 'Döst';
        $('tree-title').textContent = isSelf ? 'Mening arçam' : `${ownerName}ning arçasi`;
        $('tree-count-label').textContent = `${fmt(tree.total_ornaments)} ta öyinçoq`;
        $('wishes-count-pill').textContent = fmt(tree.total_ornaments);
        $('my-tree-btn').classList.toggle('hidden', isSelf);
        $('share-story-btn').classList.toggle('hidden', !isSelf || typeof tg?.shareToStory !== 'function');
        $('hang-label').textContent = isSelf ? 'Bezak va tilak qöşiş' : 'Öyinçoq osib, tilak yoziş';
        renderLevel(tree);
        syncBackButton();

        const layer = $('ornaments-layer');
        layer.innerHTML = '';
        tree.ornaments.forEach((o, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `ornament-item${o.is_mine ? ' mine' : ''}${o.id === opts.freshId ? ' fresh' : ''}`;
            btn.style.left = `${o.pos_x}%`;
            btn.style.top = `${o.pos_y}%`;
            btn.style.animationDelay = o.id === opts.freshId ? '' : `${-((idx * 0.53) % 3.4).toFixed(2)}s`;
            btn.innerHTML = ornIcon(o.ornament_type);
            btn.setAttribute('aria-label', `${o.author_name} tilagi`);
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                if (state.placing) return;
                btn.classList.add('pop');
                haptic('light');
                setTimeout(() => {
                    btn.classList.remove('pop');
                    openWishModal(o);
                }, 160);
            });
            layer.appendChild(btn);
        });

        const list = $('wishes-list');
        if (!tree.ornaments.length) {
            list.innerHTML = `
                <div class="empty-state">
                    <div class="hero-icon-badge">${ICONS.gift}</div>
                    <p>${isSelf ? 'Hozirça tilaklar yöq. Havolani döstlaringizga yuboring!' : 'Birinçi bölib öyinçoq osib, tilak yozib keting!'}</p>
                </div>`;
            return;
        }
        list.innerHTML = tree.ornaments.map((o) => `
            <button class="wish-card" type="button" data-oid="${o.id}">
                <span class="wish-orn">${ornIcon(o.ornament_type)}</span>
                <span class="wish-main">
                    <span class="wish-card-top">
                        <span class="wish-author">${escapeHtml(o.author_name)}</span>
                        <span class="wish-date">${escapeHtml(formatDate(o.created_at))}</span>
                    </span>
                    <span class="wish-card-text">${escapeHtml(o.message)}</span>
                </span>
            </button>
        `).join('');
        list.querySelectorAll('.wish-card').forEach((card) => {
            card.addEventListener('click', () => {
                const found = tree.ornaments.find((x) => x.id === Number(card.dataset.oid));
                if (found) openWishModal(found);
            });
        });
    }

    function openWishModal(o) {
        const wrap = $('wm-emoji');
        wrap.innerHTML = ornIcon(o.ornament_type);
        wrap.style.animation = 'none';
        void wrap.offsetWidth;
        wrap.style.animation = '';
        $('wm-author').textContent = o.author_name;
        $('wm-date').textContent = formatDate(o.created_at);
        $('wm-message').textContent = o.message;
        const btn = $('wm-share-btn');
        if (state.tree?.owner.is_self) {
            btn.innerHTML = `${ICONS.share} Arçamni döstlarga yuboriş`;
            btn.onclick = () => {
                closeModal('wish-modal');
                shareTreeSmart(state.me.telegram_id, state.me.my_share_url, SHARE_TEXT);
            };
        } else {
            btn.innerHTML = `${ICONS.tree} Öz arçamga ötiş`;
            btn.onclick = () => {
                closeModal('wish-modal');
                switchToMyTree();
            };
        }
        openModal('wish-modal');
    }

    function updatePickedLabel() {
        const info = state.ornamentTypes[state.selectedOrnament];
        $('picked-label').textContent = info ? cleanText(info.label) : '';
    }

    function updateSubmitLabel() {
        $('submit-ornament-label').textContent = state.placeMode === 'manual' ? 'Joyini tanlaş' : 'Arçaga osiş';
    }

    function openAddOrnamentModal() {
        if (!state.tree) return;
        haptic('light');
        const picker = $('ornament-picker');
        const entries = Object.entries(state.ornamentTypes);
        if (!state.ornamentTypes[state.selectedOrnament]) {
            state.selectedOrnament = entries[0]?.[0] || 'star';
        }
        picker.innerHTML = entries.map(([key, info]) => `
            <button type="button" class="pick-item ${key === state.selectedOrnament ? 'selected' : ''}" data-type="${key}" aria-label="${escapeHtml(cleanText(info.label))}">
                ${ornIcon(key)}
            </button>
        `).join('');
        picker.querySelectorAll('.pick-item').forEach((btn) => {
            btn.addEventListener('click', () => {
                state.selectedOrnament = btn.dataset.type;
                picker.querySelectorAll('.pick-item').forEach((x) => x.classList.toggle('selected', x === btn));
                updatePickedLabel();
                haptic('select');
            });
        });
        updatePickedLabel();
        $('wish-input').value = '';
        $('wish-counter').textContent = '0/240';
        $('wish-anon').checked = false;
        document.querySelectorAll('input[name="place-mode"]').forEach((r) => { r.checked = r.value === state.placeMode; });
        updateSubmitLabel();
        openModal('add-modal');
    }

    function readWishForm() {
        const msg = $('wish-input').value.trim();
        if (msg.length < 2) {
            showToast('Kamida 2 ta belgi yozing', 'error');
            $('wish-input').focus();
            return null;
        }
        return { ornament_type: state.selectedOrnament, message: msg, is_anonymous: $('wish-anon').checked };
    }

    function submitOrnament() {
        const form = readWishForm();
        if (!form) return;
        if (state.placeMode === 'manual') {
            closeModal('add-modal');
            enterPlacing(form);
            return;
        }
        postOrnament(form, autoCoordinates(), $('submit-ornament-btn'));
    }

    async function postOrnament(form, coords, btn) {
        if (btn) btn.disabled = true;
        try {
            const ownerId = state.tree.owner.telegram_id;
            const before = new Set(state.tree.ornaments.map((o) => o.id));
            const res = await postJson('/api/ornament.php', { owner_telegram_id: ownerId, ...form, ...coords });
            closeModal('add-modal');
            const fresh = res.tree.ornaments.find((o) => !before.has(o.id) && o.is_mine);
            renderTree(res.tree, { freshId: fresh?.id });
            if (fresh) floatLabel(fresh.pos_x, fresh.pos_y, '+1 tilak');
            haptic('success');
            showToast('Öyinçoq va tilak osildi!', 'success');
            $('tree-stage').scrollIntoView({ behavior: 'smooth', block: 'center' });
        } catch (err) {
            haptic('error');
            showToast(err.message, 'error');
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function floatLabel(px, py, text) {
        const el = document.createElement('span');
        el.className = 'float-label';
        el.style.left = `${px}%`;
        el.style.top = `${py - 6}%`;
        el.textContent = text;
        $('tree-canvas').appendChild(el);
        setTimeout(() => el.remove(), 1200);
    }

    /* Manual placement: tap on the tree to choose the ornament spot */
    function enterPlacing(form) {
        state.placing = form;
        const stage = $('tree-stage');
        stage.classList.add('placing');
        $('place-hint').classList.remove('hidden');
        const ghost = $('place-ghost');
        ghost.innerHTML = ornIcon(form.ornament_type);
        ghost.classList.add('hidden');
        showTab('tab-tree');
        stage.scrollIntoView({ behavior: 'smooth', block: 'center' });
        syncBackButton();
        haptic('medium');
    }

    function cancelPlacing() {
        state.placing = null;
        $('tree-stage').classList.remove('placing');
        $('place-hint').classList.add('hidden');
        $('place-ghost').classList.add('hidden');
        syncBackButton();
    }

    function pointToPercent(e) {
        const rect = $('tree-canvas').getBoundingClientRect();
        return {
            px: ((e.clientX - rect.left) / rect.width) * 100,
            py: ((e.clientY - rect.top) / rect.height) * 100,
        };
    }

    function initPlacement() {
        const canvas = $('tree-canvas');
        const ghost = $('place-ghost');
        canvas.addEventListener('pointermove', (e) => {
            if (!state.placing) return;
            const { px, py } = pointToPercent(e);
            ghost.style.left = `${px}%`;
            ghost.style.top = `${py}%`;
            ghost.style.opacity = insideTree(px, py) ? '1' : '0.35';
            ghost.classList.remove('hidden');
        });
        canvas.addEventListener('click', (e) => {
            if (!state.placing) return;
            const { px, py } = pointToPercent(e);
            if (!insideTree(px, py)) {
                haptic('warning');
                showToast('Arçaning yaşil qismiga bosing');
                return;
            }
            const form = state.placing;
            cancelPlacing();
            postOrnament(form, { pos_x: Number(px.toFixed(1)), pos_y: Number(py.toFixed(1)) });
        });
        $('place-cancel-btn').onclick = cancelPlacing;
    }

    async function switchToMyTree() {
        if (!state.me) return;
        cancelPlacing();
        try {
            const res = await apiFetch(`/api/tree.php?owner_id=${state.me.telegram_id}`);
            renderTree(res.tree);
            showTab('tab-tree');
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    if (typeof CanvasRenderingContext2D !== 'undefined' && !CanvasRenderingContext2D.prototype.roundRect) {
        CanvasRenderingContext2D.prototype.roundRect = function roundRect(x, y, w, h, r) {
            const rr = Math.min(Number(r) || 0, w / 2, h / 2);
            this.moveTo(x + rr, y);
            this.arcTo(x + w, y, x + w, y + h, rr);
            this.arcTo(x + w, y + h, x, y + h, rr);
            this.arcTo(x, y + h, x, y, rr);
            this.arcTo(x, y, x + w, y, rr);
            this.closePath();
        };
    }

    /* ------------------------------------------------------------------
       Mini-game "Sovg'a tutish" — DPR-sharp canvas, time-based physics
       ------------------------------------------------------------------ */
    const GAME_DURATION = 20;
    const ITEM_TYPES = [
        { kind: 'gift', pts: 10, w: 40, color: '#f87171' },
        { kind: 'mandarin', pts: 15, w: 25, color: '#fb923c' },
        { kind: 'star', pts: 25, w: 12, color: '#fde047' },
        { kind: 'ice', pts: -10, w: 13, color: '#7dd3fc' },
        { kind: 'bomb', pts: -20, w: 10, color: '#94a3b8' },
    ];

    const game = {
        running: false, score: 0, elapsed: 0, shownSec: GAME_DURATION,
        items: [], floats: [], parts: [], stars: [],
        playerX: 0, targetX: 0, tilt: 0, w: 0, h: 0, s: 1, dpr: 1,
        raf: null, last: 0, spawnAcc: 0, ctx: null,
    };

    function sizeGame() {
        const wrap = $('game-canvas-wrap');
        const canvas = $('game-canvas');
        const w = wrap.clientWidth;
        if (!w) return;
        const top = wrap.getBoundingClientRect().top + window.scrollY;
        const stack = parseFloat(getComputedStyle(root).getPropertyValue('--stack-h')) || 80;
        // Fill the space above the floating nav, but keep a pleasant portrait shape.
        const avail = state.viewportH - top - stack - 24;
        const h = Math.round(clamp(avail, 220, Math.min(560, w * 1.5)));
        const dpr = Math.min(window.devicePixelRatio || 1, 3);
        const ratio = game.w ? game.playerX / game.w : 0.5;
        canvas.style.height = `${h}px`;
        canvas.width = Math.round(w * dpr);
        canvas.height = Math.round(h * dpr);
        game.ctx = canvas.getContext('2d');
        game.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        game.w = w;
        game.h = h;
        game.dpr = dpr;
        game.s = clamp(w / 340, 0.85, 1.35);
        game.playerX = game.targetX = ratio * w;
        game.stars = Array.from({ length: Math.round(w * h / 4500) }, () => ({
            x: Math.random() * w, y: Math.random() * h * 0.8, r: 0.5 + Math.random() * 1.3, p: Math.random() * 6,
        }));
        if (!game.running) drawGame(0);
    }

    function starPath(ctx, R, r) {
        ctx.beginPath();
        for (let i = 0; i < 10; i++) {
            const rad = i % 2 === 0 ? R : r;
            const ang = (Math.PI / 5) * i - Math.PI / 2;
            ctx[i === 0 ? 'moveTo' : 'lineTo'](Math.cos(ang) * rad, Math.sin(ang) * rad);
        }
        ctx.closePath();
    }

    function drawItem(ctx, it, t) {
        const s = game.s;
        ctx.save();
        ctx.translate(it.x, it.y);
        ctx.scale(s, s);
        ctx.rotate(it.rot);
        if (it.kind === 'gift') {
            ctx.fillStyle = '#dc2626';
            ctx.beginPath(); ctx.roundRect(-14, -10, 28, 24, 4); ctx.fill();
            ctx.fillStyle = '#ef4444';
            ctx.beginPath(); ctx.roundRect(-16, -14, 32, 8, 3); ctx.fill();
            ctx.fillStyle = '#fcd34d';
            ctx.fillRect(-3, -14, 6, 28);
            ctx.beginPath();
            ctx.ellipse(-6, -17, 6, 4, -0.5, 0, Math.PI * 2);
            ctx.ellipse(6, -17, 6, 4, 0.5, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = 'rgba(255,255,255,0.18)';
            ctx.fillRect(-11, -6, 4, 16);
        } else if (it.kind === 'mandarin') {
            const g = ctx.createRadialGradient(-4, -3, 2, 0, 2, 14);
            g.addColorStop(0, '#fed7aa'); g.addColorStop(0.45, '#f97316'); g.addColorStop(1, '#9a3412');
            ctx.fillStyle = g;
            ctx.beginPath(); ctx.arc(0, 2, 13, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#22c55e';
            ctx.beginPath(); ctx.ellipse(5, -12, 6.5, 3, -0.5, 0, Math.PI * 2); ctx.fill();
        } else if (it.kind === 'star') {
            ctx.shadowColor = 'rgba(253, 224, 71, 0.9)';
            ctx.shadowBlur = 14;
            const g = ctx.createLinearGradient(0, -15, 0, 15);
            g.addColorStop(0, '#fffbeb'); g.addColorStop(0.5, '#fcd34d'); g.addColorStop(1, '#f59e0b');
            ctx.fillStyle = g;
            starPath(ctx, 16, 7);
            ctx.fill();
        } else if (it.kind === 'ice') {
            ctx.shadowColor = 'rgba(125, 211, 252, 0.9)';
            ctx.shadowBlur = 10;
            ctx.strokeStyle = '#bae6fd';
            ctx.lineWidth = 3;
            ctx.lineCap = 'round';
            for (let a = 0; a < 3; a++) {
                const ang = (Math.PI / 3) * a;
                ctx.beginPath();
                ctx.moveTo(Math.cos(ang) * -14, Math.sin(ang) * -14);
                ctx.lineTo(Math.cos(ang) * 14, Math.sin(ang) * 14);
                ctx.stroke();
            }
            ctx.fillStyle = '#38bdf8';
            ctx.beginPath(); ctx.arc(0, 0, 4.5, 0, Math.PI * 2); ctx.fill();
        } else if (it.kind === 'bomb') {
            const g = ctx.createRadialGradient(-4, -2, 1, 0, 2, 14);
            g.addColorStop(0, '#64748b'); g.addColorStop(1, '#0f172a');
            ctx.fillStyle = g;
            ctx.beginPath(); ctx.arc(0, 2, 13, 0, Math.PI * 2); ctx.fill();
            ctx.fillStyle = '#475569';
            ctx.fillRect(-4, -13, 8, 5);
            ctx.strokeStyle = '#a16207';
            ctx.lineWidth = 2;
            ctx.beginPath(); ctx.moveTo(0, -13); ctx.quadraticCurveTo(6, -18, 10, -16); ctx.stroke();
            ctx.fillStyle = (Math.floor(t * 12) % 2) ? '#fde047' : '#f97316';
            ctx.beginPath(); ctx.arc(11, -16, 3.2, 0, Math.PI * 2); ctx.fill();
        }
        ctx.restore();
    }

    function drawSack(ctx, x, y) {
        const s = game.s;
        ctx.save();
        ctx.translate(x, y);
        ctx.scale(s, s);
        ctx.rotate(game.tilt);
        ctx.shadowColor = 'rgba(0,0,0,0.45)';
        ctx.shadowBlur = 10;
        ctx.shadowOffsetY = 4;
        const g = ctx.createLinearGradient(0, -14, 0, 26);
        g.addColorStop(0, '#ef4444'); g.addColorStop(1, '#991b1b');
        ctx.fillStyle = g;
        ctx.beginPath();
        ctx.moveTo(-26, -10);
        ctx.quadraticCurveTo(-38, 22, -16, 26);
        ctx.lineTo(16, 26);
        ctx.quadraticCurveTo(38, 22, 26, -10);
        ctx.closePath();
        ctx.fill();
        ctx.shadowColor = 'transparent';
        ctx.fillStyle = '#f8fafc';
        ctx.beginPath(); ctx.roundRect(-30, -17, 60, 11, 6); ctx.fill();
        ctx.fillStyle = '#fcd34d';
        ctx.beginPath(); ctx.arc(0, 8, 5, 0, Math.PI * 2); ctx.fill();
        ctx.fillStyle = 'rgba(255,255,255,0.18)';
        ctx.beginPath(); ctx.ellipse(-14, 6, 4, 9, 0.3, 0, Math.PI * 2); ctx.fill();
        ctx.restore();
    }

    function drawGame(t) {
        const ctx = game.ctx;
        if (!ctx) return;
        const { w, h } = game;
        ctx.clearRect(0, 0, w, h);
        for (const st of game.stars) {
            ctx.globalAlpha = 0.35 + 0.35 * Math.sin(t * 2 + st.p);
            ctx.fillStyle = '#fff';
            ctx.beginPath(); ctx.arc(st.x, st.y, st.r, 0, Math.PI * 2); ctx.fill();
        }
        ctx.globalAlpha = 1;
        // snowy ground
        const gg = ctx.createLinearGradient(0, h - 26, 0, h);
        gg.addColorStop(0, 'rgba(224,242,254,0.30)'); gg.addColorStop(1, 'rgba(224,242,254,0.08)');
        ctx.fillStyle = gg;
        ctx.beginPath();
        ctx.moveTo(0, h);
        ctx.lineTo(0, h - 14);
        ctx.quadraticCurveTo(w * 0.25, h - 30, w * 0.5, h - 16);
        ctx.quadraticCurveTo(w * 0.75, h - 4, w, h - 20);
        ctx.lineTo(w, h);
        ctx.fill();

        for (const it of game.items) drawItem(ctx, it, t);
        for (const p of game.parts) {
            ctx.globalAlpha = clamp(p.life / p.max, 0, 1);
            ctx.fillStyle = p.color;
            ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.fill();
        }
        ctx.globalAlpha = 1;
        drawSack(ctx, game.playerX, h - 44 * game.s);
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        for (const f of game.floats) {
            ctx.globalAlpha = clamp(f.life, 0, 1);
            ctx.font = `900 ${Math.round(20 * game.s * (1 + (1 - f.life) * 0.25))}px Nunito, system-ui, sans-serif`;
            ctx.lineWidth = 4;
            ctx.strokeStyle = 'rgba(4,13,26,0.8)';
            ctx.strokeText(f.text, f.x, f.y);
            ctx.fillStyle = f.color;
            ctx.fillText(f.text, f.x, f.y);
        }
        ctx.globalAlpha = 1;
    }

    function burstParticles(x, y, color, good) {
        const n = good ? 16 : 10;
        for (let i = 0; i < n; i++) {
            const a = Math.random() * Math.PI * 2;
            const sp = (60 + Math.random() * 160) * game.s;
            game.parts.push({
                x, y,
                vx: Math.cos(a) * sp,
                vy: Math.sin(a) * sp - 80 * game.s,
                r: (1.5 + Math.random() * 2.5) * game.s,
                color: i % 3 === 0 && good ? '#fde68a' : color,
                life: 0.7, max: 0.7,
            });
        }
    }

    function bumpHud(id) {
        const el = $(id);
        el.classList.remove('bump');
        void el.offsetWidth;
        el.classList.add('bump');
    }

    function pickType() {
        let r = Math.random() * 100;
        for (const t of ITEM_TYPES) {
            r -= t.w;
            if (r <= 0) return t;
        }
        return ITEM_TYPES[0];
    }

    function gameLoop(now) {
        if (!game.running) return;
        const dt = Math.min(0.05, (now - game.last) / 1000 || 0.016);
        game.last = now;
        const t = now / 1000;
        game.elapsed += dt;
        const progress = clamp(game.elapsed / GAME_DURATION, 0, 1);
        const left = Math.max(0, GAME_DURATION - game.elapsed);

        const sec = Math.ceil(left);
        if (sec !== game.shownSec) {
            game.shownSec = sec;
            $('game-timer').textContent = String(sec);
            if (sec <= 5 && sec > 0) haptic('select');
        }
        $('game-timebar-fill').style.transform = `scaleX(${left / GAME_DURATION})`;

        // spawn
        game.spawnAcc += dt;
        const interval = 0.6 - 0.24 * progress;
        while (game.spawnAcc >= interval) {
            game.spawnAcc -= interval;
            const type = pickType();
            const margin = 24 * game.s;
            game.items.push({
                ...type,
                x: margin + Math.random() * (game.w - margin * 2),
                y: -24 * game.s,
                vy: game.h * (0.36 + 0.32 * progress + Math.random() * 0.22),
                rot: (Math.random() - 0.5) * 0.6,
                vr: (Math.random() - 0.5) * 2,
            });
        }

        // player
        const prevX = game.playerX;
        game.playerX += (game.targetX - game.playerX) * Math.min(1, dt * 16);
        game.tilt = clamp((game.playerX - prevX) / (dt * 2400 || 1), -0.3, 0.3);

        const catchY = game.h - 52 * game.s;
        for (let i = game.items.length - 1; i >= 0; i--) {
            const it = game.items[i];
            it.y += it.vy * dt;
            it.rot += it.vr * dt;
            if (Math.abs(it.y - catchY) < 20 * game.s && Math.abs(it.x - game.playerX) < 36 * game.s) {
                game.score = Math.max(0, game.score + it.pts);
                $('game-score').textContent = String(game.score);
                bumpHud('game-score');
                const good = it.pts > 0;
                game.floats.push({ x: it.x, y: catchY - 26 * game.s, text: `${good ? '+' : '−'}${Math.abs(it.pts)}`, color: good ? (it.pts >= 25 ? '#fde047' : '#86efac') : '#fca5a5', life: 1 });
                burstParticles(it.x, catchY - 10 * game.s, it.color, good);
                if (!good) {
                    const wrap = $('game-canvas-wrap');
                    wrap.classList.remove('hurt');
                    void wrap.offsetWidth;
                    wrap.classList.add('hurt');
                }
                haptic(good ? 'light' : 'heavy');
                game.items.splice(i, 1);
                continue;
            }
            if (it.y > game.h + 30) game.items.splice(i, 1);
        }

        for (let i = game.parts.length - 1; i >= 0; i--) {
            const p = game.parts[i];
            p.vy += 420 * game.s * dt;
            p.x += p.vx * dt;
            p.y += p.vy * dt;
            p.life -= dt;
            if (p.life <= 0) game.parts.splice(i, 1);
        }
        for (let i = game.floats.length - 1; i >= 0; i--) {
            const f = game.floats[i];
            f.y -= 70 * game.s * dt;
            f.life -= dt * 1.1;
            if (f.life <= 0) game.floats.splice(i, 1);
        }

        drawGame(t);
        if (left <= 0) {
            finishMiniGame(true);
            return;
        }
        game.raf = requestAnimationFrame(gameLoop);
    }

    function initGameControls() {
        const canvas = $('game-canvas');
        const moveTo = (clientX) => {
            const rect = canvas.getBoundingClientRect();
            const m = 30 * game.s;
            game.targetX = clamp(clientX - rect.left, m, game.w - m);
        };
        canvas.addEventListener('pointerdown', (e) => {
            try { canvas.setPointerCapture(e.pointerId); } catch (_) {}
            moveTo(e.clientX);
        });
        canvas.addEventListener('pointermove', (e) => {
            if (game.running) moveTo(e.clientX);
        });
        window.addEventListener('keydown', (e) => {
            if (!game.running) return;
            const step = 48 * game.s;
            if (e.key === 'ArrowLeft') game.targetX = clamp(game.targetX - step, 30, game.w - 30);
            if (e.key === 'ArrowRight') game.targetX = clamp(game.targetX + step, 30, game.w - 30);
        });
        if ('ResizeObserver' in window) {
            new ResizeObserver(() => sizeGame()).observe($('game-canvas-wrap'));
        } else {
            window.addEventListener('resize', sizeGame);
        }
    }

    function startMiniGame() {
        if (!game.w) sizeGame();
        Object.assign(game, {
            running: true, score: 0, elapsed: 0, shownSec: GAME_DURATION,
            items: [], floats: [], parts: [], spawnAcc: 0.4, last: performance.now(),
            playerX: game.w / 2, targetX: game.w / 2,
        });
        $('game-score').textContent = '0';
        $('game-timer').textContent = String(GAME_DURATION);
        $('game-timebar-fill').style.transform = 'scaleX(1)';
        $('game-overlay').classList.add('hidden');
        setVerticalSwipes(false);
        haptic('medium');
        cancelAnimationFrame(game.raf);
        game.raf = requestAnimationFrame(gameLoop);
    }

    async function finishMiniGame(save) {
        if (!game.running) return;
        game.running = false;
        cancelAnimationFrame(game.raf);
        setVerticalSwipes(true);
        game.items = [];
        game.floats = [];
        game.parts = [];
        drawGame(performance.now() / 1000);

        const finalScore = game.score;
        const overlay = $('game-overlay-content');
        $('game-overlay').classList.remove('hidden');
        overlay.innerHTML = `
            <div class="hero-icon-badge">${ICONS.award}</div>
            <div class="result-score">${fmt(finalScore)}</div>
            <p class="muted small">Natija saqlanmoqda...</p>
        `;
        if (!save) return;

        try {
            const res = await postJson('/api/game_score.php', { score: finalScore });
            state.me.best_score = res.best_score;
            $('game-best-score').textContent = fmt(res.best_score);
            haptic(res.is_new_record ? 'success' : 'medium');
            overlay.innerHTML = `
                <div class="hero-icon-badge ${res.is_new_record ? '' : 'success'}">${res.is_new_record ? ICONS.crown : ICONS.award}</div>
                <h3>${res.is_new_record ? 'Yangi rekord!' : 'Ajoyib natija!'}</h3>
                <div class="result-score">${fmt(finalScore)}</div>
                <p class="muted small">Eng yaxşi natijangiz: <b class="gold-text">${fmt(res.best_score)}</b> ball</p>
                <div class="stack-list">
                    <button id="replay-game-btn" class="btn btn-primary" type="button">${ICONS.refresh} Qayta öynaş</button>
                    <button id="share-score-btn" class="btn btn-gold" type="button">${ICONS.share} Döstlarni çaqiriş</button>
                </div>
            `;
            $('replay-game-btn').onclick = startMiniGame;
            $('share-score-btn').onclick = () => {
                shareTreeSmart(state.me.telegram_id, state.me.my_share_url, `Men "Sovğa tutiş" öyinida ${finalScore} ball töpladim! Mendan özib keta olasizmi? Arçamga tilagingizni ham yozib qoldiring!`);
            };
        } catch (err) {
            showToast(err.message, 'error');
            overlay.innerHTML = `
                <div class="hero-icon-badge">${ICONS.alert}</div>
                <div class="result-score">${fmt(finalScore)}</div>
                <p class="muted small">Natijani saqlab bölmadi</p>
                <div class="stack-list"><button id="replay-game-btn" class="btn btn-primary" type="button">${ICONS.refresh} Qayta öynaş</button></div>
            `;
            $('replay-game-btn').onclick = startMiniGame;
        }
    }

    /* ------------------------------------------------------------------
       2027 prediction (gift box opening)
       ------------------------------------------------------------------ */
    function giftBurst() {
        const host = $('gb-burst');
        const colors = ['#fde047', '#f87171', '#4ade80', '#7dd3fc', '#f0abfc', '#fcd34d'];
        host.innerHTML = '';
        for (let i = 0; i < 28; i++) {
            const a = (Math.PI * 2 * i) / 28 + Math.random() * 0.3;
            const d = 60 + Math.random() * 70;
            const el = document.createElement('i');
            el.style.background = colors[i % colors.length];
            el.style.setProperty('--dx', `${Math.cos(a) * d}px`);
            el.style.setProperty('--dy', `${Math.sin(a) * d - 20}px`);
            el.style.setProperty('--rot', `${Math.round(Math.random() * 540)}deg`);
            el.style.borderRadius = i % 2 ? '50%' : '2px';
            host.appendChild(el);
        }
        setTimeout(() => { host.innerHTML = ''; }, 1000);
    }

    function renderPrediction(pred) {
        if (!pred) return;
        $('prediction-box').classList.add('revealed');
        $('gift-box').classList.add('opened', 'done');
        $('prediction-text').textContent = cleanText(pred.text);
        const word = $('prediction-word');
        word.innerHTML = `${ICONS.sparkles}<span></span>`;
        word.querySelector('span').textContent = `2027 sözingiz: ${cleanText(pred.word)}`;
        word.classList.remove('hidden');
        const btn = $('open-prediction-btn');
        btn.innerHTML = `${ICONS.checkCircle} Ertaga yangi başorat`;
        btn.disabled = true;
        btn.className = 'btn btn-ghost';
    }

    async function openPrediction() {
        const btn = $('open-prediction-btn');
        const box = $('gift-box');
        btn.disabled = true;
        box.classList.add('shaking');
        haptic('medium');
        try {
            const [res] = await Promise.all([apiFetch('/api/prediction.php', { method: 'POST' }), sleep(1000)]);
            box.classList.remove('shaking');
            box.classList.add('opened');
            giftBurst();
            haptic('success');
            await sleep(450);
            renderPrediction(res.prediction);
        } catch (err) {
            box.classList.remove('shaking');
            btn.disabled = false;
            showToast(err.message, 'error');
        }
    }

    /* ------------------------------------------------------------------
       Leaderboard
       ------------------------------------------------------------------ */
    async function loadLeaderboard() {
        try {
            state.leaderboard = await apiFetch('/api/leaderboard.php');
            renderLeaderboard();
        } catch (err) {
            $('leaderboard-list').innerHTML = `<div class="empty-state"><p>${escapeHtml(err.message)}</p></div>`;
        }
    }

    function renderLeaderboard() {
        const list = $('leaderboard-list');
        const isPlayers = state.rankMode === 'players';
        const rows = (isPlayers ? state.leaderboard.top_players : state.leaderboard.top_trees) || [];
        if (!rows.length) {
            list.innerHTML = `<div class="empty-state"><div class="hero-icon-badge">${ICONS.trophy}</div><p>Hozirça natijalar yöq — birinçi böling!</p></div>`;
            return;
        }
        list.innerHTML = rows.map((r, i) => {
            const pos = i === 0 ? `<span class="rank-pos p1">${ICONS.crown}</span>` : `<span class="rank-pos ${i < 3 ? `p${i + 1}` : ''}">${i + 1}</span>`;
            const val = isPlayers
                ? `${fmt(r.best_score)} <small class="muted">ball</small>`
                : `${fmt(r.ornaments_count)} ${ICONS.gift}`;
            return `
                <div class="rank-row ${r.is_me ? 'me' : ''}">
                    ${pos}
                    <span class="avatar" style="${avatarStyle(r.telegram_id)}">${escapeHtml(firstLetter(r.first_name))}</span>
                    <span class="rank-name">${escapeHtml(r.first_name)}${r.is_me ? ' <small class="gold-text">(siz)</small>' : ''}</span>
                    <span class="rank-val">${val}</span>
                </div>`;
        }).join('');
    }

    /* ------------------------------------------------------------------
       Admin panel
       ------------------------------------------------------------------ */
    const BC_STATUS = {
        pending: ['Navbatda', 'gold'],
        running: ['Yuborilmoqda', 'gold'],
        completed: ['Yakunlandi', 'green'],
        cancelled: ['Bekor qilindi', 'red'],
        failed: ['Xato', 'red'],
    };

    async function adminAction(body, okMsg) {
        try {
            await postJson('/api/admin.php', body);
            if (okMsg) showToast(okMsg, 'success');
            loadAdminStats();
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    function statTile(icon, label, value, tone = '') {
        return `<div class="stat-tile ${tone}"><span class="stat-ico">${ICONS[icon]}</span><div class="stat-body"><span>${label}</span><strong>${value}</strong></div></div>`;
    }

    async function loadAdminStats() {
        if (!state.me?.is_admin) return;
        try {
            const res = await apiFetch('/api/admin.php?action=stats');
            const s = res.stats;
            $('admin-stats-grid').innerHTML = [
                statTile('users', 'Jami foydalanuvçi', fmt(s.total_users)),
                statTile('userPlus', 'Bugun qöşildi', `+${fmt(s.today_users)}`, 'green'),
                statTile('calendar', 'Keça qöşildi', `+${fmt(s.yesterday_users)}`, 'blue'),
                statTile('send', 'Xabar oladi', fmt(s.reachable_users), 'green'),
                statTile('ban', 'Bloklagan', fmt(s.blocked_users), 'red'),
                statTile('heart', 'Jami tilaklar', fmt(s.total_ornaments)),
            ].join('');

            const bh = $('broadcast-history');
            bh.innerHTML = res.broadcasts.map((b) => {
                const [label, tone] = BC_STATUS[b.status] || [b.status, ''];
                const total = Number(b.total_users) || 0;
                const pct = total ? clamp((Number(b.sent_count) / total) * 100, 0, 100) : 0;
                const active = ['pending', 'running'].includes(b.status);
                return `
                    <div class="admin-item">
                        <div class="admin-item-top">
                            <span class="admin-item-title">#${b.id}</span>
                            <span class="status-chip ${tone}">${escapeHtml(label)}</span>
                        </div>
                        <div class="admin-item-meta">${escapeHtml(cleanText(b.message_text || '').slice(0, 90) || 'Media xabar')}</div>
                        <div class="admin-item-meta mt-4">Yuborildi ${fmt(b.sent_count)}/${fmt(total)} · blok ${fmt(b.blocked_count)} · xato ${fmt(b.failed_count)}</div>
                        <div class="bc-progress"><i style="width:${pct.toFixed(1)}%"></i></div>
                        ${active ? `<div class="admin-item-actions"><button class="chip-btn danger" type="button" data-cancel-bc="${b.id}">${ICONS.stop} Töxtatiş</button></div>` : ''}
                    </div>`;
            }).join('') || '<p class="muted small">Hali rassilka qilinmagan</p>';
            bh.querySelectorAll('[data-cancel-bc]').forEach((btn) => {
                btn.onclick = async () => {
                    if (await confirmAsk('Rassilkani töxtatasizmi?')) {
                        adminAction({ action: 'cancel_broadcast', id: Number(btn.dataset.cancelBc) }, 'Rassilka töxtatildi');
                    }
                };
            });

            const hasActive = res.broadcasts.some((b) => ['pending', 'running'].includes(b.status));
            clearTimeout(state.adminPollTimer);
            if (hasActive && isOpen('tab-admin')) {
                state.adminPollTimer = setTimeout(loadAdminStats, 3000);
            }

            const activeChip = (on) => (on
                ? `<span class="status-chip green">${ICONS.dotGreen} Faol</span>`
                : `<span class="status-chip">${ICONS.dotGray} Öçiq</span>`);

            const cl = $('admin-channels-list');
            cl.innerHTML = res.channels.map((c) => {
                const on = Number(c.is_active) === 1;
                return `
                    <div class="admin-item">
                        <div class="admin-item-top"><span class="admin-item-title">${escapeHtml(c.title)}</span>${activeChip(on)}</div>
                        <div class="admin-item-meta">${escapeHtml(c.chat_id)}</div>
                        <div class="admin-item-actions">
                            <button class="chip-btn ${on ? '' : 'success'}" type="button" data-toggle-ch="${c.id}">${ICONS.power} ${on ? 'Öçiriş' : 'Yoqish'}</button>
                            <button class="chip-btn danger" type="button" data-del-ch="${c.id}">${ICONS.trash} Öçirib taşlaş</button>
                        </div>
                    </div>`;
            }).join('') || '<p class="muted small">Majburiy obuna kanallari yöq</p>';
            cl.querySelectorAll('[data-toggle-ch]').forEach((btn) => {
                btn.onclick = () => adminAction({ action: 'toggle_channel', id: Number(btn.dataset.toggleCh) });
            });
            cl.querySelectorAll('[data-del-ch]').forEach((btn) => {
                btn.onclick = async () => {
                    if (await confirmAsk('Kanal röyxatdan öçirilsinmi?')) {
                        adminAction({ action: 'delete_channel', id: Number(btn.dataset.delCh) }, 'Kanal öçirildi');
                    }
                };
            });

            const bl = $('admin-banners-list');
            bl.innerHTML = res.banners.map((b) => {
                const on = Number(b.is_active) === 1;
                return `
                    <div class="admin-item">
                        <div class="admin-item-top"><span class="admin-item-title">${escapeHtml(b.title)}</span>${activeChip(on)}</div>
                        <div class="admin-item-meta">Bosişlar: <b>${fmt(b.clicks)}</b></div>
                        <div class="admin-item-actions">
                            <button class="chip-btn ${on ? '' : 'success'}" type="button" data-toggle-bn="${b.id}">${ICONS.power} ${on ? 'Öçiriş' : 'Yoqish'}</button>
                            <button class="chip-btn danger" type="button" data-del-bn="${b.id}">${ICONS.trash} Öçirib taşlaş</button>
                        </div>
                    </div>`;
            }).join('') || '<p class="muted small">Bannerlar yöq</p>';
            bl.querySelectorAll('[data-toggle-bn]').forEach((btn) => {
                btn.onclick = () => adminAction({ action: 'toggle_banner', id: Number(btn.dataset.toggleBn) });
            });
            bl.querySelectorAll('[data-del-bn]').forEach((btn) => {
                btn.onclick = async () => {
                    if (await confirmAsk('Banner öçirilsinmi?')) {
                        adminAction({ action: 'delete_banner', id: Number(btn.dataset.delBn) }, 'Banner öçirildi');
                    }
                };
            });
        } catch (err) {
            showToast(err.message, 'error');
        }
    }

    function resetFileDrops(form) {
        form.querySelectorAll('.file-drop').forEach((drop) => {
            drop.classList.remove('has-file');
            const t = drop.querySelector('.file-drop-text');
            t.textContent = t.dataset.default;
        });
    }

    function initFileDrops() {
        document.querySelectorAll('.file-drop input[type="file"]').forEach((input) => {
            input.addEventListener('change', () => {
                const drop = input.closest('.file-drop');
                const t = drop.querySelector('.file-drop-text');
                const f = input.files[0];
                drop.classList.toggle('has-file', Boolean(f));
                t.textContent = f ? `${f.name} · ${(f.size / 1048576).toFixed(1)} MB` : t.dataset.default;
            });
        });
    }

    async function sendBroadcast(mode) {
        const fd = new FormData();
        fd.append('action', 'create_broadcast');
        fd.append('mode', mode);
        fd.append('message_text', $('bc-text').value.trim());
        fd.append('button_text', $('bc-btn-text').value.trim());
        fd.append('button_url', $('bc-btn-url').value.trim());
        const file = $('bc-media').files[0];
        if (file) fd.append('media', file);

        const btn = mode === 'test' ? $('bc-test-btn') : $('bc-send-btn');
        btn.disabled = true;
        try {
            const res = await apiFetch('/api/admin.php', { method: 'POST', body: fd });
            if (res.test_sent) {
                showToast('Test xabar sizga yuborildi', 'success');
            } else {
                showToast('Rassilka işga tuşdi', 'success');
                $('bc-text').value = '';
                $('bc-media').value = '';
                resetFileDrops($('broadcast-form'));
                loadAdminStats();
            }
        } catch (err) {
            showToast(err.message, 'error');
        } finally {
            btn.disabled = false;
        }
    }

    /* ------------------------------------------------------------------
       Tabs & bootstrap
       ------------------------------------------------------------------ */
    function showTab(tabId) {
        const current = document.querySelector('.tab-view:not(.hidden)');
        if (current && current.id === tabId) return;
        if (current?.id === 'tab-game' && game.running) finishMiniGame(true);
        if (tabId !== 'tab-tree' && state.placing) cancelPlacing();
        document.querySelectorAll('.tab-view').forEach((v) => v.classList.toggle('hidden', v.id !== tabId));
        document.body.dataset.tab = tabId;
        measureStack();
        document.querySelectorAll('.nav-item').forEach((n) => n.classList.toggle('active', n.dataset.tab === tabId));
        window.scrollTo({ top: 0 });
        if (tabId === 'tab-game') requestAnimationFrame(sizeGame);
        if (tabId === 'tab-rank') loadLeaderboard();
        if (tabId === 'tab-admin') loadAdminStats();
    }

    function getRequestedTreeId() {
        const params = new URLSearchParams(window.location.search);
        const qTree = params.get('tree');
        if (qTree && /^\d+$/.test(qTree)) return qTree;
        const startParam = tg?.initDataUnsafe?.start_param || '';
        const m = startParam.match(/^(?:tree_|ref_)(\d+)$/);
        return m ? m[1] : '';
    }

    async function bootstrap(forceCheckSub = false) {
        if (!state.initData) {
            $('loading-view').classList.add('hidden');
            $('outside-tg').classList.remove('hidden');
            return;
        }
        const checkBtn = $('sub-check-btn');
        if (forceCheckSub) checkBtn.disabled = true;
        try {
            const treeQ = getRequestedTreeId();
            const qs = new URLSearchParams();
            if (treeQ) qs.set('tree', treeQ);
            if (forceCheckSub) qs.set('check_sub', '1');
            const qStr = qs.toString();
            const data = await apiFetch(qStr ? `/api/bootstrap.php?${qStr}` : '/api/bootstrap.php');
            state.me = data.me;

            if (data.subscription_required) {
                renderSubscriptionGate(data.missing_channels || []);
                if (forceCheckSub) {
                    haptic('warning');
                    showToast('Hali barça kanallarga obuna bölmadingiz', 'error');
                }
                return;
            }

            $('sub-gate').classList.add('hidden');
            $('loading-view').classList.add('hidden');
            $('main-views').classList.remove('hidden');
            $('bottom-nav').classList.remove('hidden');

            state.ornamentTypes = data.ornament_types || {};
            state.banner = data.banner || null;
            $('game-best-score').textContent = fmt(state.me.best_score || 0);
            $('nav-admin-btn').classList.toggle('hidden', !state.me.is_admin);
            if (state.me.today_prediction) renderPrediction(state.me.today_prediction);

            buildBulbs();
            renderTree(data.tree);
            renderBanner();
            measureStack();
        } catch (err) {
            if (!$('sub-gate').classList.contains('hidden')) {
                showToast(err.message, 'error');
                return;
            }
            $('loading-view').innerHTML = `
                <div class="hero-icon-badge">${ICONS.alert}</div>
                <p>${escapeHtml(err.message)}</p>
                <button class="btn btn-primary mt-16" type="button" onclick="location.reload()">${ICONS.refresh} Qayta uriniş</button>`;
        } finally {
            checkBtn.disabled = false;
        }
    }

    /* ------------------------------------------------------------------
       Wiring
       ------------------------------------------------------------------ */
    setupTelegram();
    applyViewport();
    window.addEventListener('resize', applyViewport);
    hydrateStaticIcons();
    startSnow();
    initGameControls();
    initPlacement();
    initFileDrops();
    if ('ResizeObserver' in window) {
        const ro = new ResizeObserver(measureStack);
        ro.observe($('bottom-nav'));
        ro.observe($('webapp-banner'));
    }

    $('sound-toggle').onclick = toggleSound;
    $('sub-check-btn').onclick = () => bootstrap(true);
    $('my-tree-btn').onclick = switchToMyTree;
    $('hang-ornament-btn').onclick = openAddOrnamentModal;
    $('submit-ornament-btn').onclick = submitOrnament;
    $('start-game-btn').onclick = startMiniGame;
    $('open-prediction-btn').onclick = openPrediction;

    $('wish-input').addEventListener('input', (e) => {
        $('wish-counter').textContent = `${e.target.value.length}/240`;
    });
    document.querySelectorAll('input[name="place-mode"]').forEach((r) => {
        r.addEventListener('change', () => {
            if (r.checked) {
                state.placeMode = r.value;
                updateSubmitLabel();
                haptic('select');
            }
        });
    });

    $('share-tree-btn').onclick = () => {
        const ownerId = state.tree?.owner?.telegram_id || state.me?.telegram_id;
        const url = state.tree?.share_url || state.me?.my_share_url;
        shareTreeSmart(ownerId, url, SHARE_TEXT);
    };

    $('greet-btn').onclick = shareGreeting;

    $('share-story-btn').onclick = () => {
        if (typeof tg?.shareToStory !== 'function') return;
        haptic('medium');
        tg.shareToStory(state.me.story_image_url, {
            text: SHARE_TEXT,
            widget_link: { url: state.me.my_share_url, name: 'Arçamga kiriş' },
        });
    };

    document.querySelectorAll('.nav-item').forEach((btn) => {
        btn.onclick = () => {
            haptic('select');
            showTab(btn.dataset.tab);
        };
    });

    document.querySelectorAll('.seg-btn').forEach((btn) => {
        btn.onclick = () => {
            state.rankMode = btn.dataset.rank;
            document.querySelectorAll('.seg-btn').forEach((b) => b.classList.toggle('active', b === btn));
            haptic('select');
            renderLeaderboard();
        };
    });

    document.querySelectorAll('[data-close]').forEach((el) => {
        el.addEventListener('click', () => closeModal(el.dataset.close));
    });

    $('admin-refresh-btn').onclick = loadAdminStats;
    $('bc-test-btn').onclick = () => sendBroadcast('test');
    $('bc-send-btn').onclick = async () => {
        if (await confirmAsk('Rostdan ham barça foydalanuvçilarga yuborasizmi?')) sendBroadcast('send');
    };

    $('channel-form').onsubmit = async (e) => {
        e.preventDefault();
        try {
            await postJson('/api/admin.php', {
                action: 'add_channel',
                chat_id: $('ch-id').value.trim(),
                title: $('ch-title').value.trim(),
                invite_url: $('ch-url').value.trim(),
            });
            e.target.reset();
            showToast('Kanal qöşildi', 'success');
            loadAdminStats();
        } catch (err) {
            showToast(err.message, 'error');
        }
    };

    $('banner-form').onsubmit = async (e) => {
        e.preventDefault();
        const fd = new FormData();
        fd.append('action', 'save_banner');
        fd.append('title', $('bn-title').value.trim());
        fd.append('subtitle', $('bn-sub').value.trim());
        fd.append('button_text', $('bn-btn').value.trim());
        fd.append('target_url', $('bn-url').value.trim());
        const file = $('bn-image').files[0];
        if (file) fd.append('image', file);
        try {
            await apiFetch('/api/admin.php', { method: 'POST', body: fd });
            e.target.reset();
            resetFileDrops(e.target);
            showToast('Banner saqlandi', 'success');
            loadAdminStats();
        } catch (err) {
            showToast(err.message, 'error');
        }
    };

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && state.soundOn) toggleSound();
    });

    bootstrap();
})();
