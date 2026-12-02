# 🎄 Tilakcha (`@TilakchaBot`) — Loyiha Rejasi

**Domen (Web App):** `https://tilakcha.vexa.uz` (`*.vexa.uz` muhiti)  
**Telegram Bot:** `@TilakchaBot`  
**Repozitoriy:** `https://github.com/Iqbolshoh/tilakcha.vexa.uz`

---

## 1. Loyiha Maqsadi va Konsepsiya

Yangi yil shukuhida odamlar bir-biriga o‘zi xohlab tarqatadigan **viral Telegram Bot + Web App (Mini App)** yaratish.

Asosiy maqsad:
- Foydalanuvchilarga o‘zlarining **Yangi yil archasini** yaratish, do‘stlaridan o‘yinchoq va tilaklar yig‘ish, mini-o‘yin o‘ynash va **2027-yil bashoratini** olish imkonini berish.
- Har bir do‘st kirib o‘yinchoq osganida bot bazasiga yangi obunachi qo‘shilishi orqali auditoriyani organik (reklamasiz) ko‘paytirish.
- Yig‘ilgan auditoriyaga **Admin Panel** orqali reklama rassilkasi (broadcast), majburiy obuna (sponsor kanallar) va Web App bannerlari orqali monetizatsiya qilish.

---

## 2. Viral Mexanika (Foydalanuvchi Oqimi)

1. **Kirish:** Foydalanuvchi `@TilakchaBot` ga `/start` bosadi (yoki do‘stining linki orqali: `t.me/TilakchaBot?start=tree_<id>`).
2. **Majburiy Obuna (ixtiyoriy):** Agar admin panelda sponsor kanallar yoqilgan bo‘lsa, foydalanuvchi ko‘rsatilgan kanallarga obuna bo‘lmaguncha archa/o‘yin ochilmaydi.
3. **Shaxsiy Archa:** Web App ochiladi — qor yog‘ib turgan bayramona sahna va foydalanuvchining shaxsiy archasi ko‘rinadi.
4. **Tarqatish:** Foydalanuvchi **"Do‘stlarga yuborish"** tugmasini bosadi. Tayyor chiroyli taklif matni ketadi:  
   *«🎄 Mening Yangi yil archamga o‘yinchoq osib, 2027-yil uchun tilak yozib ket!»*
5. **Do‘stning Harakati:** Do‘sti havoladan kirib botga `/start` bosadi -> do‘stining archasi ochiladi -> 12+ xil o‘yinchoqdan birini tanlaydi, tilak yozadi (ismli yoki anonim) va archaga osadi.
6. **Bildirishnoma va Zanjir Reaksiyasi:**
   - Archa egasiga botdan xabar boradi: *«✨ Archangezga yangi o‘yinchoq va tilak qo‘shildi!»*
   - O‘yinchoq osgan do‘stga esa darhol *«Endi sen ham o‘z archangni yarat!»* tugmasi chiqadi va zanjir bo‘lib tarqalaveradi.

---

## 3. Web App (Telegram Mini App) Funksiyalari

### 3.1. Yangi Yil Atmosferasi va Dizayn
- Mobil qurilmalarga to‘liq mos (mobile-first), tezkor yuklanadigan interfeys.
- Qor yog‘ish animatsiyasi (Canvas), miltillovchi girlyanda chiroqlari, Yangi yil ohangi (yoqish/o‘chirish tugmasi bilan).
- Telegram WebApp mavzusi (`viewport`, `MainButton`, `BackButton`, `HapticFeedback`) bilan integratsiya.

### 3.2. "Mening Archam" Sahifasi
- Archa ustida do‘stlar osgan o‘yinchoqlar (yulduzcha, sharcha, qo‘ng‘iroqcha, qorbobo, sovg‘a, mandarin, konfet va b.).
- O‘yinchoqni bosganda ichidagi tilak va yuboruvchi ismi (yoki "Sirli do‘st") chiroyli tabrik oynasida ochiladi.
- **Archa darajalari:** Yig‘ilgan o‘yinchoqlar soniga qarab archa ko‘rinishi boyib boradi (5, 15, 30+ o‘yinchoqda maxsus bezaklar va oltin yulduz ochiladi).
- **Tilak qoldirish oynasi:** O‘yinchoq turini tanlash, tilak matni, anonim yoki ismli yuborish tanlovi.

### 3.3. Mini-o‘yin: "Sovg‘a Tutish" (15–20 soniyalik arkada)
- Yuqoridan tushayotgan sovg‘alar, mandarinlar va yulduzchalarni Qorbobo qopchasiga tutish (barmoq bilan chap-o‘ng boshqaruv).
- Tushayotgan muz bo‘laklari yoki ko‘mirga tegmaslik kerak (ball/jon ayiriladi).
- O‘yin yakunida ball, shaxsiy rekord va **Top-20 Umumiy Reyting (Leaderboard)**.
- **"Mendan ko‘p ball to‘pla!"** tugmasi orqali do‘stlarga ulashish.

### 3.4. "2027-yil Bashorati" (Sehrli Quticha)
- Kuniga 1 marta (yoki do‘st taklif qilganda qo‘shimcha imkoniyat) sehrli sovg‘a qutisini ochib, 2027-yil uchun kulgili/motivatsion bashorat va shaxsiy ismli tabrik kartochkasini olish.

### 3.5. Web App Reklama Banneri
- Sahifa ostida yoki o‘yin yakuni oynasida admin paneldan boshqariladigan homiy banneri (sarlavha, rasm, havola va bosishlar statistikasi).

---

## 4. Telegram Bot Funksiyalari (`@TilakchaBot`)

- `/start` (va `tree_<id>`, `ref_<id>` parametrlari):
  - Foydalanuvchini bazada ro‘yxatdan o‘tkazish.
  - Referal bog‘lash va taklif qiluvchiga ball/bildirishnoma berish.
  - Majburiy obunani tekshirish (`getChatMember`).
  - Web App ni ochuvchi chiroyli menyu va tugma.
- **Inline Rejim (`@TilakchaBot`):** Istalgan chatda `@TilakchaBot` yozib o‘z archasi havolasini chiroyli kartochka ko‘rinishida yuborish.
- **Bildirishnomalar:**
  - Archaga yangi tilak/o‘yinchoq osilganda egasiga xabar yuborish.
  - Yangi referal qo‘shilganda xabar berish.
- **Yordamchi buyruqlar:** `/my_tree`, `/top`, `/help`.

---

## 5. Admin Panel va Reklama Tizimi (`/admin`)

Faqat `.env` dagi `ADMIN_IDS` ro‘yxatidagi Telegram ID lar uchun ochiq bo‘ladi.

1. **Statistika:**
   - Jami foydalanuvchilar, bugungi va haftalik o‘sish.
   - Faol foydalanuvchilar vs botni bloklaganlar soni.
   - Jami archalar, osilgan o‘yinchoqlar/tilaklar va o‘ynalgan o‘yinlar soni.
2. **Reklama Rassilkasi (Broadcast):**
   - Admin botga istalgan postni yuboradi (matn, rasm, video, GIF, inline URL tugmalar bilan).
   - Yuborishdan oldin ko‘rib chiqish (Preview) va tasdiqlash.
   - Fon worker (queue) orqali Telegram limitlariga mos ravishda (~25 xabar/sekund) xavfsiz tarqatish.
   - Real vaqt statistikasi (yuborildi / xato / bloklaganlar) va jarayonni to‘xtatish tugmasi.
3. **Majburiy Obuna (Sponsor Kanallar):**
   - Kanal qo‘shish (`chat_id` / `@username` + taklif havolasi).
   - Kanallarni vaqtincha yoqish/o‘chirish yoki o‘chirib tashlash.
4. **Web App Banner Boshqaruvi:**
   - Banner matni, rasmi, linkini o‘zgartirish, yoqish/o‘chirish va click sonini ko‘rish.

---

## 6. Texnik Arxitektura va Server (`*.vexa.uz`)

Loyiha serverdagi `*.vexa.uz` (`/var/www/startups/tilakcha`) infratuzilmasiga mos va yengil holda quriladi:

- **Backend & Bot Webhook:** PHP 8.5 + SQLite (`WAL` rejimi) — `php-fpm-students` va Nginx bilan maksimal tez va barqaror ishlaydi.
- **Rassilka Worker:** PHP CLI background worker (`systemd` servisi) — ko‘p sonli foydalanuvchilarga timeoutsiz reklama tarqatish uchun.
- **Frontend (Telegram Mini App):** Sof HTML5 + CSS3 + Vanilla JS + HTML5 Canvas (ortiqcha og‘ir kutubxonalarsiz, tezkor ochiladi).
- **Web Server va SSL:** Nginx + Let's Encrypt HTTPS (`https://tilakcha.vexa.uz`).

### Xavfsizlik Choralari
- **Telegram `initData` tekshiruvi:** Har bir Web App API so‘rovi `HMAC-SHA256` orqali serverda tasdiqlanadi (soxta ball yoki birovning nomidan so‘rov yuborishning oldini olish).
- **Webhook himoyasi:** Telegram `X-Telegram-Bot-Api-Secret-Token` sarlavhasi bilan tekshiruv.
- **Maxfiy ma’lumotlar:** `BOT_TOKEN`, `ADMIN_IDS`, `WEBHOOK_SECRET` faqat `.env` faylida saqlanadi va GitHub ga yuklanmaydi (`.gitignore`).
- **Ma’lumotlar bazasi xavfsizligi:** SQLite fayllari web-root dan tashqarida saqlanadi va Nginx orqali yopiladi; barcha so‘rovlar PDO prepared statements bilan yoziladi.

---

## 7. Ma’lumotlar Bazasi Sxemasi (SQLite)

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
2. **2-bosqich (Telegram Bot Core):** Webhook endpoint, `/start`, referal tizimi, majburiy obuna tekshiruvi, inline ulashish va bildirishnomalar.
3. **3-bosqich (Web App — Archa va Tilaklar):** Qor animatsiyasi, interaktiv archa, o‘yinchoq tanlash va tilak osish, tilaklarni o‘qish, ulashish mexanikasi.
4. **4-bosqich (Mini-o‘yin va Bashorat):** "Sovg‘a tutish" Canvas o‘yini, Top-20 reyting va 2027-yil bashorat qutichasi.
5. **5-bosqich (Admin Panel va Rassilka):** `/admin` menyusi, statistika, fon rassilka worker, majburiy obuna va Web App banner boshqaruvi.
6. **6-bosqich (Testlash va Ishga Tushirish):** `initData` xavfsizlik testi, mobil qurilmalarda tekshirish, webhook ni ulash va ishga tushirish.
