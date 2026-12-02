(() => {
    const tg = window.Telegram && window.Telegram.WebApp ? window.Telegram.WebApp : null;
    if (tg) {
        tg.ready();
        tg.expand();
        try {
            tg.setHeaderColor('#071224');
            tg.setBackgroundColor('#071224');
        } catch (_) {}
    }

    const ICONS = window.UI_ICONS || {};
    const ornIcon = window.renderOrnamentIcon || (() => '');

    const state = {
        initData: tg ? tg.initData : '',
        me: null,
        tree: null,
        ornamentTypes: {},
        selectedOrnament: 'star',
        banner: null,
        leaderboard: { top_players: [], top_trees: [] },
        rankMode: 'players',
        adminPollTimer: null,
        soundOn: false,
        audioCtx: null,
        melodyTimer: null,
    };

    const $ = (id) => document.getElementById(id);

    function hydrateStaticIcons() {
        document.querySelectorAll('[data-ico]').forEach((el) => {
            const key = el.dataset.ico;
            if (ICONS[key]) {
                el.innerHTML = ICONS[key];
            }
        });
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function showToast(msg) {
        const el = $('toast');
        el.textContent = msg;
        el.classList.remove('hidden');
        clearTimeout(el._t);
        el._t = setTimeout(() => el.classList.add('hidden'), 2600);
    }

    function haptic(type = 'light') {
        try {
            tg?.HapticFeedback?.impactOccurred(type);
        } catch (_) {}
    }

    async function apiFetch(url, options = {}) {
        const headers = new Headers(options.headers || {});
        headers.set('X-Telegram-Init-Data', state.initData);
        const res = await fetch(url, { ...options, headers });
        const data = await res.json().catch(() => ({ ok: false, error: 'Server javobi noto‘g‘ri' }));
        if (!res.ok || data.ok === false) {
            throw new Error(data.error || 'Xatolik yuz berdi');
        }
        return data;
    }

    function getRequestedTreeId() {
        const params = new URLSearchParams(window.location.search);
        const qTree = params.get('tree');
        if (qTree && /^\d+$/.test(qTree)) return qTree;
        const startParam = tg?.initDataUnsafe?.start_param || '';
        const m = startParam.match(/^(?:tree_|ref_)(\d+)$/);
        return m ? m[1] : '';
    }

    // Snowfall Background
    function startSnow() {
        const canvas = $('snow-canvas');
        const ctx = canvas.getContext('2d');
        let w, h, flakes;

        function resize() {
            w = canvas.width = window.innerWidth;
            h = canvas.height = window.innerHeight;
            flakes = Array.from({ length: 55 }, () => ({
                x: Math.random() * w,
                y: Math.random() * h,
                r: 1.2 + Math.random() * 2.6,
                s: 0.4 + Math.random() * 1.1,
                d: Math.random() * Math.PI * 2,
            }));
        }
        resize();
        window.addEventListener('resize', resize);

        function tick() {
            ctx.clearRect(0, 0, w, h);
            ctx.fillStyle = 'rgba(255,255,255,0.72)';
            for (const f of flakes) {
                f.y += f.s;
                f.x += Math.sin(f.d += 0.015) * 0.45;
                if (f.y > h) {
                    f.y = -5;
                    f.x = Math.random() * w;
                }
                ctx.beginPath();
                ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
                ctx.fill();
            }
            requestAnimationFrame(tick);
        }
        tick();
    }

    // Gentle Jingle Bells Synth
    function toggleSound() {
        state.soundOn = !state.soundOn;
        $('sound-toggle').innerHTML = state.soundOn ? ICONS.volumeOn : ICONS.volumeOff;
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
            659.25, 659.25, 659.25, 0,
            659.25, 659.25, 659.25, 0,
            659.25, 783.99, 523.25, 587.33, 659.25, 0, 0, 0,
            698.46, 698.46, 698.46, 698.46,
            698.46, 659.25, 659.25, 659.25,
            659.25, 587.33, 587.33, 659.25, 587.33, 783.99, 0, 0,
        ];
        let idx = 0;
        const playNote = () => {
            if (!state.soundOn) return;
            const freq = notes[idx % notes.length];
            idx++;
            if (!freq) return;
            const osc = state.audioCtx.createOscillator();
            const gain = state.audioCtx.createGain();
            osc.type = 'sine';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.035, state.audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.0008, state.audioCtx.currentTime + 0.34);
            osc.connect(gain);
            gain.connect(state.audioCtx.destination);
            osc.start();
            osc.stop(state.audioCtx.currentTime + 0.35);
        };
        playNote();
        state.melodyTimer = setInterval(playNote, 320);
    }

    function shareLink(url, text) {
        haptic('medium');
        const full = `https://t.me/share/url?url=${encodeURIComponent(url)}&text=${encodeURIComponent(text)}`;
        if (tg && typeof tg.openTelegramLink === 'function') {
            tg.openTelegramLink(full);
        } else {
            window.open(full, '_blank');
        }
        try {
            navigator.clipboard?.writeText(url);
        } catch (_) {}
    }

    function shareTreeSmart(ownerId, url, text) {
        haptic('medium');
        if (tg && typeof tg.switchInlineQuery === 'function' && ownerId) {
            try {
                tg.switchInlineQuery(`tree_${ownerId}`, ['users', 'groups']);
                return;
            } catch (_) {}
        }
        shareLink(url, text);
    }

    function syncBackButton() {
        if (!tg?.BackButton) return;
        const modalOpen = !$('wish-modal').classList.contains('hidden') || !$('add-modal').classList.contains('hidden');
        const viewingOtherTree = Boolean(state.tree && !state.tree.owner.is_self);
        if (modalOpen || viewingOtherTree) {
            tg.BackButton.show();
        } else {
            tg.BackButton.hide();
        }
    }

    if (tg?.BackButton) {
        tg.BackButton.onClick(() => {
            if (!$('wish-modal').classList.contains('hidden')) {
                $('wish-modal').classList.add('hidden');
                syncBackButton();
                return;
            }
            if (!$('add-modal').classList.contains('hidden')) {
                $('add-modal').classList.add('hidden');
                syncBackButton();
                return;
            }
            if (state.tree && !state.tree.owner.is_self) {
                switchToMyTree();
            }
        });
    }

    function renderSubscriptionGate(channels) {
        $('loading-view').classList.add('hidden');
        $('main-views').classList.add('hidden');
        $('bottom-nav').classList.add('hidden');
        $('sub-gate').classList.remove('hidden');

        const list = $('sub-channels-list');
        list.innerHTML = channels.map((ch) => `
            <button class="secondary-btn full-btn sub-link-btn" data-url="${escapeHtml(ch.invite_url)}">
                <span class="ico-wrap">${ICONS.megaphone}</span> ${escapeHtml(ch.title)} — Obuna bo‘lish
            </button>
        `).join('');

        list.querySelectorAll('.sub-link-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const url = btn.dataset.url;
                if (tg && url.startsWith('https://t.me/')) {
                    tg.openTelegramLink(url);
                } else {
                    window.open(url, '_blank');
                }
            });
        });
    }

    function renderBanner() {
        const b = state.banner;
        const box = $('webapp-banner');
        if (!b) {
            box.classList.add('hidden');
            return;
        }
        box.classList.remove('hidden');
        $('banner-title').textContent = b.title;
        $('banner-sub').textContent = b.subtitle || '';
        $('banner-cta').textContent = b.button_text || 'Ochish';
        if (b.image_url) {
            $('banner-img').src = b.image_url;
            $('banner-img').classList.remove('hidden');
        } else {
            $('banner-img').classList.add('hidden');
        }
        box.onclick = () => {
            apiFetch('/api/banner_click.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: b.id }),
            }).catch(() => {});
            if (tg && b.target_url.startsWith('https://t.me/')) {
                tg.openTelegramLink(b.target_url);
            } else if (tg && typeof tg.openLink === 'function') {
                tg.openLink(b.target_url);
            } else {
                window.open(b.target_url, '_blank');
            }
        };
    }

    function renderTree(tree) {
        state.tree = tree;
        const isSelf = tree.owner.is_self;
        $('tree-title').textContent = isSelf
            ? 'Mening Archam'
            : `${tree.owner.first_name}ning Archasi`;
        $('tree-level-badge').textContent = `${tree.level.level}-daraja · ${tree.level.title}`;
        $('tree-count-label').textContent = `${tree.total_ornaments} ta o‘yinchoq`;
        $('wishes-count-pill').textContent = String(tree.total_ornaments);
        $('my-tree-btn').classList.toggle('hidden', isSelf);
        if ($('share-story-btn')) {
            $('share-story-btn').classList.toggle('hidden', !isSelf || typeof tg?.shareToStory !== 'function');
        }
        syncBackButton();

        $('hang-ornament-btn').innerHTML = isSelf
            ? `<span class="ico-wrap">${ICONS.gift}</span> O‘z archamga bezak va tilak qo‘shish`
            : `<span class="ico-wrap">${ICONS.gift}</span> ${escapeHtml(tree.owner.first_name)}ning archasiga o‘yinchoq osish`;

        const layer = $('ornaments-layer');
        layer.innerHTML = '';
        tree.ornaments.forEach((o, idx) => {
            const btn = document.createElement('button');
            btn.className = 'ornament-item';
            btn.style.left = `${o.pos_x}%`;
            btn.style.top = `${o.pos_y}%`;
            btn.style.animationDelay = `${(idx % 6) * 0.25}s`;
            btn.innerHTML = ornIcon(o.ornament_type);
            btn.title = o.author_name;
            btn.addEventListener('click', () => openWishModal(o));
            layer.appendChild(btn);
        });

        const list = $('wishes-list');
        if (!tree.ornaments.length) {
            list.innerHTML = `<p class="muted center-text">Hozircha o‘yinchoqlar yo‘q. ${isSelf ? 'Do‘stlaringizga link yuboring!' : 'Birinchi bo‘lib tilak yozib keting!'}</p>`;
        } else {
            list.innerHTML = tree.ornaments.map((o) => `
                <div class="wish-card" data-oid="${o.id}">
                    <div class="wish-card-top">
                        <strong class="title-with-ico"><span class="ico-wrap">${ornIcon(o.ornament_type)}</span> ${escapeHtml(o.author_name)}</strong>
                        <span class="muted small">${escapeHtml(o.created_at.slice(0, 16))}</span>
                    </div>
                    <div class="wish-card-text">${escapeHtml(o.message)}</div>
                </div>
            `).join('');
            list.querySelectorAll('.wish-card').forEach((card) => {
                card.addEventListener('click', () => {
                    const oid = Number(card.dataset.oid);
                    const found = tree.ornaments.find((x) => x.id === oid);
                    if (found) openWishModal(found);
                });
            });
        }
    }

    function openWishModal(o) {
        haptic('light');
        $('wm-emoji').innerHTML = ornIcon(o.ornament_type);
        $('wm-author').textContent = o.author_name;
        $('wm-date').textContent = o.created_at.slice(0, 16);
        $('wm-message').textContent = o.message;
        const btn = $('wm-share-btn');
        if (state.tree?.owner.is_self) {
            btn.innerHTML = `<span class="ico-wrap">${ICONS.share}</span> Archamni do‘stlarga yuborish`;
            btn.onclick = () => {
                $('wish-modal').classList.add('hidden');
                syncBackButton();
                shareTreeSmart(state.me.telegram_id, state.me.my_share_url, 'Mening Yangi yil archamga o‘yinchoq osib, 2027-yil uchun tilak yozib ket!');
            };
        } else {
            btn.innerHTML = `<span class="ico-wrap">${ICONS.tree}</span> O‘z archamga o‘tish`;
            btn.onclick = () => {
                $('wish-modal').classList.add('hidden');
                switchToMyTree();
            };
        }
        $('wish-modal').classList.remove('hidden');
        syncBackButton();
    }

    function openAddOrnamentModal() {
        haptic('light');
        const picker = $('ornament-picker');
        const entries = Object.entries(state.ornamentTypes);
        if (!state.selectedOrnament || !state.ornamentTypes[state.selectedOrnament]) {
            state.selectedOrnament = entries[0]?.[0] || 'star';
        }
        picker.innerHTML = entries.map(([key, info]) => `
            <button type="button" class="pick-item ${key === state.selectedOrnament ? 'selected' : ''}" data-type="${key}" title="${escapeHtml(info.label)}">
                ${ornIcon(key)}
            </button>
        `).join('');
        picker.querySelectorAll('.pick-item').forEach((btn) => {
            btn.addEventListener('click', () => {
                state.selectedOrnament = btn.dataset.type;
                picker.querySelectorAll('.pick-item').forEach((x) => x.classList.remove('selected'));
                btn.classList.add('selected');
                haptic('light');
            });
        });
        $('wish-input').value = '';
        $('wish-anon').checked = false;
        $('add-modal').classList.remove('hidden');
        syncBackButton();
    }

    function randomTreeCoordinates() {
        const y = 26 + Math.random() * 52;
        const progress = (y - 20) / 62;
        const halfSpread = 6 + progress * 26;
        const x = 50 + (Math.random() * 2 - 1) * halfSpread;
        return { pos_x: Number(x.toFixed(1)), pos_y: Number(y.toFixed(1)) };
    }

    async function submitOrnament() {
        const msg = $('wish-input').value.trim();
        if (msg.length < 2) {
            showToast('Kamida 2 ta belgi yozing');
            return;
        }
        const btn = $('submit-ornament-btn');
        btn.disabled = true;
        try {
            const coords = randomTreeCoordinates();
            const res = await apiFetch('/api/ornament.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    owner_telegram_id: state.tree.owner.telegram_id,
                    ornament_type: state.selectedOrnament,
                    message: msg,
                    is_anonymous: $('wish-anon').checked,
                    ...coords,
                }),
            });
            $('add-modal').classList.add('hidden');
            renderTree(res.tree);
            haptic('heavy');
            showToast('O‘yinchoq va tilak osildi!');
        } catch (err) {
            showToast(err.message);
        } finally {
            btn.disabled = false;
        }
    }

    async function switchToMyTree() {
        try {
            const res = await apiFetch(`/api/tree.php?owner_id=${state.me.telegram_id}`);
            renderTree(res.tree);
            showTab('tab-tree');
        } catch (err) {
            showToast(err.message);
        }
    }

    // Mini-Game: Vector Canvas Graphics (No system emojis)
    const game = {
        running: false,
        score: 0,
        timeLeft: 20,
        playerX: 170,
        items: [],
        raf: null,
        timerInt: null,
        spawnTick: 0,
    };

    function drawVectorItem(ctx, kind, x, y) {
        ctx.save();
        ctx.translate(x, y);
        if (kind === 'gift') {
            ctx.fillStyle = '#ef4444';
            ctx.beginPath();
            ctx.roundRect(-14, -12, 28, 24, 4);
            ctx.fill();
            ctx.fillStyle = '#facc15';
            ctx.fillRect(-3, -12, 6, 24);
            ctx.fillRect(-14, -3, 28, 6);
        } else if (kind === 'mandarin') {
            ctx.fillStyle = '#f97316';
            ctx.beginPath();
            ctx.arc(0, 2, 13, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = '#22c55e';
            ctx.beginPath();
            ctx.ellipse(4, -12, 6, 3, -0.5, 0, Math.PI * 2);
            ctx.fill();
        } else if (kind === 'star') {
            ctx.fillStyle = '#facc15';
            ctx.beginPath();
            for (let i = 0; i < 10; i++) {
                const rad = i % 2 === 0 ? 15 : 7;
                const ang = (Math.PI / 5) * i - Math.PI / 2;
                ctx[i === 0 ? 'moveTo' : 'lineTo'](Math.cos(ang) * rad, Math.sin(ang) * rad);
            }
            ctx.closePath();
            ctx.fill();
        } else if (kind === 'ice') {
            ctx.strokeStyle = '#38bdf8';
            ctx.lineWidth = 3;
            ctx.lineCap = 'round';
            for (let a = 0; a < 3; a++) {
                const ang = (Math.PI / 3) * a;
                ctx.beginPath();
                ctx.moveTo(Math.cos(ang) * -13, Math.sin(ang) * -13);
                ctx.lineTo(Math.cos(ang) * 13, Math.sin(ang) * 13);
                ctx.stroke();
            }
            ctx.fillStyle = '#bae6fd';
            ctx.beginPath();
            ctx.arc(0, 0, 4, 0, Math.PI * 2);
            ctx.fill();
        } else if (kind === 'bomb') {
            ctx.fillStyle = '#1e293b';
            ctx.strokeStyle = '#94a3b8';
            ctx.lineWidth = 2;
            ctx.beginPath();
            ctx.arc(0, 2, 13, 0, Math.PI * 2);
            ctx.fill();
            ctx.stroke();
            ctx.strokeStyle = '#facc15';
            ctx.beginPath();
            ctx.moveTo(4, -10);
            ctx.lineTo(10, -16);
            ctx.stroke();
            ctx.fillStyle = '#ef4444';
            ctx.beginPath();
            ctx.arc(11, -17, 3.5, 0, Math.PI * 2);
            ctx.fill();
        }
        ctx.restore();
    }

    function drawSantaBag(ctx, x, y) {
        ctx.save();
        ctx.translate(x, y);
        // Red sack body
        ctx.fillStyle = '#dc2626';
        ctx.strokeStyle = '#fca5a5';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.roundRect(-28, -16, 56, 36, 12);
        ctx.fill();
        ctx.stroke();
        // Gold rim
        ctx.fillStyle = '#facc15';
        ctx.beginPath();
        ctx.roundRect(-24, -20, 48, 8, 4);
        ctx.fill();
        ctx.restore();
    }

    function initGameControls() {
        const canvas = $('game-canvas');
        const moveToClientX = (clientX) => {
            const rect = canvas.getBoundingClientRect();
            const ratio = canvas.width / rect.width;
            const x = (clientX - rect.left) * ratio;
            game.playerX = Math.max(32, Math.min(canvas.width - 32, x));
        };
        canvas.addEventListener('pointerdown', (e) => moveToClientX(e.clientX));
        canvas.addEventListener('pointermove', (e) => {
            if (game.running) moveToClientX(e.clientX);
        });
    }

    function startMiniGame() {
        const canvas = $('game-canvas');
        const ctx = canvas.getContext('2d');
        game.running = true;
        game.score = 0;
        game.timeLeft = 20;
        game.items = [];
        game.spawnTick = 0;
        $('game-score').textContent = '0';
        $('game-timer').textContent = '20';
        $('game-overlay').classList.add('hidden');
        haptic('medium');

        const types = [
            { kind: 'gift', pts: 10, w: 40 },
            { kind: 'mandarin', pts: 15, w: 25 },
            { kind: 'star', pts: 25, w: 12 },
            { kind: 'ice', pts: -10, w: 13 },
            { kind: 'bomb', pts: -20, w: 10 },
        ];

        function pickType() {
            let r = Math.random() * 100;
            for (const t of types) {
                r -= t.w;
                if (r <= 0) return t;
            }
            return types[0];
        }

        clearInterval(game.timerInt);
        game.timerInt = setInterval(() => {
            game.timeLeft--;
            $('game-timer').textContent = String(Math.max(0, game.timeLeft));
            if (game.timeLeft <= 0) {
                finishMiniGame();
            }
        }, 1000);

        function loop() {
            if (!game.running) return;
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            game.spawnTick++;
            if (game.spawnTick % 18 === 0) {
                const t = pickType();
                game.items.push({
                    x: 24 + Math.random() * (canvas.width - 48),
                    y: -20,
                    vy: 2.8 + Math.random() * 2.4,
                    ...t,
                });
            }

            const catchY = canvas.height - 40;
            for (let i = game.items.length - 1; i >= 0; i--) {
                const it = game.items[i];
                it.y += it.vy;
                drawVectorItem(ctx, it.kind, it.x, it.y);

                if (Math.abs(it.y - catchY) < 26 && Math.abs(it.x - game.playerX) < 38) {
                    game.score = Math.max(0, game.score + it.pts);
                    $('game-score').textContent = String(game.score);
                    haptic(it.pts > 0 ? 'light' : 'heavy');
                    game.items.splice(i, 1);
                    continue;
                }
                if (it.y > canvas.height + 24) {
                    game.items.splice(i, 1);
                }
            }

            drawSantaBag(ctx, game.playerX, catchY);
            game.raf = requestAnimationFrame(loop);
        }
        loop();
    }

    async function finishMiniGame() {
        game.running = false;
        clearInterval(game.timerInt);
        cancelAnimationFrame(game.raf);

        const finalScore = game.score;
        $('game-overlay').classList.remove('hidden');
        $('game-overlay-content').innerHTML = `
            <div class="hero-icon-badge">${ICONS.award}</div>
            <h3>Natija: ${finalScore} ball!</h3>
            <p class="muted small">Saqlanmoqda...</p>
        `;

        try {
            const res = await apiFetch('/api/game_score.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ score: finalScore }),
            });
            state.me.best_score = res.best_score;
            $('game-best-score').textContent = String(res.best_score);

            $('game-overlay-content').innerHTML = `
                <div class="hero-icon-badge">${res.is_new_record ? ICONS.trophy : ICONS.award}</div>
                <h3>${res.is_new_record ? 'Yangi rekord! ' : 'Natija: '}${finalScore} ball</h3>
                <p class="muted small">Eng yaxshi natijangiz: <b>${res.best_score}</b></p>
                <div class="stack-list">
                    <button id="replay-game-btn" class="primary-btn"><span class="ico-wrap">${ICONS.refresh}</span> Qayta o‘ynash</button>
                    <button id="share-score-btn" class="share-btn"><span class="ico-wrap">${ICONS.share}</span> Do‘stlarni chaqirish</button>
                </div>
            `;
            $('replay-game-btn').onclick = startMiniGame;
            $('share-score-btn').onclick = () => {
                shareTreeSmart(state.me.telegram_id, state.me.my_share_url, `Men "Sovg‘a tutish" o‘yinida ${finalScore} ball to‘pladim! Mendan o‘ta olasanmi va archamga tilak yozib ket!`);
            };
        } catch (err) {
            showToast(err.message);
        }
    }

    // Prediction & Leaderboard
    function renderPrediction(pred) {
        if (!pred) return;
        $('prediction-gift-icon').innerHTML = ICONS.sparkles;
        $('prediction-text').textContent = pred.text;
        $('prediction-word').textContent = `2027 so‘zingiz: ${pred.word}`;
        $('prediction-word').classList.remove('hidden');
        $('open-prediction-btn').innerHTML = `<span class="ico-wrap">${ICONS.checkCircle}</span> Bugungi bashorat ochildi`;
        $('open-prediction-btn').disabled = true;
    }

    async function openPrediction() {
        const btn = $('open-prediction-btn');
        btn.disabled = true;
        try {
            const res = await apiFetch('/api/prediction.php', { method: 'POST' });
            renderPrediction(res.prediction);
            haptic('heavy');
        } catch (err) {
            btn.disabled = false;
            showToast(err.message);
        }
    }

    async function loadLeaderboard() {
        try {
            const res = await apiFetch('/api/leaderboard.php');
            state.leaderboard = res;
            renderLeaderboard();
        } catch (err) {
            $('leaderboard-list').innerHTML = `<p class="muted center-text">${escapeHtml(err.message)}</p>`;
        }
    }

    function renderLeaderboard() {
        const list = $('leaderboard-list');
        const rows = state.rankMode === 'players' ? state.leaderboard.top_players : state.leaderboard.top_trees;
        if (!rows.length) {
            list.innerHTML = '<p class="muted center-text">Hozircha natijalar yo‘q</p>';
            return;
        }
        list.innerHTML = rows.map((r, i) => {
            const cls = i === 0 ? 'm1' : i === 1 ? 'm2' : i === 2 ? 'm3' : '';
            const val = state.rankMode === 'players'
                ? `${r.best_score} ball`
                : `<span class="title-with-ico">${r.ornaments_count} <span class="ico-wrap gold">${ICONS.tree}</span></span>`;
            return `
                <div class="rank-row ${r.is_me ? 'me' : ''}">
                    <div><span class="rank-medal ${cls}">${i + 1}</span>${escapeHtml(r.first_name)}</div>
                    <strong>${val}</strong>
                </div>
            `;
        }).join('');
    }

    // Admin Panel
    async function loadAdminStats() {
        if (!state.me?.is_admin) return;
        try {
            const res = await apiFetch('/api/admin.php?action=stats');
            const s = res.stats;
            $('admin-stats-grid').innerHTML = `
                <div class="stat-tile"><span>Jami foydalanuvchi</span><strong>${s.total_users}</strong></div>
                <div class="stat-tile"><span>Bugungi yangi</span><strong>+${s.today_users}</strong></div>
                <div class="stat-tile"><span>Kechagi yangi</span><strong>+${s.yesterday_users}</strong></div>
                <div class="stat-tile"><span>Rassilka oladigan</span><strong>${s.reachable_users}</strong></div>
                <div class="stat-tile"><span>Bloklaganlar</span><strong>${s.blocked_users}</strong></div>
                <div class="stat-tile"><span>Jami tilaklar</span><strong>${s.total_ornaments}</strong></div>
            `;

            const bh = $('broadcast-history');
            bh.innerHTML = res.broadcasts.map((b) => `
                <div class="admin-item">
                    <div><b>#${b.id}</b> · Holat: <b>${escapeHtml(b.status)}</b> (${b.sent_count}/${b.total_users}, blok: ${b.blocked_count}, xato: ${b.failed_count})</div>
                    <div class="muted small">${escapeHtml((b.message_text || '[Media]').slice(0, 70))}</div>
                    ${['pending', 'running'].includes(b.status) ? `<div class="admin-item-actions"><button class="pill-btn" data-cancel-bc="${b.id}"><span class="ico-wrap">${ICONS.stop}</span> To‘xtatish</button></div>` : ''}
                </div>
            `).join('') || '<p class="muted small">Hali rassilka qilinmagan</p>';

            bh.querySelectorAll('[data-cancel-bc]').forEach((btn) => {
                btn.onclick = async () => {
                    await apiFetch('/api/admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'cancel_broadcast', id: Number(btn.dataset.cancelBc) }),
                    });
                    loadAdminStats();
                };
            });

            const hasActiveBc = res.broadcasts.some((b) => ['pending', 'running'].includes(b.status));
            clearTimeout(state.adminPollTimer);
            if (hasActiveBc && !$('tab-admin').classList.contains('hidden')) {
                state.adminPollTimer = setTimeout(loadAdminStats, 3000);
            }

            const cl = $('admin-channels-list');
            cl.innerHTML = res.channels.map((c) => `
                <div class="admin-item">
                    <div><b>${escapeHtml(c.title)}</b> (${escapeHtml(c.chat_id)}) · ${Number(c.is_active) === 1 ? `${ICONS.dotGreen} Aktiv` : `${ICONS.dotGray} O‘chiq`}</div>
                    <div class="admin-item-actions">
                        <button class="pill-btn" data-toggle-ch="${c.id}">${Number(c.is_active) === 1 ? 'O‘chirish' : 'Yoqish'}</button>
                        <button class="pill-btn" data-del-ch="${c.id}"><span class="ico-wrap">${ICONS.trash}</span> O‘chirish</button>
                    </div>
                </div>
            `).join('') || '<p class="muted small">Majburiy obuna kanallari yo‘q</p>';

            cl.querySelectorAll('[data-toggle-ch]').forEach((btn) => {
                btn.onclick = async () => {
                    await apiFetch('/api/admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'toggle_channel', id: Number(btn.dataset.toggleCh) }),
                    });
                    loadAdminStats();
                };
            });
            cl.querySelectorAll('[data-del-ch]').forEach((btn) => {
                btn.onclick = async () => {
                    await apiFetch('/api/admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete_channel', id: Number(btn.dataset.delCh) }),
                    });
                    loadAdminStats();
                };
            });

            const bl = $('admin-banners-list');
            bl.innerHTML = res.banners.map((b) => `
                <div class="admin-item">
                    <div><b>${escapeHtml(b.title)}</b> · Clicks: <b>${b.clicks}</b> · ${Number(b.is_active) === 1 ? `${ICONS.dotGreen} Aktiv` : `${ICONS.dotGray} O‘chiq`}</div>
                    <div class="admin-item-actions">
                        <button class="pill-btn" data-toggle-bn="${b.id}">${Number(b.is_active) === 1 ? 'O‘chirish' : 'Yoqish'}</button>
                        <button class="pill-btn" data-del-bn="${b.id}"><span class="ico-wrap">${ICONS.trash}</span> O‘chirish</button>
                    </div>
                </div>
            `).join('') || '<p class="muted small">Bannerlar yo‘q</p>';

            bl.querySelectorAll('[data-toggle-bn]').forEach((btn) => {
                btn.onclick = async () => {
                    await apiFetch('/api/admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'toggle_banner', id: Number(btn.dataset.toggleBn) }),
                    });
                    loadAdminStats();
                };
            });
            bl.querySelectorAll('[data-del-bn]').forEach((btn) => {
                btn.onclick = async () => {
                    await apiFetch('/api/admin.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ action: 'delete_banner', id: Number(btn.dataset.delBn) }),
                    });
                    loadAdminStats();
                };
            });
        } catch (err) {
            showToast(err.message);
        }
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

        try {
            const res = await apiFetch('/api/admin.php', { method: 'POST', body: fd });
            if (res.test_sent) {
                showToast('Test xabar botingizga yuborildi!');
            } else {
                showToast('Rassilka ishga tushdi!');
                $('bc-text').value = '';
                $('bc-media').value = '';
                loadAdminStats();
            }
        } catch (err) {
            showToast(err.message);
        }
    }

    function showTab(tabId) {
        document.querySelectorAll('.tab-view').forEach((v) => v.classList.add('hidden'));
        $(tabId).classList.remove('hidden');
        document.querySelectorAll('.nav-item').forEach((n) => n.classList.toggle('active', n.dataset.tab === tabId));

        if (tabId === 'tab-rank') loadLeaderboard();
        if (tabId === 'tab-admin') loadAdminStats();
    }

    async function bootstrap(forceCheckSub = false) {
        if (!state.initData) {
            $('loading-view').classList.add('hidden');
            $('outside-tg').classList.remove('hidden');
            return;
        }

        try {
            const treeQ = getRequestedTreeId();
            const qs = new URLSearchParams();
            if (treeQ) qs.set('tree', treeQ);
            if (forceCheckSub) qs.set('check_sub', '1');
            const qStr = qs.toString();
            const url = qStr ? `/api/bootstrap.php?${qStr}` : '/api/bootstrap.php';
            const data = await apiFetch(url);
            state.me = data.me;

            if (data.subscription_required) {
                renderSubscriptionGate(data.missing_channels || []);
                return;
            }

            $('sub-gate').classList.add('hidden');
            $('loading-view').classList.add('hidden');
            $('main-views').classList.remove('hidden');
            $('bottom-nav').classList.remove('hidden');

            state.ornamentTypes = data.ornament_types || {};
            state.banner = data.banner || null;
            $('game-best-score').textContent = String(state.me.best_score || 0);

            if (state.me.is_admin) {
                $('nav-admin-btn').classList.remove('hidden');
            }
            if (state.me.today_prediction) {
                renderPrediction(state.me.today_prediction);
            }

            renderTree(data.tree);
            renderBanner();
        } catch (err) {
            $('loading-view').innerHTML = `<div class="hero-icon-badge">${ICONS.alert}</div><p>${escapeHtml(err.message)}</p>`;
        }
    }

    // Event Bindings
    hydrateStaticIcons();
    startSnow();
    initGameControls();

    $('sound-toggle').onclick = toggleSound;
    $('sub-check-btn').onclick = () => bootstrap(true);
    $('my-tree-btn').onclick = switchToMyTree;
    $('hang-ornament-btn').onclick = openAddOrnamentModal;
    $('submit-ornament-btn').onclick = submitOrnament;
    $('start-game-btn').onclick = startMiniGame;
    $('open-prediction-btn').onclick = openPrediction;

    $('share-tree-btn').onclick = () => {
        const ownerId = state.tree?.owner?.telegram_id || state.me?.telegram_id;
        const url = state.tree?.share_url || state.me?.my_share_url;
        shareTreeSmart(ownerId, url, 'Mening Yangi yil archamga o‘yinchoq osib, 2027-yil uchun tilak yozib ket!');
    };

    if ($('share-story-btn')) {
        $('share-story-btn').onclick = () => {
            if (typeof tg?.shareToStory !== 'function') return;
            haptic('medium');
            tg.shareToStory(state.me.story_image_url, {
                text: 'Mening Yangi yil archamga o‘yinchoq osib, 2027-yil uchun tilak yozib ket!',
                widget_link: {
                    url: state.me.my_share_url,
                    name: 'Archamga kirish',
                },
            });
        };
    }

    document.querySelectorAll('.nav-item').forEach((btn) => {
        btn.onclick = () => showTab(btn.dataset.tab);
    });

    document.querySelectorAll('.seg-btn').forEach((btn) => {
        btn.onclick = () => {
            state.rankMode = btn.dataset.rank;
            document.querySelectorAll('.seg-btn').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            renderLeaderboard();
        };
    });

    document.querySelectorAll('[data-close]').forEach((btn) => {
        btn.onclick = () => {
            $(btn.dataset.close).classList.add('hidden');
            syncBackButton();
        };
    });

    $('admin-refresh-btn').onclick = loadAdminStats;
    $('bc-test-btn').onclick = () => sendBroadcast('test');
    $('bc-send-btn').onclick = () => {
        const msg = 'Rostdan ham barcha foydalanuvchilarga yuborasizmi?';
        if (typeof tg?.showConfirm === 'function') {
            tg.showConfirm(msg, (ok) => { if (ok) sendBroadcast('send'); });
        } else if (confirm(msg)) {
            sendBroadcast('send');
        }
    };

    $('channel-form').onsubmit = async (e) => {
        e.preventDefault();
        try {
            await apiFetch('/api/admin.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'add_channel',
                    chat_id: $('ch-id').value.trim(),
                    title: $('ch-title').value.trim(),
                    invite_url: $('ch-url').value.trim(),
                }),
            });
            e.target.reset();
            showToast('Kanal qo‘shildi');
            loadAdminStats();
        } catch (err) {
            showToast(err.message);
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
            showToast('Banner saqlandi');
            loadAdminStats();
        } catch (err) {
            showToast(err.message);
        }
    };

    bootstrap();
})();
