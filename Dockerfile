FROM php:8.2-apache

# Install dependensi sistem, CA cert, PHP extensions, dan Node.js
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates \
    curl \
    git \
    unzip \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libzip-dev \
    libxml2-dev \
    libonig-dev \
    libicu-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        gd \
        zip \
        mbstring \
        xml \
        bcmath \
        intl \
        opcache \
    && curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y --no-install-recommends nodejs \
    && rm -rf /var/lib/apt/lists/*

# Install Python 3.13 + versi library persis sama dengan lokal lewat uv
COPY --from=ghcr.io/astral-sh/uv:latest /uv /usr/local/bin/uv
RUN uv venv /opt/venv --python 3.13 \
    && uv pip install --python /opt/venv/bin/python \
        numpy==2.5.2 \
        pandas==2.3.3 \
        scikit-learn==1.9.0 \
    && ln -sf /opt/venv/bin/python /usr/local/bin/python \
    && ln -sf /opt/venv/bin/python /usr/local/bin/python3
ENV PATH="/opt/venv/bin:$PATH"

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Arahkan Apache ke folder public/ Laravel & aktifkan mod_rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && a2enmod rewrite

WORKDIR /var/www/html

# Salin file proyek (termasuk storage/app/ml_models)
COPY . .

# Install dependensi PHP & build aset frontend Vite
RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && npm ci \
    && npm run build \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Jalankan Apache pada port dinamis Railway ($PORT), bersihkan cache kosong lama, dan cache config
CMD sh -c '\
  printf "Listen %s\n" "${PORT:-10000}" > /etc/apache2/ports.conf && \
  sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT:-10000}>/" /etc/apache2/sites-available/000-default.conf && \
  php artisan storage:link 2>/dev/null || true && \
  php artisan cache:clear 2>/dev/null || true && \
  php artisan config:cache && \
  php artisan route:cache && \
  php artisan view:cache && \
  exec apache2-foreground'