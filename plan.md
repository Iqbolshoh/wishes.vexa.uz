# 🎄 Tilakcha (`@TilakchaBot`) — Loyiha Rejasi

**Domen (Web App):** `https://tilakcha.vexa.uz` (`*.vexa.uz` muhiti)  
**Telegram Bot:** `@TilakchaBot`  
**Repozitoriy:** `https://github.com/Iqbolshoh/tilakcha.vexa.uz`

---

## 1. Loyiha Maqsadi va Konsepsiya

Yangi yil shukuhida odamlar bir-biriga o‘zi xohlab tarqatadigan **100% Web App (Telegram Mini App) ga asoslangan viral loyiha** yaratish.

Asosiy tamoyil:
- Botda **faqat `/start`** buyrug‘i bo‘ladi — boshqa hech qanday buyruqlar (`/help`, `/top`, `/admin` va b.) bo‘lmaydi.
- Barcha funksiyalar (archa, tilaklar, o‘yin, reyting, bashorat, admin panel) **to‘liq Web App ichida** ishlaydi.
- Bot menyusidagi tugma ham to‘g‘ridan-to‘g‘ri **Web App** ni ochadi.
- Har bir do‘st havoladan kirib `/start` bosganida bazaga yangi obunachi qo‘shiladi va keyinchalik admin Web App ichidan barcha bazaga reklama rassilkasini yuborishi mumkin bo‘ladi.

---

## 2. Viral Mexanika (Foydalanuvchi Oqimi)

1. **Kirish (`/start`):** Foydalanuvchi `@TilakchaBot` ga `/start` bosadi (yoki do‘stining linki orqali: `https://t.me/TilakchaBot?start=tree_<id>`).
2. **Majburiy Obuna (ixtiyoriy):** Agar admin panelda sponsor kanallar yoqilgan bo‘lsa, bot `/start` da obunani tekshiradi va obuna bo‘lingach Web App tugmasini chiqaradi (shuningdek Web App ichida ham tekshiriladi).
3. **Web App Ochilishi:** Bitta **"🎄 Archamni ochish"** (`web_app`) tugmasi orqali to‘liq ekranli Yangi yil Web App ochiladi.
4. **Boshqalarga Ulashish:** Foydalanuvchi Web App ichidagi **"Do‘stlarga yuborish"** tugmasini bosadi. Telegram ulashish oynasi (`t.me/share/url`) ochilib, foydalanuvchining shaxsiy taklif linki (`https://t.me/TilakchaBot?start=tree_<user_id>`) va tayyor matn ketadi:  
   *«🎄 Mening Yangi yil archamga o‘yinchoq osib, 2027-yil uchun tilak yozib ket!»*
5. **Do‘sti Linkni Bosganda (Unda Ham Ochilishi):**
   - Do‘sti linkni bosganda `@TilakchaBot` ochiladi va **START** tugmasini bosadi (shu payt u avtomatik sizning bot bazangizga obunachi bo‘lib tushadi — keyinchalik reklama rassilkasi yuborish uchun!).
   - Bot darhol do‘stiga **"🎄 [Ism]ning archasini ochish"** (`web_app` URL: `https://tilakcha.vexa.uz/?tree=<owner_id>`) tugmasini yuboradi.
   - Tugmani bosishi bilan **unda ham Web App ochiladi** va to‘g‘ridan-to‘g‘ri o‘sha do‘stining archasi chiqadi.
   - Qo‘shimcha sifatida Web App `startapp=tree_<id>` (`tgWebAppStartParam`) parametrini ham qo‘llab-quvvatlaydi — qanday linkdan kirilmasin, boshqa odamda ham archa muammosiz ochiladi.
6. **Tilak Qoldirish, Bildirishnoma va Zanjir:**
   - Do‘sti 12+ xil o‘yinchoqdan birini tanlaydi, tilak yozadi (ismli yoki anonim) va archaga osadi.
   - Archa egasiga botdan darhol xabar boradi: *«✨ Archangezga yangi o‘yinchoq va tilak qo‘shildi!»* (tagida Web App tugmasi bilan).
   - O‘yinchoq osgan do‘stga Web App ichida darhol **«🎄 Endi o‘z archangni och!»** tugmasi chiqadi — bosib o‘z archasiga o‘tadi va o‘z linkini boshqalarga tarqatadi.

---

## 3. Web App (Telegram Mini App) Funksiyalari

Butun loyiha 4 ta asosiy tab/bo‘limdan iborat yagona tezkor Web App bo‘ladi:

### 3.1. Yangi Yil Atmosferasi va Dizayn
- Mobil qurilmalarga to‘liq mos (mobile-first), tezkor yuklanadigan interfeys.
- Qor yog‘ish animatsiyasi (Canvas), miltillovchi girlyanda chiroqlari, Yangi yil ohangi (yoqish/o‘chirish tugmasi).
- Telegram WebApp API (`expand()`, `MainButton`, `BackButton`, `HapticFeedback`, `openTelegramLink()`) bilan to‘liq integratsiya.

### 3.2. Tab 1: "Archa" (Mening Archam / Do‘stning Archasi)
- Archa ustida do‘stlar osgan o‘yinchoqlar (yulduzcha, sharcha, qo‘ng‘iroqcha, qorbobo, sovg‘a, mandarin, konfet va b.).
- O‘yinchoqni bosganda ichidagi tilak va yuboruvchi ismi (yoki "Sirli do‘st") chiroyli tabrik oynasida ochiladi.
- **Archa darajalari:** Yig‘ilgan o‘yinchoqlar soniga qarab archa ko‘rinishi boyib boradi (5, 15, 30+ o‘yinchoqda maxsus bezaklar va oltin yulduz ochiladi).
- **Tilak qoldirish oynasi:** Do‘stning archasida o‘yinchoq turini tanlash, tilak matni, anonim yoki ismli yuborish.
- **Ulashish tugmasi:** Bir bosishda Telegram chat/guruh/story ga link tarqatish.

### 3.3. Tab 2: "O‘yin" ("Sovg‘a Tutish" Mini-o‘yini)
- 15–20 soniyalik tezkor arkada o‘yin: yuqoridan tushayotgan sovg‘alar, mandarinlar va yulduzchalarni Qorbobo qopchasiga tutish (barmoq bilan chap-o‘ng boshqaruv).
- Tushayotgan muz bo‘laklari yoki ko‘mirga tegmaslik kerak (ball/jon ayiriladi).
- O‘yin yakunida ball, shaxsiy rekord va **"Mendan ko‘p ball to‘pla!"** ulashish tugmasi.

### 3.4. Tab 3: "Reyting & Bashorat"
- **Top-20 Umumiy Reyting (Leaderboard):** Eng ko‘p ball to‘plagan va eng ko‘p o‘yinchoq yig‘gan foydalanuvchilar ro‘yxati.
- **2027-yil Bashorati (Sehrli Quticha):** Kuniga 1 marta sehrli sovg‘a qutisini ochib, 2027-yil uchun kulgili/motivatsion shaxsiy bashorat va tabrik kartochkasini olish.

### 3.5. Web App Reklama Banneri
- Sahifa ostida (yoki o‘yin yakuni oynasida) admin paneldan boshqariladigan homiy banneri (sarlavha, rasm, havola va bosishlar statistikasi).

---

## 4. Telegram Bot (`@TilakchaBot` — Minimalistik)

Botda **faqat bitta `/start` buyrug‘i** bo‘ladi (boshqa komandalar yo‘q). Botning vazifasi faqat:
1. `/start` (va `tree_<id>`, `ref_<id>` payloadlari):
   - Foydalanuvchini bazada ro‘yxatdan o‘tkazish va referalni bog‘lash.
   - Majburiy obunani tekshirish (agar yoqilgan bo‘lsa).
   - Bitta **Web App ochish** tugmasini yuborish (agar `tree_<id>` bilan kirgan bo‘lsa, Web App to‘g‘ridan-to‘g‘ri o‘sha do‘stining archasini ochadi).
2. **Menu Button:** Chat pastidagi ko‘k menyu tugmasi to‘g‘ridan-to‘g‘ri `https://tilakcha.vexa.uz` Web App ni ochadi.
3. **Avtomatik bildirishnomalar:** Archaga yangi tilak/o‘yinchoq osilganda egasiga xabar yuborish (tagida Web App tugmasi bilan).

---

## 5. Admin Panel (Web App Ichida)

Admin komandalari ham bo‘lmaydi — `.env` dagi `ADMIN_IDS` ga kiruvchi admin Web App ni ochganida avtomatik **"⚙️ Admin"** bo‘limi (tabi) ko‘rinadi (oddiy foydalanuvchilarga ko‘rinmaydi va serverda `initData` orqali tekshiriladi):

1. **Statistika:**
   - Jami foydalanuvchilar, bugungi va haftalik o‘sish.
   - Faol foydalanuvchilar vs botni bloklaganlar soni.
   - Jami archalar, osilgan o‘yinchoqlar/tilaklar va o‘ynalgan o‘yinlar soni.
2. **Reklama Rassilkasi (Broadcast):**
   - Web App ichidan reklama yaratish: matn (HTML), rasm/video yuklash, inline URL tugma (matn + havola) qo‘shish.
   - O‘ziga test qilib yuborib ko‘rish (Preview) va barcha bazaga yuborish.
   - Fon worker (queue) orqali Telegram limitlariga mos ravishda (~25 xabar/sekund) xavfsiz tarqatish.
   - Real vaqt progressi (yuborildi / xato / bloklaganlar) va bekor qilish imkoni.
3. **Majburiy Obuna (Sponsor Kanallar):**
   - Kanal qo‘shish (`chat_id` / `@username` + taklif havolasi), yoqish/o‘chirish, o‘chirib tashlash.
4. **Web App Banner Boshqaruvi:**
   - Banner matni, rasmi, linkini o‘zgartirish, yoqish/o‘chirish va click sonini ko‘rish.

---

## 6. Texnik Arxitektura va Server (`*.vexa.uz`)

Loyiha serverdagi `*.vexa.uz` (`/var/www/startups/tilakcha`) infratuzilmasiga mos va yengil holda quriladi:

- **Backend & Bot Webhook:** PHP 8.5 + **MySQL 8.4 (InnoDB)** + **Redis Cache** — yuqori yuklama (ko‘p foydalanuvchi bir vaqtda kirganda) qotmasdan ishlash uchun.
- **Keshlash (Redis ACL `tilakcha:*`):** Archalar (`tree:{id}`), Top-20 reyting (`leaderboard`), homiy kanallar, obuna tasdig‘i (`sub_ok:{id}`), aktiv banner, admin statistikasi va rate-limiting Redisda saqlanadi.
- **Telegram Native Imkoniyatlar:** `WebApp.BackButton`, `HapticFeedback`, `showConfirm`, `switchInlineQuery` (inline kartochka bilan ulashish) va `shareToStory` (dinamik PNG Story kartochka).
- **Rassilka Worker:** PHP CLI background worker (`bin/broadcast_worker.php`) — ko‘p sonli foydalanuvchilarga timeoutsiz reklama tarqatish uchun.
- **Frontend (Telegram Mini App):** Sof HTML5 + CSS3 + Vanilla JS + HTML5 Canvas (ortiqcha og‘ir kutubxonalarsiz, tezkor ochiladi).
- **Web Server va SSL:** Nginx + Let's Encrypt HTTPS (`https://tilakcha.vexa.uz`).

### Xavfsizlik Choralari
- **Telegram `initData` tekshiruvi:** Har bir Web App API so‘rovi `HMAC-SHA256` orqali serverda tasdiqlanadi (admin API lari qo‘shimcha ravishda `ADMIN_IDS` bo‘yicha tekshiriladi).
- **Webhook himoyasi:** Telegram `X-Telegram-Bot-Api-Secret-Token` sarlavhasi bilan tekshiruv.
- **Maxfiy ma’lumotlar:** `BOT_TOKEN`, `ADMIN_IDS`, `WEBHOOK_SECRET` faqat `.env` faylida saqlanadi va GitHub ga yuklanmaydi (`.gitignore`).
- **Ma’lumotlar bazasi xavfsizligi:** SQLite fayllari web-root dan tashqarida saqlanadi va Nginx orqali yopiladi; barcha so‘rovlar PDO prepared statements bilan yoziladi.

---

## 7. Ma’lumotlar Bazasi Sxemasi (MySQL 8.4 InnoDB)

- `users` — foydalanuvchilar (`id`, `telegram_id`, `username`, `first_name`, `referred_by`, `best_score`, `plays_count`, `last_prediction_at`, `is_blocked`, `created_at`)
- `ornaments` — archaga osilgan o‘yinchoqlar va tilaklar (`id`, `owner_user_id`, `author_user_id`, `author_name`, `is_anonymous`, `ornament_type`, `pos_x`, `pos_y`, `message`, `created_at`)
- `game_scores` — mini-o‘yin natijalari (`id`, `user_id`, `score`, `played_at`)
- `predictions` — 2027-yil bashoratlari tarixi (`id`, `user_id`, `prediction_text`, `created_at`)
- `sponsor_channels` — majburiy obuna kanallari (`id`, `chat_id`, `title`, `invite_url`, `is_active`, `created_at`)
- `banners` — Web App reklama bannerlari (`id`, `title`, `subtitle`, `image_url`, `target_url`, `clicks`, `is_active`)
- `broadcasts` — reklama rassilkalari tarixi va holati (`id`, `admin_id`, `payload_json`, `status`, `total_users`, `sent_count`, `failed_count`, `created_at`, `finished_at`)

---

## 8. Amalga Oshirish Bosqichlari

1. **1-bosqich (Infratuzilma va Baza):** Loyiha katalogi, `.gitignore`, `.env`, SQLite schema va migratsiya, `tilakcha.vexa.uz` Nginx + SSL sozlash.
2. **2-bosqich (Telegram Bot — faqat `/start`):** Webhook endpoint, `/start` (referal, `tree_<id>`, majburiy obuna, Web App tugmasi), bot Menu Button va bildirishnomalar.
3. **3-bosqich (Web App — Archa va Tilaklar):** Qor animatsiyasi, interaktiv archa, o‘yinchoq tanlash va tilak osish, tilaklarni o‘qish, ulashish mexanikasi.
4. **4-bosqich (Mini-o‘yin, Reyting va Bashorat):** "Sovg‘a tutish" Canvas o‘yini, Top-20 reyting va 2027-yil bashorat qutichasi.
5. **5-bosqich (Web App Admin Panel va Rassilka):** Admin tabi, statistika, rasm/video/tugmali rassilka yaratish va fon worker, majburiy obuna va banner boshqaruvi.
6. **6-bosqich (Testlash va Ishga Tushirish):** `initData` xavfsizlik testi, mobil qurilmalarda tekshirish, webhook ni ulash va ishga tushirish.
