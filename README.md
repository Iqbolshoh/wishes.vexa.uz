# 🎄 Tilakcha: New Year Wishes Telegram Mini App

**Tilakcha** ("a little wish" in Uzbek) is a Telegram bot with a Mini App for New Year 2027. Each user gets their own decorated tree. Friends open it from a shared link, hang an ornament on it and leave a wish. There's also a short catch-the-gifts game with a leaderboard, a daily 2027 prediction, shareable photo cards and an admin panel for broadcasts, sponsor channels and banners.

It's plain PHP with no framework, MySQL and Redis. The interface text is in Uzbek, written in the new Latin alphabet (ö, ğ, ş, ç).

## 📑 Table of Contents

- [✨ Features](#-features)
- [📸 Screenshots](#-screenshots)
- [🧭 How It Works](#-how-it-works)
- [🚀 Getting Started](#-getting-started)
- [🔌 API](#-api)
- [🗄 Database and Cache](#-database-and-cache)
- [🗂 Structure](#-structure)
- [🛠 Tech Stack](#-tech-stack)
- [🤝 Contributing](#-contributing)
- [📄 License](#-license)
- [📬 Connect with Me](#-connect-with-me)

## ✨ Features

- 🎄 **Personal tree**: every user has a tree with 4 levels, reached at 5, 15 and 30 ornaments. Lights, gifts, a glow and a gold aura appear as the level grows, and a progress bar shows how many ornaments are left to the next level.
- 🎁 **Ornaments and wishes**: 12 ornament types (star, balls, bell, gift, Santa, snowman, candy, mandarin, snowflake and more). A wish is 2–240 characters and can be sent anonymously as "Sirli döst". The ornament is placed automatically, or you tap the spot on the tree yourself. Each person can hang up to 3 ornaments on one tree.
- 🔔 **Bot notifications**: the tree owner gets a Telegram message, with a button that opens the tree, whenever someone hangs a new ornament.
- 🎮 **"Sovğa tutiş" mini game**: 20 seconds to catch falling gifts (+10), mandarins (+15) and stars (+25) and dodge ice (−10) and bombs (−20). The canvas is drawn at full device-pixel ratio. Best scores go to the leaderboard.
- 🏆 **Leaderboard**: the top 20 players by best score and the top 20 trees by ornament count.
- 🔮 **Daily prediction**: one 2027 prediction and a "lucky word" a day, revealed from an animated gift box.
- 📣 **Sharing**: "Tabriklaş" (greeting) and "Ulaşiş" (invite) send a photo card with a caption and a button to any chat through `Telegram.WebApp.shareMessage()`. Older clients get a `/t/{id}` link, and its preview shows the same personal card. "Story" shares a 720×1280 story image.
- 🖼 **Generated cards**: PHP GD draws the owner's name and wish count on pre-rendered backgrounds (1200×630 invite and greeting cards, 720×1280 story card). Invite and greeting cards are cached as files, and story cards are cached in Redis.
- 📢 **Sponsor channels**: optional required subscription. The bot and the Mini App check `getChatMember`, and users who haven't joined see join buttons.
- 🛠 **Admin panel** (Telegram IDs listed in `ADMIN_IDS`):
  - user, ornament and game stats
  - broadcasts with text, a photo or video and a URL button, a test send to yourself first, and a background worker that handles flood waits (`429`) and blocked users (`403`)
  - sponsor channels
  - one active banner in the Mini App, with a click counter
- 🔐 **Security**:
  - Every API call checks the Telegram `initData` HMAC-SHA256 signature, and `initData` older than 24 hours is rejected.
  - The webhook checks the secret-token header.
  - Queries use prepared statements, and user text is escaped before it goes into the page.
  - Admin links must be http(s).
  - Ornament, game, share and banner-click calls are rate-limited in Redis.
  - Errors are logged and never shown to users.
- 📱 **Responsive**: the layout follows Telegram's viewport and safe-area insets, works from 320 px phones to Telegram Desktop, and shows modals as bottom sheets on phones.

## 📸 Screenshots

All screenshots are of the current code, running locally with demo users and wishes.

### 🖥 Desktop (Telegram Desktop size)

| My tree | Reading a wish |
| :---: | :---: |
| ![My tree](./screenshots/desktop/01-tree.webp) | ![Reading a wish](./screenshots/desktop/02-wish.webp) |
| **Hanging an ornament on a friend's tree** | **Prediction and leaderboard** |
| ![Add an ornament](./screenshots/desktop/03-friend-add.webp) | ![Prediction and leaderboard](./screenshots/desktop/04-rank.webp) |
| **Admin panel** | |
| ![Admin panel](./screenshots/desktop/05-admin.webp) | |

### 📱 Mobile

| My tree | Reading a wish | Add an ornament |
| :---: | :---: | :---: |
| ![My tree](./screenshots/mobile/01-tree.webp) | ![Reading a wish](./screenshots/mobile/02-wish.webp) | ![Add an ornament](./screenshots/mobile/03-friend-add.webp) |
| **Mini game** | **Prediction and leaderboard** | **Admin panel** |
| ![Mini game](./screenshots/mobile/04-game.webp) | ![Prediction and leaderboard](./screenshots/mobile/05-rank.webp) | ![Admin panel](./screenshots/mobile/06-admin.webp) |

### 🖼 Generated cards

| Invite card (`og.php`) | Story card (`story.php`) |
| :---: | :---: |
| ![Invite card](./screenshots/cards/invite-card.webp) | ![Story card](./screenshots/cards/story-card.webp) |

## 🧭 How It Works

1. 🤖 A user sends `/start` to the bot. If sponsor channels are active, the bot first asks them to subscribe, then replies with a button that opens the Mini App.
2. 🎄 The Mini App calls `api/bootstrap.php` with the signed `initData`. It gets back the user, their tree (or a friend's tree from `?tree=<id>` or `start_param` `tree_<id>`), the ornament types and the active banner.
3. 📣 The user shares their tree. Friends follow `t.me/<bot>?start=tree_<id>`, the bot opens that tree, and they hang an ornament with a wish.
4. 🔔 The owner gets a bot message and reads the wish by tapping the ornament.

## 🚀 Getting Started

**Requirements:**
- PHP 8.1+ with `pdo_mysql`, `gd` (with FreeType), `curl` and `mbstring`; the `redis` extension (phpredis) is optional
- MySQL 8 / MariaDB
- Redis (optional: without it caching and rate limits are off, and everything else works)
- a Telegram bot from [@BotFather](https://t.me/BotFather)

```bash
git clone https://github.com/Iqbolshoh/wishes.vexa.uz.git tilakcha
cd tilakcha
cp .env.example .env          # fill in the values below
mkdir -p storage/logs          # broadcast worker log; storage/og is created on demand
```

Settings in `.env` (names only, use your own values):

| Variable | Meaning |
| --- | --- |
| `APP_URL` | Public https URL of the Mini App (used for the webhook, web_app buttons and card images) |
| `BOT_TOKEN`, `BOT_USERNAME` | Bot token and username |
| `WEBHOOK_SECRET` | Random string that Telegram sends back in `X-Telegram-Bot-Api-Secret-Token` |
| `ADMIN_IDS` | Comma-separated Telegram user IDs that see the admin panel |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | MySQL connection (the database must exist, tables are created automatically) |
| `REDIS_HOST`, `REDIS_PORT`, `REDIS_USER`, `REDIS_PASS`, `REDIS_DB`, `REDIS_PREFIX` | Redis connection and key prefix |

Serve `public/` as the web root over HTTPS (Telegram requires it for Mini Apps and webhooks) and add one rewrite for invite pages, for example in nginx:

```nginx
location ~ ^/t/(\d+)$ { rewrite ^/t/(\d+)$ /t.php?id=$1 last; }
location ^~ /uploads/ { location ~ \.php$ { return 403; } }
```

Then register the webhook, the `/start` command and the menu button:

```bash
php bin/setup_bot.php            # add --avatar to also upload public/assets/bot-avatar.jpg
```

For a quick local look at the pages, `php -S 127.0.0.1:8000 -t public` works too. The API only answers with a valid signed `initData`, so the Mini App itself has to be opened from Telegram.

To re-render the brand images (OG cover, card backgrounds, icons) from `design/`, run `bin/render_brand.sh`. It needs headless Chrome, Node.js and ImageMagick.

## 🔌 API

All endpoints live in `public/api/`, answer JSON, and need the `X-Telegram-Init-Data` header.

| Endpoint | Method | What it does |
| --- | --- | --- |
| `bootstrap.php` | GET | Start-up data: user, tree (`?tree=<id>`), ornament types, banner, subscription state (`?check_sub=1` forces a fresh check) |
| `tree.php` | GET | A tree by `?owner_id=<id>` (your own by default) |
| `ornament.php` | POST | Hang an ornament: `owner_telegram_id`, `ornament_type`, `message`, `is_anonymous`, `pos_x`, `pos_y` |
| `game_score.php` | POST | Save a game result: `score` (0–3000) |
| `leaderboard.php` | GET | Top 20 players and top 20 trees |
| `prediction.php` | POST | Today's prediction (the same one all day) |
| `share.php` | POST | Prepare a photo card message for `shareMessage()`: `kind` = `greet` or `invite`, `owner_id` |
| `banner_click.php` | POST | Count a banner click: `id` |
| `admin.php` | GET/POST | Admin only: `stats`, `add_channel`, `toggle_channel`, `delete_channel`, `save_banner`, `toggle_banner`, `delete_banner`, `create_broadcast` (`mode=test` or live), `cancel_broadcast` |

Public pages:
- `webhook.php`: bot updates (`/start`, subscription check callback, inline query, block/unblock)
- `t.php`: invite page with OG tags
- `og.php`: invite or greeting card image
- `story.php`: story image

## 🗄 Database and Cache

`src/Database.php` creates 7 InnoDB tables on first use (`utf8mb4_unicode_ci`):

| Table | Contents |
| --- | --- |
| `users` | Telegram user, referrer, best score, plays, today's prediction, `can_message` / `is_blocked` for broadcasts |
| `ornaments` | owner, author, anonymous flag, type, position, wish text |
| `game_scores` | every game result |
| `predictions` | prediction history |
| `sponsor_channels` | required-subscription channels |
| `banners` | Mini App banners and click counts |
| `broadcasts` | broadcast jobs with progress counters |

Redis (`src/Cache.php`) caches trees (120 s), the leaderboard (60 s), users (120 s), sponsor channels (300 s), subscription checks (180 s), the banner (300 s), admin stats (30 s) and story images (300 s), and keeps the rate-limit counters.

## 🗂 Structure

```
tilakcha/
├── public/                  # web root
│   ├── index.php            # Mini App markup (tabs: tree, game, rating, admin)
│   ├── webhook.php          # Telegram bot webhook
│   ├── t.php                # /t/{id} invite page with OpenGraph tags
│   ├── og.php               # invite / greeting card image
│   ├── story.php            # 720x1280 story image
│   ├── api/                 # JSON endpoints (see API)
│   ├── assets/              # app.js, app.css, icons.js, logo, icons, og-cover
│   └── uploads/             # admin uploads (banners, broadcast media)
├── src/
│   ├── bootstrap.php        # env, timezone, class loading, error handler
│   ├── Env.php              # .env parser, admin IDs
│   ├── Auth.php             # initData check, user upsert, API/admin guards
│   ├── Database.php         # PDO connection + schema
│   ├── Cache.php            # Redis wrapper + rate limits
│   ├── Telegram.php         # Bot API calls, subscription check, notifications
│   ├── TreeService.php      # ornament types, levels, tree payload
│   ├── Predictions.php      # 20 predictions for 2027
│   ├── ShareCard.php        # share cards (GD) and inline photo results
│   └── assets/              # fonts and card backgrounds
├── bin/
│   ├── setup_bot.php        # webhook, commands, menu button, bot profile
│   ├── broadcast_worker.php # background broadcast sender
│   └── render_brand.sh      # re-render brand images from design/
├── design/                  # HTML/SVG sources of the brand images
├── plan.md                  # project notes (Uzbek)
└── screenshots/             # README images
```

## 🛠 Tech Stack

- 🐘 **PHP 8.1+**, no framework: PDO, GD, cURL
- 🐬 **MySQL 8** for data, ⚡ **Redis** for cache and rate limits
- 🤖 **Telegram Bot API** and **Telegram Mini Apps** (`telegram-web-app.js`, `shareMessage`, `shareToStory`, `savePreparedInlineMessage`)
- 🎨 Vanilla JavaScript, CSS and inline SVG icons, the Nunito font from Google Fonts, and Canvas for the game and the snow

## 🤝 Contributing

Ideas and pull requests are welcome:

1. 🍴 Fork the repository and create a branch: `git checkout -b feature/my-idea`
2. 💾 Commit your changes: `git commit -m "feat: add my idea"`
3. 🚀 Push the branch and open a pull request

## 📄 License

Released under the [MIT License](./LICENSE).

## 📬 Connect with Me

💬 I love meeting new people and talking about tech, business and creative ideas. You can reach me on any of these platforms:

<div align="center">

[![Website](https://img.shields.io/badge/Website-4285F4?style=for-the-badge&logo=googlechrome&logoColor=white)](https://iqbolshoh.uz)
[![Gmail](https://img.shields.io/badge/Gmail-EA4335?style=for-the-badge&logo=gmail&logoColor=white)](mailto:iilhomjonov777@gmail.com)
[![GitHub](https://img.shields.io/badge/GitHub-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/iqbolshoh)
[![LinkedIn](https://img.shields.io/badge/LinkedIn-0A66C2?style=for-the-badge&logo=linkedin&logoColor=white)](https://linkedin.com/in/iqbolshoh)
[![Telegram](https://img.shields.io/badge/Telegram-26A5E4?style=for-the-badge&logo=telegram&logoColor=white)](https://t.me/+998997799333)
[![WhatsApp](https://img.shields.io/badge/WhatsApp-25D366?style=for-the-badge&logo=whatsapp&logoColor=white)](https://wa.me/998997799333)
[![Instagram](https://img.shields.io/badge/Instagram-E4405F?style=for-the-badge&logo=instagram&logoColor=white)](https://instagram.com/iqbolshoh.dev)
[![X](https://img.shields.io/badge/X-000000?style=for-the-badge&logo=x&logoColor=white)](https://x.com/iqbolshoh_dev)
[![YouTube](https://img.shields.io/badge/YouTube-FF0000?style=for-the-badge&logo=youtube&logoColor=white)](https://www.youtube.com/@iqbolshoh_dev)

</div>
