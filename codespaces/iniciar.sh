#!/bin/bash
# Enciende la base y la página dentro de GitHub Codespaces. Solo para demostraciones.
cd "$(dirname "$0")/.." || exit 1
mkdir -p storage/entregas storage/documentos storage/correos storage/respaldos
if [ -d .git ]; then mkdir -p .git/info; grep -qxF '.env' .git/info/exclude 2>/dev/null || printf '.env\nstorage/\n' >> .git/info/exclude; fi
service mariadb start
if [ ! -f .env ]; then
  clave=$(php -r 'echo bin2hex(random_bytes(12));')
  sed -e 's/^DB_PORT=.*/DB_PORT=3306/' -e 's/^DB_USER=.*/DB_USER=escuela/' -e "s/^DB_PASS=.*/DB_PASS=$clave/" codespaces/env.txt > .env
fi
clave=$(sed -n 's/^DB_PASS=//p' .env)
mariadb -e "CREATE DATABASE IF NOT EXISTS plataforma_escolar CHARACTER SET utf8mb4;
  CREATE USER IF NOT EXISTS 'escuela'@'127.0.0.1'; CREATE USER IF NOT EXISTS 'escuela'@'localhost';
  ALTER USER 'escuela'@'127.0.0.1' IDENTIFIED BY '$clave'; ALTER USER 'escuela'@'localhost' IDENTIFIED BY '$clave';
  GRANT ALL ON plataforma_escolar.* TO 'escuela'@'127.0.0.1'; GRANT ALL ON plataforma_escolar.* TO 'escuela'@'localhost';"
php instalar.php
php actualizar.php --demo
setsid nohup php -d upload_max_filesize=12M -d post_max_size=40M -S 0.0.0.0:8000 -t public > /tmp/pagina.log 2>&1 < /dev/null &
sleep 1
echo "Página encendida en el puerto 8000"
