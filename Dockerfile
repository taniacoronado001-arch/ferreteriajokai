FROM php:8.4-apache

# Instalamos libpq-dev (necesario para Postgres) y las demás dependencias
RUN apt-get update && apt-get install -y \
    libpq-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    nodejs \
    npm \
    && docker-php-ext-install pdo pdo_pgsql zip

# Habilitamos el módulo de reescritura de Apache
RUN a2enmod rewrite

# Copiamos el proyecto
COPY . /var/www/html

# Configuramos el DocumentRoot de Apache a la carpeta public de Laravel
ENV APACHE_DOCUMENT_ROOT /var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

# Instalamos Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Instalamos dependencias de PHP y Node, y compilamos
RUN composer install --no-dev --optimize-autoloader
RUN npm install && npm run build

# Permisos para que Laravel pueda escribir en storage
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

RUN docker-php-ext-install pdo pdo_pgsql

# Comando de inicio: ejecuta las migraciones y enciende Apache
CMD php artisan migrate --force && apache2-foreground