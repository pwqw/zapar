FROM php:8.4-fpm

# Base tooling (rarely changes, so it is installed in its own layer)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    zip \
    unzip \
    sqlite3 \
    ffmpeg \
    procps \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Development headers required to build the PHP extensions below
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg-dev \
    libfreetype6-dev \
    libwebp-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libsqlite3-dev \
    libpq-dev \
    libicu-dev \
    libxslt1-dev \
    libmagickwand-dev \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Extensions without extra configuration
RUN docker-php-ext-install \
    pdo_sqlite \
    pdo_mysql \
    pdo_pgsql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    intl \
    xsl

# GD (JPEG, PNG, WebP and FreeType support) and ZIP
RUN docker-php-ext-configure gd \
    --with-freetype \
    --with-jpeg \
    --with-webp \
    && docker-php-ext-install \
    gd \
    zip

# Imagick, so development matches production (SVG artwork support)
RUN pecl install imagick \
    && docker-php-ext-enable imagick

# Development-friendly PHP settings
RUN echo "error_reporting = E_ALL & ~E_DEPRECATED & ~E_STRICT" >> /usr/local/etc/php/conf.d/docker-php-dev.ini \
    && echo "display_errors = On" >> /usr/local/etc/php/conf.d/docker-php-dev.ini \
    && echo "display_startup_errors = On" >> /usr/local/etc/php/conf.d/docker-php-dev.ini

# Upload limits matching the official Koel Docker image
# https://github.com/koel/docker
RUN echo "upload_max_filesize = 50M" >> /usr/local/etc/php/conf.d/docker-php-uploads.ini \
    && echo "post_max_size = 50M" >> /usr/local/etc/php/conf.d/docker-php-uploads.ini \
    && echo "max_execution_time = 3600" >> /usr/local/etc/php/conf.d/docker-php-uploads.ini \
    && echo "max_input_time = 3600" >> /usr/local/etc/php/conf.d/docker-php-uploads.ini

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

# Node.js 22 and pnpm (the project requires Node >= 22.18)
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y nodejs \
    && npm install -g pnpm@10 concurrently \
    && pnpm config set --global store-dir /var/www/html/.pnpm-store

WORKDIR /var/www/html

# Entrypoint
COPY docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Application files (respecting .dockerignore)
COPY . .

# Directory structure Laravel/Koel needs at runtime, some of it excluded by .dockerignore
RUN mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    storage/app/public \
    storage/dotenv-editor \
    storage/search-indexes \
    bootstrap/cache \
    database \
    media \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 storage bootstrap/cache media

# Laravel HTTP port (assets are built from public/build by the entrypoint)
EXPOSE 8000

ENTRYPOINT ["docker-entrypoint.sh"]
