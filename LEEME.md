# Plataforma Escolar

## Publicarla en internet

1. Contrata un hosting con PHP 8.2 o más nuevo (mejor 8.4), MySQL, cron y HTTPS.
2. En cPanel, crea una base de datos y un usuario. Dale todos los permisos sobre esa base.
3. Sube `plataforma-publicar.zip` y descomprímelo en la carpeta de tu dominio.
   Si el hosting te deja, haz que el dominio apunte a `public/`.
   El archivo `.htaccess` solo protege en servidores Apache o LiteSpeed. En otros, apuntar a `public/` es obligatorio.
4. Copia `.env.example` con el nombre `.env` y llena:
   - `APP_URL`: tu dirección, por ejemplo `https://tudominio.com`
   - `DB_HOST` (casi siempre `localhost`), `DB_PORT=3306`, `DB_NAME`, `DB_USER`, `DB_PASS`
   - `INSTALL_KEY`: una clave inventada de 16 caracteres o más
   - `MAIL_MODE=smtp` y los demás datos `MAIL_` que te da tu correo
   - Si una clave tiene símbolos, ponla entre comillas. Si tiene comillas, cámbiala.
5. Activa HTTPS. Abre `https://tudominio.com/instalar.php` y crea al coordinador.
6. Borra el valor de `INSTALL_KEY` en `.env`.
7. En cron agrega (cambia la ruta):
   - Cada minuto: `php /ruta/cron/enviar_correos.php`
   - Cada día: `php /ruta/cron/respaldo.php`
8. Descarga seguido `storage/respaldos` y `storage/entregas` a otro lugar.
9. Entra y prueba "Olvidé mi contraseña". Si llega el correo, todo quedó bien.

Si ves que la página se recarga sin fin y usas un servicio como Cloudflare, agrega `TRUST_PROXY=1` a `.env`.

## Qué hacer al entrar por primera vez

1. El coordinador crea las cuentas de Vinculación y Administración.
2. Administración crea materias, grupos y aulas.
3. Vinculación crea docentes y alumnos. Cada uno recibe un correo para crear su contraseña.
4. Los docentes marcan su disponibilidad y Administración arma y publica los horarios.

## Dónde está cada cosa

| Carpeta | Qué contiene |
|---|---|
| `app/vistas/` | HTML: el diseño de cada pantalla |
| `app/controladores/` | PHP: los datos y acciones de cada pantalla |
| `app/nucleo/` | PHP: funciones comunes (sesión, base de datos, etc.) |
| `public/assets/css/` | CSS: colores y tamaños |
| `public/assets/js/` | JavaScript: botones y calendario |
| `database/` | SQL: las tablas de la base de datos |
| `storage/` | Tareas subidas, correos de prueba y respaldos |

Cada pantalla tiene dos archivos con el mismo nombre. Ejemplo: `controladores/login.php` y `vistas/login.html`.
Los HTML no se abren con doble clic: necesitan que PHP les pase los datos.

## Mostrarla gratis con GitHub Codespaces

1. En GitHub crea un repositorio **privado**.
2. Con **Add file > Upload files**, sube todo lo que está dentro de esta carpeta, incluida `.devcontainer`. **No subas `.env`.**
3. Abre **Code > Codespaces > Create codespace**. La primera vez tarda varios minutos.
4. En la pestaña **Ports**, abre el puerto 8000.
5. Para compartirla, haz clic derecho en el puerto y elige **Port Visibility > Public**.
6. Al terminar, detén el codespace.

## Probarla en tu computadora

Doble clic en `iniciar.bat`. Se abre http://localhost:8000. La contraseña de prueba es `Demo2026!`
Estas cuentas no existen en la página publicada.

| Perfil | Correo |
|---|---|
| Coordinador | coordinador@ejemplo.test |
| Vinculación | vinculacion@ejemplo.test |
| Administración | administracion@ejemplo.test |
| Docente | docente@ejemplo.test |
| Alumno | alumno@ejemplo.test |
| Alumno con tienda | alumno2@ejemplo.test |
