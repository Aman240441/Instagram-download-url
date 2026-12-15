# Stage 1: Build Vite frontend assets (including FFmpeg.wasm, PDF.js, Tailwind)
FROM node:20-bookworm-slim AS frontend

WORKDIR /app
COPY package.json package-lock.json vite.config.js ./
COPY resources ./resources
COPY public ./public

RUN npm ci && npm run build

# Stage 2: PHP 8.2-FPM + Nginx + FFmpeg + yt-dlp
FROM php:8.2-fpm-bookworm

# Install system dependencies, Nginx, FFmpeg (includes ffprobe), and Python for yt-dlp
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    ffmpeg \
    python3 \
    curl \
    unzip \
    git \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    libxml2-dev \
    libonig-dev \
    && rm -rf /var/lib/apt/lists/*

# Install required PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        exif \
        gd \
        mbstring \
        xml \
        zip \
        opcache

# Install yt-dlp binary
RUN curl -L https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp -o /usr/local/bin/yt-dlp \
    && chmod a+rx /usr/local/bin/yt-dlp

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/app

# Copy application source and built frontend assets
COPY . .
COPY --from=frontend /app/public/build ./public/build

# Install PHP dependencies (production)
RUN composer install --no-dev --optimize-autoloader --no-interaction

# Configure PHP and Nginx
COPY deploy/docker-php.ini /usr/local/etc/php/conf.d/99-akaria.ini
COPY deploy/docker-nginx.conf /etc/nginx/sites-available/default.template
RUN rm -f /etc/nginx/sites-enabled/default \
    && ln -s /etc/nginx/sites-available/default /etc/nginx/sites-enabled/default

# Copy startup script and normalize line endings
COPY deploy/start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh \
    && chmod +x /usr/local/bin/start.sh

# Ensure writable directories for Laravel, Nginx, and PHP-FPM
RUN mkdir -p storage/app/temp storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chmod -R 777 storage bootstrap/cache

EXPOSE 7860

CMD ["/usr/local/bin/start.sh"]
