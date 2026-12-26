# ============================================================
#  Fashion Store — image pour l'hébergement en ligne (Render)
#  Apache + PHP 8.3 + le site.
#  - pdo_sqlite : inclus (base locale si DATABASE_URL n'est pas défini)
#  - pdo_pgsql  : base en ligne Supabase (DATABASE_URL)
#  - gd + exif  : réduction et remise à l'endroit des photos envoyées par l'admin
# ============================================================
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libpq-dev libjpeg62-turbo-dev libpng-dev libwebp-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql gd exif \
 && apt-get purge -y --auto-remove libjpeg62-turbo-dev libpng-dev libwebp-dev \
 && apt-get install -y --no-install-recommends libpq5 libjpeg62-turbo libpng16-16 libwebp7 \
 && rm -rf /var/lib/apt/lists/*

# Réglages PHP (taille des photos, fuseau horaire, sessions plus sûres)
# post_max_size : tout le formulaire produit, avec une photo par couleur (10 Mo au plus chacune)
RUN { \
      echo 'upload_max_filesize = 10M'; \
      echo 'post_max_size = 64M'; \
      echo 'max_file_uploads = 60'; \
      echo 'memory_limit = 256M'; \
      echo 'date.timezone = Africa/Algiers'; \
      echo 'display_errors = Off'; \
      echo 'log_errors = On'; \
      echo 'session.use_strict_mode = 1'; \
      echo 'session.cookie_httponly = 1'; \
    } > /usr/local/etc/php/conf.d/fashion.ini

# Apache : on cache les dossiers internes et on ne liste jamais un dossier
COPY deploy/apache-fashion.conf /etc/apache2/conf-enabled/fashion.conf

COPY . /var/www/html/
RUN rm -rf /var/www/html/deploy /var/www/html/Dockerfile /var/www/html/render.yaml \
 && chown -R www-data:www-data /var/www/html/data /var/www/html/assets/images

# Render donne le port dans $PORT : Apache l'écoute au démarrage
COPY deploy/start.sh /usr/local/bin/fashion-start
RUN chmod +x /usr/local/bin/fashion-start
CMD ["fashion-start"]
