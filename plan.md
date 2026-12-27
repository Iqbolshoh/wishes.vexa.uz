# Tilakcha (`@TilakchaBot`) — Loyiha Hujjati, Bajarilgan Ishlar va Claude Uchun Prompt

**Domen (Web App):** `https://tilakcha.vexa.uz` (`*.vexa.uz` muhiti)  
**Telegram Bot:** `@TilakchaBot`  
**Loyiha katalogi:** `/var/www/startups/tilakcha`  
**Repozitoriy:** `https://github.com/Iqbolshoh/tilakcha.vexa.uz`

---

## 1. Hozirgacha Bajarilgan Ishlar (To‘liq Hisobot)

### 1.1. Infratuzilma, Server va Xavfsizlik
- **Nginx + SSL:** `student-app` orqali `tilakcha.vexa.uz` uchun `/etc/nginx/sites-available/student-tilakcha.conf` va Let's Encrypt HTTPS sertifikati (`/etc/letsencrypt/live/tilakcha.vexa.uz/`) sozlandi.
- **Nginx qoidalari:**
  - `/up` -> `200 ok` (healthcheck), `/favicon.ico` -> `204` (vaqtinchalik).
  - `/uploads/` ichida `.php` ijro etilishi bloklangan (`403`).
  - `location ~ \.php$` ichida `try_files $uri =404;` qo‘shilib, mavjud bo‘lmagan `.php` URL lar uchun `Primary script unknown` FastCGI xatolari bartaraf etildi.
  - `.env`, `.git` va yashirin fayllarga HTTP kirish yopildi (`403`).
- **PHP-FPM muhiti:** `php-fpm-students` (`students` user, `open_basedir = /var/www/startups:/var/www/students:/tmp`) ga moslashtirildi.
- **Shrift (`open_basedir` tuzatishi):** `src/DejaVuSans-Bold.ttf` loyiha ichiga joylashtirildi (`public/story.php` shundan foydalanadi).

### 1.2. Ma’lumotlar Bazasi (MySQL 8.4) va Kesh (Redis)
- **MySQL 8.4 (`tilakcha_vexa_db`):** `tilakcha_user` (`127.0.0.1:3306`, `utf8mb4_unicode_ci`) yaratildi va `src/Database.php` da 7 ta InnoDB jadval indekslari bilan qurildi:
  - `users` (`telegram_id` UNIQUE, `referred_by`, `best_score`, `plays_count`, `last_prediction_*`, `is_blocked`, `can_message`, broadcast covering index)
  - `ornaments` (`owner_telegram_id`, `author_telegram_id`, `ornament_type`, `pos_x`, `pos_y`, `message`, `is_anonymous`)
  - `game_scores` (`telegram_id`, `score`, `played_at`)
  - `predictions` (`telegram_id`, `prediction_text`, `lucky_word`, `created_at`)
  - `sponsor_channels` (`chat_id`, `title`, `invite_url`, `is_active`)
  - `banners` (`title`, `subtitle`, `image_url`, `target_url`, `button_text`, `clicks`, `is_active`)
  - `broadcasts` (`admin_telegram_id`, `message_text`, `media_type`, `media_path`, `button_*`, `status`, `sent_count`, `blocked_count`, `failed_count`)
- **Redis Cache (`src/Cache.php`):** Alohida Redis ACL foydalanuvchisi (`tilakcha`, DB `15`, prefix `tilakcha:`) sozlandi:
  - `schema_ready_v1` (DDL tekshiruvini keshlash)
  - `tree:{owner_tid}` (120s TTL — ommaviy archalarni MySQL ga yuk tushirmasdan berish)
  - `leaderboard` (60s TTL — Top-20 ballar va archalar)
  - `sponsor_channels` (300s) va `sub_ok:{tid}` (180s — Telegram `getChatMember` ni kamaytirish)
  - `user:{tid}` (120s), `active_banner` (300s), `admin_stats` (30s), `story_png:{tid}` (300s)
  - Anti-spam rate-limiting (`Cache::hitRateLimit`).

### 1.3. Backend, Bot Webhook va Worker Fayllari
- `src/bootstrap.php` — muhit, vaqt mintaqasi (`Asia/Tashkent`) va yadro klasslarini yuklash.
- `src/Env.php` — `.env` parser va `ADMIN_IDS` tekshiruvi.
- `src/Auth.php` — Telegram WebApp `initData` HMAC-SHA256 tasdiqlash, `upsertUser` (`ON DUPLICATE KEY UPDATE`), `requireApiUser`, `requireAdmin`.
- `src/Telegram.php` — Bot API chaqiruvlari (`sendMessage`, `sendMedia` multipart/CURLFile, `checkSubscriptions`, `notifyNewOrnament`).
- `src/TreeService.php` — 12 ta o‘yinchoq turi, archa darajalari (`1..4`), keshlangan `getTreePayload`.
- `src/Predictions.php` — 2027-yil uchun 20 ta kunlik bashorat va omadli so‘z generatori.
- `public/webhook.php` — Telegram Webhook (`X-Telegram-Bot-Api-Secret-Token` himoyasi):
  - **Faqat `/start`** buyrug‘i (va `tree_<id>`, `ref_<id>` payloadlari).
  - Do‘st havolasidan kirganda darhol do‘stning archasini ochuvchi `web_app` tugmasi + o‘z archasini ochish tugmasi.
  - Majburiy obuna (`check_sub:` callback), `inline_query` (chat/guruhlarga kartochka bilan ulashish), `my_chat_member` (blok/unblok kuzatish).
- `bin/setup_bot.php` — `setWebhook`, `setMyCommands` (faqat `/start`), `setChatMenuButton` (`web_app`).
- `bin/broadcast_worker.php` — CLI fon worker (`~26 xabar/sekund`, `file_id` keshlash, `429` FloodWait kutish, `403` bloklaganlarni belgilash, `cancelled` tekshiruvi).

### 1.4. API Endpointlar (`public/api/`)
- `bootstrap.php` — boshlang‘ich yuklash, majburiy obuna tekshiruvi, archa, banner, `me` ma’lumotlari.
- `tree.php` — boshqa/o‘z archasini reloadsiz yuklash.
- `ornament.php` — o‘yinchoq osish (1 foydalanuvchi 1 archaga max 3 ta, rate-limit, egasiga Telegram bildirishnomasi).
- `game_score.php` — o‘yin natijasini saqlash va rekord yangilash.
- `leaderboard.php` — Top-20 ballar va archalar.
- `prediction.php` — kunlik 2027-yil bashorati.
- `banner_click.php` — banner bosishlar statistikasi.
- `admin.php` — admin statistikasi, rasm/video/tugmali rassilka yaratish/test/bekor qilish, sponsor kanallar va banner boshqaruvi.
- `public/story.php` — PHP GD orqali 720×1280 Story PNG rasm generatsiyasi.

### 1.5. Frontend Boshlang‘ich Versiyasi (`public/`)
- `public/index.php`, `public/assets/app.css`, `public/assets/app.js`, `public/assets/icons.js` — boshlang‘ich Web App interfeysi, qor animatsiyasi, SVG ikonkalar, Canvas mini-o‘yini, Telegram `BackButton`, `switchInlineQuery`, `shareToStory` integratsiyasi.

---

## 2. Claude Uchun Vazifa (Prompt)

Quyidagi promptni **Claude** ga bering — u loyiha arxitekturasi va backendni buzmasdan **dizayn, ikonkalar, responsive moslashuv, ranglar, bot nomi/rasmi va asosiy vizual qismlarni** mukammal darajaga olib chiqadi:

```text
Sen senior Frontend/UI-UX va Telegram Mini App dasturchisan.
Loyiha katalogi: /var/www/startups/tilakcha (https://tilakcha.vexa.uz, Telegram bot: @TilakchaBot).
Avval /var/www/startups/tilakcha/plan.md va mavjud public/index.php, public/assets/app.css, public/assets/app.js, public/assets/icons.js, public/story.php fayllarini o'qib chiq.

MUHIM CHEKLOVLAR (BULARGA TEGMA VA BUZMA):
1. Backend API endpointlari (public/api/*.php), MySQL (src/Database.php), Redis Cache (src/Cache.php), .env, va public/webhook.php mantiqini hamda API JSON kontraktlarini buzma.
2. Botda faqat /start buyrug'i bor — yangi bot buyruqlari qo'shma, hamma narsa Web App ichida bo'ladi.
3. open_basedir (/var/www/startups:/var/www/students:/tmp) cheklovini inobatga ol — tashqi tizim yo'llaridan fayl o'qima.

SEN BAJARISHING KERAK BO'LGAN ASOSIY VAZIFALAR:

1. EMOJI O'RNIGA 100% PROFESSIONAL IKONKALAR (SVG + .ico):
   - Web App UI ichida umuman tizim emojilari ishlatilmasin (hatto matn ichida, tugmalarda, xabarlarda, toastlarda ham).
   - Barcha UI elementlari (navigatsiya, tugmalar, modallar, o'yin HUD, reyting, admin panel, banner, archa darajalari) uchun yagona uslubdagi premium SVG ikonka to'plamidan foydalan (icons.js ni kengaytir va mukammallashtir).
   - Loyiha uchun haqiqiy professional `public/favicon.ico` va `public/assets/apple-touch-icon.png` / SVG favicon yarat va index.php hamda Nginx (/etc/nginx/sites-available/student-tilakcha.conf) da xizmat qilishini ta'minla (204 o'rniga haqiqiy icon bersin).

2. BOTGA MOS NOM, RASM VA BRENDING JOYLASHTIRISH:
   - Botning brendi: "Tilakcha — Yangi Yil Archasi" (@TilakchaBot).
   - Web App header va splash/loading qismi uchun chiroyli maxsus brend logotipi/illyustratsiyasini yaratib joylashtir.
   - Telegram Bot (@TilakchaBot) avatar/botpic uchun va Web App OG/preview uchun mos, sifatli bayramona rasm (masalan, public/assets/bot-avatar.png va public/assets/og-cover.png — PHP GD/SVG->PNG yoki chiroyli vektor asosida) tayyorla va index.php ga OpenGraph meta teglarini qo'sh.
   - public/story.php (Telegram Story kartochkasi) dizaynini ham yanada chiroyli, zamonaviy va bayramona qil (chiroyli archa, yulduzlar, ramka, tiniq yozuvlar).

3. DIZAYNNI TO'LIQ RESPONSIVE VA JUDA MOS RANGLARGA KELTIRISH:
   - Ranglar palitrasini Yangi yil shukuhiga mos, ko'zni charchatmaydigan premium darajaga keltir: chuqur tungi qish moviy-emerald fonlari, iliq oltin aksentlar, bayramona qizil CTA tugmalar, tiniq kontrast va zamonaviy glassmorphism.
   - Telegram WebApp themeParams va viewport (Telegram.WebApp.viewportStableHeight, safe-area-inset-top/bottom) bilan 100% moslashtir.
   - Har qanday ekran o'lchamida mukammal responsive bo'lsin: kichik telefonlar (320px–360px), o'rta/katta telefonlar (375px–430px), planshet va Telegram Desktop oynasi — hech qayerda elementlar kesilib ketmasin, pastki navigatsiya va WebApp banneri kontentni yopib qo'ymasin, gorizontal scroll chiqmasin.

4. ASOSIY VIZUAL QISMLARNI MUKAMMALLASHTIRISH:
   - Archa sahnasi: yanada boy, chiroyli qatlamli Yangi yil archasi illyustratsiyasi, miltillovchi chiroqlar, archa darajasiga qarab (1..4-daraja) archada vizual o'zgarishlar (masalan, oltin effekt, qo'shimcha nur, progress bar).
   - O'yinchoqlar (12 xil): archa ustida chiroyli ko'rinsin, ustiga bosilganda yumshoq animatsiya bilan ochilsin; foydalanuvchi xohlasa archani bosib o'yinchoq joyini ham tanlay olsin yoki avtomatik chiroyli joylashsin.
   - Mini-o'yin ("Sovg'a Tutish"): Canvas o'lchami ekran kengligiga qarab moslashsin (DPR / Retina sharp rendering bilan tiniq chizilsin!), sovg'a tutganda "+10", "+25" kabi uchib chiquvchi (floating score) animatsiyalar va chiroyli zarracha (particle) effektlari qo'shilsin.
   - Modallar, Reyting, 2027 Bashorat qutichasi (ochilish animatsiyasi bilan!) va Admin Panel dizaynini toza, tushunarli va bir xil dizayn tizimida (design system) tartibga keltir.

5. TEKSHIRUV VA DEPLOY:
   - O'zgarishlardan keyin barcha PHP fayllarni `php -l` bilan tekshir.
   - `student-app fix-perms tilakcha` bajar va `chmod 777 /var/www/startups/tilakcha/public/uploads /var/www/startups/tilakcha/storage/logs`.
   - `https://tilakcha.vexa.uz/` va assetlar (css, js, icons, favicon, story.php) HTTP 200 qaytarishini hamda `/var/log/nginx/student_tilakcha_error.log` da xatolar yo'qligini tekshir.
   - Oxirida o'zgarishlarni `git commit` qilib GitHub `main` branchga push qil.
```

---

## 3. Bajarilgan: 2-bo‘lim (dizayn, brending, responsive) — 2026-12-02

- **Ikonkalar:** Web App’da emoji yo‘q — `icons.js` yagona stroke uslubidagi ~60 SVG ikonka + gradient soyali 12 ta o‘yinchoq (gradientlar `index.php` dagi `#orn-defs` spraytida). Server xatolari/bashoratlardagi emoji `cleanText()` bilan UI da olib tashlanadi.
- **Brending:** `assets/logo.svg`, `assets/favicon.svg`, `/favicon.ico` (16/32/48), `apple-touch-icon.png`, `icon-192/512.png`, `og-cover.png` (1200×630), `bot-avatar.png/.jpg`. Manbalar `design/` da, qayta chizish: `bin/render_brand.sh` (chrome-headless-shell + ImageMagick).
- **Bot profili:** nom “Tilakcha — Yangi Yil Archasi”, qisqa/uzun tavsif `bin/setup_bot.php` da; avatar `php bin/setup_bot.php --avatar` (Bot API `setMyProfilePhoto`) bilan o‘rnatildi.
- **Nginx:** `/favicon.ico` endi haqiqiy fayl beradi (204 emas), `/apple-touch-icon.png`, `/assets/` 7 kunlik kesh.
- **Story (`story.php`):** fon `src/assets/story-bg.png` (design/story-bg.html), ustiga GD + Inter shrifti bilan ism va tilaklar soni; JPEG q90 (~170KB).
- **Dizayn tizimi (`app.css`):** tungi navy/emerald fon, oltin aksent, qizil CTA; Telegram `viewportStableHeight`, `safeAreaInset`/`contentSafeAreaInset` → CSS o‘zgaruvchilar; 320px dan desktopgacha responsive, pastki nav + banner balandligi o‘lchanib kontent yopilmaydi; modallar mobil’da bottom-sheet.
- **Archa:** qatlamli SVG archa, chiroqlar, daraja effektlari (2: chiroqlar yonadi, 3: sovg‘alar + nur, 4: oltin aura/tinsel), progress bar; o‘yinchoq avtomatik bo‘sh joyga yoki “O‘zim tanlayman” rejimida archaga bosib joylanadi (backend chegaralari 18–82 / 20–84 % hisobga olingan).
- **O‘yin:** DPR-tiniq canvas, ekran o‘lchamiga moslashadi, vaqtga asoslangan fizika, “+10/−20” uchuvchi ballar, zarrachalar, xato tutganda silkinish; o‘yin paytida vertikal swipe o‘chiriladi va banner yashiriladi.
- **Bashorat:** sovg‘a qutisi silkinib ochiladi, konfetti, matn animatsiya bilan chiqadi. Reyting/Admin bir xil komponentlarda (stat-tile, status-chip, progress).
- **Shaxsiy taklif kartochkasi (OG):** `/t/{id}` (nginx → `public/t.php`) OG teglar bilan, rasm `og.php?id=&n=` — ism + tilaklar soni + archa (1200×630 JPEG, fon `design/og-share-bg.html`, kesh `storage/og/{id}-{count}.jpg`). Inline ulashish xabari shu havolani katta preview bilan (`prefer_large_media`, rasm matn ustida) yuboradi; Web App ulashishi ham `/t/{id}` beradi. TelegramBot `/t/` va `og.php` ni o‘qiyotgani loglarda tasdiqlandi.
- **Rasm + tugmali ulashish (2026-12-02):** Web App “Tabriklash” va “Ulashish” tugmalari `api/share.php` → `savePreparedInlineMessage` → `Telegram.WebApp.shareMessage()` orqali istalgan chat/guruh/kanalga **rasm + matn + tugma** yuboradi (inline rejim shart emas). Ikki kartochka: tabrik (`og.php?t=greet`, “X sizni Yangi yil bilan tabriklaydi!”, fon `design/og-greet-bg.html`) va archaga taklif. Eski Telegram’da `/t/{id}` havolasi (preview’da shu kartochka). Webhook inline javobi ham shu 2 ta foto natijani beradi — ishlashi uchun BotFather’da `/setinline` yoqilishi kerak (hozir o‘chiq).

## New Uzbek Latin alphabet — 2026-12-27 (owner)
- All Uzbek copy is STORED in the new alphabet (o‘→ö, g‘→ğ, sh→ş, ch→ç): bot texts and buttons (`webhook.php`, `Telegram.php`, `ShareCard.php`), Web App (`index.php`, `assets/app.js`), API errors, predictions, ornament labels, `t.php`/`story.php`, `bin/setup_bot.php` (profile re-published). No runtime converter.
- Kept as typed: the brand “Tilakcha”/`@TilakchaBot`, keys, SQL, CSS classes, URLs. Copy still uses “siz”.
- Brand images re-rendered from `design/` (og-cover, og-share-bg, og-greet-bg, story-bg; only those four), `storage/og` card cache emptied.
