# Tilakcha (`@TilakchaBot`) — Loyiha Hujjati, Bajarilgan Işlar va Claude Uçun Prompt

**Domen (Web App):** `https://tilakcha.vexa.uz` (`*.vexa.uz` muhiti)  
**Telegram Bot:** `@TilakchaBot`  
**Loyiha katalogi:** `/var/www/startups/tilakcha`  
**Repozitoriy:** `https://github.com/Iqbolshoh/tilakcha.vexa.uz`

---

## 1. Hozirgaça Bajarilgan Işlar (Töliq Hisobot)

### 1.1. Infratuzilma, Server va Xavfsizlik
- **Nginx + SSL:** `student-app` orqali `tilakcha.vexa.uz` uçun `/etc/nginx/sites-available/student-tilakcha.conf` va Let's Encrypt HTTPS sertifikati (`/etc/letsencrypt/live/tilakcha.vexa.uz/`) sozlandi.
- **Nginx qoidalari:**
  - `/up` -> `200 ok` (healthcheck), `/favicon.ico` -> `204` (vaqtinçalik).
  - `/uploads/` içida `.php` ijro etilişi bloklangan (`403`).
  - `location ~ \.php$` içida `try_files $uri =404;` qöşilib, mavjud bölmagan `.php` URL lar uçun `Primary script unknown` FastCGI xatolari bartaraf etildi.
  - `.env`, `.git` va yaşirin fayllarga HTTP kiriş yopildi (`403`).
- **PHP-FPM muhiti:** `php-fpm-students` (`students` user, `open_basedir = /var/www/startups:/var/www/students:/tmp`) ga moslaştirildi.
- **Şrift (`open_basedir` tuzatişi):** `src/DejaVuSans-Bold.ttf` loyiha içiga joylaştirildi (`public/story.php` şundan foydalanadi).

### 1.2. Ma’lumotlar Bazasi (MySQL 8.4) va Keş (Redis)
- **MySQL 8.4 (`tilakcha_vexa_db`):** `tilakcha_user` (`127.0.0.1:3306`, `utf8mb4_unicode_ci`) yaratildi va `src/Database.php` da 7 ta InnoDB jadval indekslari bilan qurildi:
  - `users` (`telegram_id` UNIQUE, `referred_by`, `best_score`, `plays_count`, `last_prediction_*`, `is_blocked`, `can_message`, broadcast covering index)
  - `ornaments` (`owner_telegram_id`, `author_telegram_id`, `ornament_type`, `pos_x`, `pos_y`, `message`, `is_anonymous`)
  - `game_scores` (`telegram_id`, `score`, `played_at`)
  - `predictions` (`telegram_id`, `prediction_text`, `lucky_word`, `created_at`)
  - `sponsor_channels` (`chat_id`, `title`, `invite_url`, `is_active`)
  - `banners` (`title`, `subtitle`, `image_url`, `target_url`, `button_text`, `clicks`, `is_active`)
  - `broadcasts` (`admin_telegram_id`, `message_text`, `media_type`, `media_path`, `button_*`, `status`, `sent_count`, `blocked_count`, `failed_count`)
- **Redis Cache (`src/Cache.php`):** Alohida Redis ACL foydalanuvçisi (`tilakcha`, DB `15`, prefix `tilakcha:`) sozlandi:
  - `schema_ready_v1` (DDL tekşiruvini keşlaş)
  - `tree:{owner_tid}` (120s TTL — ommaviy arçalarni MySQL ga yuk tuşirmasdan beriş)
  - `leaderboard` (60s TTL — Top-20 ballar va arçalar)
  - `sponsor_channels` (300s) va `sub_ok:{tid}` (180s — Telegram `getChatMember` ni kamaytiriş)
  - `user:{tid}` (120s), `active_banner` (300s), `admin_stats` (30s), `story_png:{tid}` (300s)
  - Anti-spam rate-limiting (`Cache::hitRateLimit`).

### 1.3. Backend, Bot Webhook va Worker Fayllari
- `src/bootstrap.php` — muhit, vaqt mintaqasi (`Asia/Tashkent`) va yadro klasslarini yuklaş.
- `src/Env.php` — `.env` parser va `ADMIN_IDS` tekşiruvi.
- `src/Auth.php` — Telegram WebApp `initData` HMAC-SHA256 tasdiqlaş, `upsertUser` (`ON DUPLICATE KEY UPDATE`), `requireApiUser`, `requireAdmin`.
- `src/Telegram.php` — Bot API çaqiruvlari (`sendMessage`, `sendMedia` multipart/CURLFile, `checkSubscriptions`, `notifyNewOrnament`).
- `src/TreeService.php` — 12 ta öyinçoq turi, arça darajalari (`1..4`), keşlangan `getTreePayload`.
- `src/Predictions.php` — 2027-yil uçun 20 ta kunlik başorat va omadli söz generatori.
- `public/webhook.php` — Telegram Webhook (`X-Telegram-Bot-Api-Secret-Token` himoyasi):
  - **Faqat `/start`** buyruği (va `tree_<id>`, `ref_<id>` payloadlari).
  - Döst havolasidan kirganda darhol döstning arçasini oçuvçi `web_app` tugmasi + öz arçasini oçiş tugmasi.
  - Majburiy obuna (`check_sub:` callback), `inline_query` (çat/guruhlarga kartoçka bilan ulaşiş), `my_chat_member` (blok/unblok kuzatiş).
- `bin/setup_bot.php` — `setWebhook`, `setMyCommands` (faqat `/start`), `setChatMenuButton` (`web_app`).
- `bin/broadcast_worker.php` — CLI fon worker (`~26 xabar/sekund`, `file_id` keşlaş, `429` FloodWait kutiş, `403` bloklaganlarni belgilaş, `cancelled` tekşiruvi).

### 1.4. API Endpointlar (`public/api/`)
- `bootstrap.php` — boşlanğiç yuklaş, majburiy obuna tekşiruvi, arça, banner, `me` ma’lumotlari.
- `tree.php` — boşqa/öz arçasini reloadsiz yuklaş.
- `ornament.php` — öyinçoq osiş (1 foydalanuvçi 1 arçaga max 3 ta, rate-limit, egasiga Telegram bildirişnomasi).
- `game_score.php` — öyin natijasini saqlaş va rekord yangilaş.
- `leaderboard.php` — Top-20 ballar va arçalar.
- `prediction.php` — kunlik 2027-yil başorati.
- `banner_click.php` — banner bosişlar statistikasi.
- `admin.php` — admin statistikasi, rasm/video/tugmali rassilka yaratiş/test/bekor qiliş, sponsor kanallar va banner boşqaruvi.
- `public/story.php` — PHP GD orqali 720×1280 Story PNG rasm generatsiyasi.

### 1.5. Frontend Boşlanğiç Versiyasi (`public/`)
- `public/index.php`, `public/assets/app.css`, `public/assets/app.js`, `public/assets/icons.js` — boşlanğiç Web App interfeysi, qor animatsiyasi, SVG ikonkalar, Canvas mini-öyini, Telegram `BackButton`, `switchInlineQuery`, `shareToStory` integratsiyasi.

---

## 2. Claude Uçun Vazifa (Prompt)

Quyidagi promptni **Claude** ga bering — u loyiha arxitekturasi va backendni buzmasdan **dizayn, ikonkalar, responsive moslaşuv, ranglar, bot nomi/rasmi va asosiy vizual qismlarni** mukammal darajaga olib çiqadi:

```text
Sen senior Frontend/UI-UX va Telegram Mini App dasturçisan.
Loyiha katalogi: /var/www/startups/tilakcha (https://tilakcha.vexa.uz, Telegram bot: @TilakchaBot).
Avval /var/www/startups/tilakcha/plan.md va mavjud public/index.php, public/assets/app.css, public/assets/app.js, public/assets/icons.js, public/story.php fayllarini öqib çiq.

MUHIM ÇEKLOVLAR (BULARGA TEGMA VA BUZMA):
1. Backend API endpointlari (public/api/*.php), MySQL (src/Database.php), Redis Cache (src/Cache.php), .env, va public/webhook.php mantiqini hamda API JSON kontraktlarini buzma.
2. Botda faqat /start buyruği bor — yangi bot buyruqlari qöşma, hamma narsa Web App içida böladi.
3. open_basedir (/var/www/startups:/var/www/students:/tmp) çeklovini inobatga ol — taşqi tizim yöllaridan fayl öqima.

SEN BAJARIŞING KERAK BÖLGAN ASOSIY VAZIFALAR:

1. EMOJI ÖRNIGA 100% PROFESSIONAL IKONKALAR (SVG + .ico):
   - Web App UI içida umuman tizim emojilari işlatilmasin (hatto matn içida, tugmalarda, xabarlarda, toastlarda ham).
   - Barça UI elementlari (navigatsiya, tugmalar, modallar, öyin HUD, reyting, admin panel, banner, arça darajalari) uçun yagona uslubdagi premium SVG ikonka töplamidan foydalan (icons.js ni kengaytir va mukammallaştir).
   - Loyiha uçun haqiqiy professional `public/favicon.ico` va `public/assets/apple-touch-icon.png` / SVG favicon yarat va index.php hamda Nginx (/etc/nginx/sites-available/student-tilakcha.conf) da xizmat qilişini ta'minla (204 örniga haqiqiy icon bersin).

2. BOTGA MOS NOM, RASM VA BRENDING JOYLAŞTIRIŞ:
   - Botning brendi: "Tilakcha — Yangi Yil Arçasi" (@TilakchaBot).
   - Web App header va splash/loading qismi uçun çiroyli maxsus brend logotipi/illyustratsiyasini yaratib joylaştir.
   - Telegram Bot (@TilakchaBot) avatar/botpic uçun va Web App OG/preview uçun mos, sifatli bayramona rasm (masalan, public/assets/bot-avatar.png va public/assets/og-cover.png — PHP GD/SVG->PNG yoki çiroyli vektor asosida) tayyorla va index.php ga OpenGraph meta teglarini qöş.
   - public/story.php (Telegram Story kartoçkasi) dizaynini ham yanada çiroyli, zamonaviy va bayramona qil (çiroyli arça, yulduzlar, ramka, tiniq yozuvlar).

3. DIZAYNNI TÖLIQ RESPONSIVE VA JUDA MOS RANGLARGA KELTIRIŞ:
   - Ranglar palitrasini Yangi yil şukuhiga mos, közni çarçatmaydigan premium darajaga keltir: çuqur tungi qiş moviy-emerald fonlari, iliq oltin aksentlar, bayramona qizil CTA tugmalar, tiniq kontrast va zamonaviy glassmorphism.
   - Telegram WebApp themeParams va viewport (Telegram.WebApp.viewportStableHeight, safe-area-inset-top/bottom) bilan 100% moslaştir.
   - Har qanday ekran ölçamida mukammal responsive bölsin: kiçik telefonlar (320px–360px), örta/katta telefonlar (375px–430px), planşet va Telegram Desktop oynasi — heç qayerda elementlar kesilib ketmasin, pastki navigatsiya va WebApp banneri kontentni yopib qöymasin, gorizontal scroll çiqmasin.

4. ASOSIY VIZUAL QISMLARNI MUKAMMALLAŞTIRIŞ:
   - Arça sahnasi: yanada boy, çiroyli qatlamli Yangi yil arçasi illyustratsiyasi, miltillovçi çiroqlar, arça darajasiga qarab (1..4-daraja) arçada vizual özgarişlar (masalan, oltin effekt, qöşimça nur, progress bar).
   - Öyinçoqlar (12 xil): arça ustida çiroyli körinsin, ustiga bosilganda yumşoq animatsiya bilan oçilsin; foydalanuvçi xohlasa arçani bosib öyinçoq joyini ham tanlay olsin yoki avtomatik çiroyli joylaşsin.
   - Mini-öyin ("Sovğa Tutiş"): Canvas ölçami ekran kengligiga qarab moslaşsin (DPR / Retina sharp rendering bilan tiniq çizilsin!), sovğa tutganda "+10", "+25" kabi uçib çiquvçi (floating score) animatsiyalar va çiroyli zarraça (particle) effektlari qöşilsin.
   - Modallar, Reyting, 2027 Başorat qutiçasi (oçiliş animatsiyasi bilan!) va Admin Panel dizaynini toza, tuşunarli va bir xil dizayn tizimida (design system) tartibga keltir.

5. TEKŞIRUV VA DEPLOY:
   - Özgarişlardan keyin barça PHP fayllarni `php -l` bilan tekşir.
   - `student-app fix-perms tilakcha` bajar va `chmod 777 /var/www/startups/tilakcha/public/uploads /var/www/startups/tilakcha/storage/logs`.
   - `https://tilakcha.vexa.uz/` va assetlar (css, js, icons, favicon, story.php) HTTP 200 qaytarişini hamda `/var/log/nginx/student_tilakcha_error.log` da xatolar yöqligini tekşir.
   - Oxirida özgarişlarni `git commit` qilib GitHub `main` branchga push qil.
```

---

## 3. Bajarilgan: 2-bölim (dizayn, brending, responsive) — 2026-12-02

- **Ikonkalar:** Web App’da emoji yöq — `icons.js` yagona stroke uslubidagi ~60 SVG ikonka + gradient soyali 12 ta öyinçoq (gradientlar `index.php` dagi `#orn-defs` spraytida). Server xatolari/başoratlardagi emoji `cleanText()` bilan UI da olib taşlanadi.
- **Brending:** `assets/logo.svg`, `assets/favicon.svg`, `/favicon.ico` (16/32/48), `apple-touch-icon.png`, `icon-192/512.png`, `og-cover.png` (1200×630), `bot-avatar.png/.jpg`. Manbalar `design/` da, qayta çiziş: `bin/render_brand.sh` (chrome-headless-shell + ImageMagick).
- **Bot profili:** nom “Tilakcha — Yangi Yil Arçasi”, qisqa/uzun tavsif `bin/setup_bot.php` da; avatar `php bin/setup_bot.php --avatar` (Bot API `setMyProfilePhoto`) bilan örnatildi.
- **Nginx:** `/favicon.ico` endi haqiqiy fayl beradi (204 emas), `/apple-touch-icon.png`, `/assets/` 7 kunlik keş.
- **Story (`story.php`):** fon `src/assets/story-bg.png` (design/story-bg.html), ustiga GD + Inter şrifti bilan ism va tilaklar soni; JPEG q90 (~170KB).
- **Dizayn tizimi (`app.css`):** tungi navy/emerald fon, oltin aksent, qizil CTA; Telegram `viewportStableHeight`, `safeAreaInset`/`contentSafeAreaInset` → CSS özgaruvçilar; 320px dan desktopgaça responsive, pastki nav + banner balandligi ölçanib kontent yopilmaydi; modallar mobil’da bottom-sheet.
- **Arça:** qatlamli SVG arça, çiroqlar, daraja effektlari (2: çiroqlar yonadi, 3: sovğalar + nur, 4: oltin aura/tinsel), progress bar; öyinçoq avtomatik böş joyga yoki “Özim tanlayman” rejimida arçaga bosib joylanadi (backend çegaralari 18–82 / 20–84 % hisobga olingan).
- **Öyin:** DPR-tiniq canvas, ekran ölçamiga moslaşadi, vaqtga asoslangan fizika, “+10/−20” uçuvçi ballar, zarraçalar, xato tutganda silkiniş; öyin paytida vertikal swipe öçiriladi va banner yaşiriladi.
- **Başorat:** sovğa qutisi silkinib oçiladi, konfetti, matn animatsiya bilan çiqadi. Reyting/Admin bir xil komponentlarda (stat-tile, status-chip, progress).
- **Şaxsiy taklif kartoçkasi (OG):** `/t/{id}` (nginx → `public/t.php`) OG teglar bilan, rasm `og.php?id=&n=` — ism + tilaklar soni + arça (1200×630 JPEG, fon `design/og-share-bg.html`, keş `storage/og/{id}-{count}.jpg`). Inline ulaşiş xabari şu havolani katta preview bilan (`prefer_large_media`, rasm matn ustida) yuboradi; Web App ulaşişi ham `/t/{id}` beradi. TelegramBot `/t/` va `og.php` ni öqiyotgani loglarda tasdiqlandi.
- **Rasm + tugmali ulaşiş (2026-12-02):** Web App “Tabriklaş” va “Ulaşiş” tugmalari `api/share.php` → `savePreparedInlineMessage` → `Telegram.WebApp.shareMessage()` orqali istalgan çat/guruh/kanalga **rasm + matn + tugma** yuboradi (inline rejim şart emas). Ikki kartoçka: tabrik (`og.php?t=greet`, “X sizni Yangi yil bilan tabriklaydi!”, fon `design/og-greet-bg.html`) va arçaga taklif. Eski Telegram’da `/t/{id}` havolasi (preview’da şu kartoçka). Webhook inline javobi ham şu 2 ta foto natijani beradi — işlaşi uçun BotFather’da `/setinline` yoqilişi kerak (hozir öçiq).

## New Uzbek Latin alphabet — 2026-12-27 (owner)
- All Uzbek copy is STORED in the new alphabet (o‘→ö, g‘→ğ, sh→ş, ch→ç): bot texts and buttons (`webhook.php`, `Telegram.php`, `ShareCard.php`), Web App (`index.php`, `assets/app.js`), API errors, predictions, ornament labels, `t.php`/`story.php`, `bin/setup_bot.php` (profile re-published). No runtime converter.
- Kept as typed: the brand “Tilakcha”/`@TilakchaBot`, keys, SQL, CSS classes, URLs. Copy still uses “siz”.
- Brand images re-rendered from `design/` (og-cover, og-share-bg, og-greet-bg, story-bg; only those four), `storage/og` card cache emptied.
