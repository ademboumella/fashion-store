#!/bin/sh
# Apache écoute sur le port donné par Render (10000 par défaut)
PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
# Les variables ADMIN_* doivent être visibles par PHP
exec apache2-foreground
