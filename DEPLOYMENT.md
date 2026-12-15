# Akaria Innovations — Database-Free Media, Image & PDF Studio Guide

## Architecture Overview
- **Zero Database / Zero Redis / Zero Admin Dashboard:** No MySQL, SQLite, PostgreSQL, Redis, user accounts, or admin routes are used.
- **Client-Side-First:**
  - **PDF Studio (38 tools):** Runs locally in the browser using `PDF.js`, `pdf-lib`, and `JSZip`.
  - **Image Studio (6 tools):** Runs locally in the browser using Canvas & Web Workers (with stateless FFmpeg fallback only for TIFF/GIF or unsupported browser codecs).
  - **Lightweight Video/Audio Conversions:** Runs locally via `FFmpeg.wasm` where browser memory permits.
- **Stateless Backend Processing:** Used only for authorized remote media metadata/streams (`DirectMediaAdapter`, `RedditAdapter`, `VimeoAdapter`, `DailymotionAdapter`, `SocialPlatformAdapter`), FFprobe inspection, and FFmpeg server-side conversions/merges inside isolated `storage/app/temp/{jobId}` directories (`SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`).

---

## 1. Local Installation & Startup (No Database Required)
Requirements: PHP 8.2+, Composer 2.x, Node.js 20+, and FFmpeg/FFprobe (`FFMPEG_PATH`, `FFPROBE_PATH` in `.env`).

```bash
composer install
npm ci
npm run build
cp .env.example .env
php artisan key:generate
php artisan serve
```

No `php artisan migrate`, `db:seed`, MySQL, SQLite, or Redis setup is needed.

---

## 2. Ubuntu VPS Requirements (22.04 / 24.04 LTS)
- **Web Server:** Nginx (document root MUST point strictly to `/var/www/app/public`)
- **PHP:** PHP 8.2+ FPM & CLI with `bcmath`, `ctype`, `curl`, `dom`, `exif`, `fileinfo`, `gd`, `mbstring`, `openssl`, `tokenizer`, `xml`, `zip`
- **Media Processing:** `ffmpeg`, `ffprobe`, optional `yt-dlp` for permitted public media streams
- **SSL & Firewall:** Certbot (Let's Encrypt HTTPS), UFW Firewall

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx ffmpeg certbot python3-certbot-nginx \
    php8.2-fpm php8.2-cli php8.2-curl php8.2-mbstring php8.2-xml \
    php8.2-zip php8.2-gd php8.2-bcmath unzip curl
```

---

## 3. Application Upload, Build & Environment Configuration
```bash
sudo mkdir -p /var/www/app
sudo unzip -q akaria-innovations-vps-deploy.zip -d /var/www/app
cd /var/www/app
composer install --no-dev --optimize-autoloader
composer audit --no-dev
npm ci && npm run build
cp .env.example .env
php artisan key:generate
```

Verify `.env` uses database-free drivers:
```env
APP_NAME="Akaria Innovations"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://yourdomain.com

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync

FFMPEG_PATH=/usr/bin/ffmpeg
FFPROBE_PATH=/usr/bin/ffprobe
YTDLP_PATH=/usr/local/bin/yt-dlp
```

Warm framework caches and set permissions:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
sudo chown -R www-data:www-data /var/www/app/storage /var/www/app/bootstrap/cache
sudo chmod -R 775 /var/www/app/storage /var/www/app/bootstrap/cache
```

---

## 4. Nginx, HTTPS, Scheduler & Log Rotation
- Copy `deploy/nginx.conf` to `/etc/nginx/sites-available/akaria-studio` (verify `root /var/www/app/public;`).
- Set `upload_max_filesize = 512M` and `post_max_size = 512M` in `/etc/php/8.2/fpm/php.ini`, then restart `php8.2-fpm` and `nginx`.
- Enable HTTPS: `sudo certbot --nginx -d yourdomain.com -d www.yourdomain.com`.
- Add 10-minute temporary file cleanup cron (`sudo crontab -u www-data -e`):
```cron
* * * * * cd /var/www/app && php artisan schedule:run >> /dev/null 2>&1
```
- Configure log rotation (`/etc/logrotate.d/akaria-studio`) for `/var/www/app/storage/logs/*.log`.

---

## 5. Post-Deployment Verification Checklist
1. `curl -I https://yourdomain.com` -> Verify `HTTP/2 200`, HSTS, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`.
2. `curl -s https://yourdomain.com/api/v1/health` -> Verify `{"status":"ok","architecture":"database-free","storage":"writable","ffmpeg":"available"}`.
3. `curl -I https://yourdomain.com/.env` & `/admin` -> Verify `404`.
4. `curl -s https://yourdomain.com/sitemap.xml` & `/robots.txt` -> Verify 5 sub-sitemaps (**152 indexable URLs**).
5. Run production Lighthouse on `https://yourdomain.com/` and key `.html` tool pages.
