# ============================================================
#  Fashion Store — image pour l'hébergement en ligne (Render)
#  Apache + PHP 8.3 (pdo_sqlite inclus) + le site.
# ============================================================
FROM php:8.3-apache

# Réglages PHP (taille des photos, fuseau horaire, sessions plus sûres)
RUN { \
      echo 'upload_max_filesize = 10M'; \
      echo 'post_max_size = 12M'; \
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
