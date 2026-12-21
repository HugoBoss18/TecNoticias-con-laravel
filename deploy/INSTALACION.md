# Instalación de Tec Noticias (versión Laravel) en XAMPP

Este paquete reemplaza el sistema de noticias actual (PHP puro) que está en
`htdocs\tec_noticias`, conservando:

- las mismas tablas de la base de datos (`tec_noticias`, `tec_fotos`),
- la carpeta de imágenes `imagenes_noticias` y el formato de sus archivos,
- las direcciones públicas (`tecnoticias.php?idn=...`, `login.php`, `publicar.php`, `acerca.php`).

El **carrusel de la página del Tec** (`carouselMonta.php`) y **`new.php`** siguen funcionando
sin cambios, porque leen las mismas tablas y la misma carpeta de imágenes.

> En este manual se asume que XAMPP está en `C:\xampp`. Si está en otra ruta, ajústala
> en todos los pasos y en `APP_PUBLIC_PATH` del archivo `.env`.

---

## 0. Contenido del paquete

| Elemento | Destino en el servidor |
|---|---|
| `tec_noticias_app\` | `C:\xampp\tec_noticias_app\` (núcleo del sistema, **fuera** de `htdocs`) |
| `htdocs_tec_noticias\` | contenido de `C:\xampp\htdocs\tec_noticias\` |
| `env.produccion.ejemplo` | se copia como `C:\xampp\tec_noticias_app\.env` |
| `imagenes_noticias.htaccess` | se copia como `C:\xampp\htdocs\tec_noticias\imagenes_noticias\.htaccess` |

---

## 1. Requisitos (revisar ANTES de empezar)

### 1.1 Versión de PHP: 8.2 o superior
En una ventana de `cmd`:

    "C:\xampp\php\php.exe" -v

- **PHP 8.2 o superior:** se puede continuar.
- **PHP 8.1 o inferior:** **detenerse.** El sistema no funciona con esa versión; primero hay que actualizar PHP/XAMPP.

> PHP 8.2 deja de recibir parches de seguridad el 31 de diciembre de 2026. Se recomienda PHP 8.3 o superior.

### 1.2 Extensiones de PHP

    "C:\xampp\php\php.exe" -m

Deben aparecer: `ctype`, `dom`, `fileinfo`, `filter`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `session`, `tokenizer`, `xml`.

Si falta alguna, abrir `C:\xampp\php\php.ini`, buscar su línea (por ejemplo `;extension=gd`), quitar el `;` del inicio,
guardar y reiniciar Apache desde el panel de XAMPP.

### 1.3 Apache con mod_rewrite
En `C:\xampp\apache\conf\httpd.conf` debe estar **sin `#`**:

    LoadModule rewrite_module modules/mod_rewrite.so

y en el bloque `<Directory "C:/xampp/htdocs">` debe decir `AllowOverride All` (es lo normal en XAMPP).

### 1.4 Límites para subir imágenes
En `C:\xampp\php\php.ini`, revisar o ajustar estos valores y reiniciar Apache:

    upload_max_filesize = 20M
    post_max_size = 100M
    max_file_uploads = 20
    memory_limit = 256M

> Al publicar, todas las imágenes nuevas de una noticia se envían juntas: `post_max_size` es el total permitido por publicación.

---

## 2. Respaldos (obligatorio)

**No continuar sin estos dos respaldos.**

1. **Base de datos** (cambiar `USUARIO` por el usuario de MySQL/MariaDB; pedirá la contraseña):

        mkdir C:\respaldos
        "C:\xampp\mysql\bin\mysqldump.exe" -u USUARIO -p --single-transaction tecno > C:\respaldos\tecno_antes_laravel.sql

   Verificar que el archivo `.sql` exista y no pese 0 KB.

2. **Carpeta del sistema actual:** copiar completa `C:\xampp\htdocs\tec_noticias` a
   `C:\respaldos\tec_noticias_antes_laravel` (incluye `imagenes_noticias`; puede tardar si hay muchas fotos).

---

## 3. Copiar el núcleo del sistema

Copiar la carpeta `tec_noticias_app` del paquete a:

    C:\xampp\tec_noticias_app

> Debe quedar **fuera de `htdocs`**: ahí está el archivo `.env` con las contraseñas y no debe poder abrirse desde internet.

---

## 4. Configurar el archivo `.env`

1. Copiar `env.produccion.ejemplo` como `C:\xampp\tec_noticias_app\.env`
   (el nombre es exactamente `.env`, sin extensión).
2. Abrirlo con el Bloc de notas y llenar:
   - `APP_URL`: dirección real, por ejemplo `https://www.itlalaguna.edu.mx/tec_noticias`.
   - `APP_PUBLIC_PATH`: ruta de la carpeta pública, con `/`, por ejemplo `"C:/xampp/htdocs/tec_noticias"`.
   - `DB_USERNAME`, `DB_PASSWORD` y `DB_DATABASE`: los mismos que usa el sistema actual
     (están en `C:\xampp\htdocs\tec_noticias\config\database.php`: `MYSQL_USER`, `MYSQL_PASS`, `MYSQL_DB`).
   - `SESSION_SECURE_COOKIE=true` si el sitio funciona con `https://`.
3. Generar la clave de la aplicación:

        cd C:\xampp\tec_noticias_app
        "C:\xampp\php\php.exe" artisan key:generate --force

   Debe responder `Application key set successfully`.

---

## 5. Base de datos: tabla de usuarios del panel

Este paso **no toca** `tec_noticias`, `tec_fotos` ni `tec_config`; solo **agrega** las tablas `users` y `migrations`.
El sistema actual sigue funcionando mientras tanto.

    cd C:\xampp\tec_noticias_app
    "C:\xampp\php\php.exe" artisan migrate --force

Debe mostrar `create_users_table ... DONE`.

> **NUNCA ejecutar** `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe` ni `db:seed`.
> Algunos de esos comandos **borran todas las tablas**, incluidas las noticias.

Crear los usuarios del panel a partir de los actuales (`tec_config`), con contraseña temporal:

    "C:\xampp\php\php.exe" artisan tecnoticias:migrar-usuarios

Se muestra una tabla con cada usuario y su **contraseña temporal**. **Anotarlas en ese momento**
(no se vuelven a mostrar) y entregarlas a cada persona en privado. El sistema les pedirá cambiarla al entrar por primera vez.

---

## 6. Cambio de sistema (en un horario de poco tráfico)

Durante estos pasos (unos minutos) el portal de noticias no estará disponible.

1. Renombrar `C:\xampp\htdocs\tec_noticias` a `C:\xampp\htdocs\tec_noticias_anterior`.
2. Crear una carpeta nueva vacía `C:\xampp\htdocs\tec_noticias`.
3. Copiar **el contenido** de `htdocs_tec_noticias` del paquete dentro de `C:\xampp\htdocs\tec_noticias`
   (deben quedar `index.php`, `.htaccess`, `favicon.ico`, `robots.txt` y la carpeta `assets`).
4. **Mover** la carpeta `C:\xampp\htdocs\tec_noticias_anterior\imagenes_noticias` a
   `C:\xampp\htdocs\tec_noticias\imagenes_noticias`. **Moverla, no copiarla**, para no duplicar miles de fotos.
5. Copiar `imagenes_noticias.htaccess` del paquete como `C:\xampp\htdocs\tec_noticias\imagenes_noticias\.htaccess`.

> Es importante que los archivos viejos (`login.php`, `publicar.php`, `tecnoticias.php`, `ajax\`, etc.) **no** queden
> dentro de la carpeta nueva: Apache los serviría en lugar del sistema nuevo.

---

## 7. Permisos de escritura

El usuario con el que corre Apache debe poder **escribir** en:

- `C:\xampp\tec_noticias_app\storage\` (y todas sus subcarpetas),
- `C:\xampp\tec_noticias_app\bootstrap\cache\`,
- `C:\xampp\htdocs\tec_noticias\imagenes_noticias\` (y `thumbnails\`, `thumbnails_190x80\`).

En una instalación normal de XAMPP en Windows esto ya se cumple.

---

## 8. Verificación

Abrir en el navegador (cambiar el dominio por el real):

| Prueba | Resultado esperado |
|---|---|
| `/tec_noticias/tecnoticias.php` | Portada con las noticias recientes y sus fotos |
| Clic en una noticia | Artículo con galería y "Anterior/Siguiente" |
| Buscar una palabra en el portal | Resultados; al bajar se cargan más |
| **Página principal del Tec (carrusel)** | Muestra las 10 noticias recientes con su foto, igual que antes |
| `/tec_noticias/login.php` | Pantalla de inicio de sesión |
| Entrar con un usuario y su contraseña temporal | Pide cambiar la contraseña |
| "+ Nueva Noticia": crear una de prueba con 2 imágenes, Vista previa, Finalizar y publicar | Aparece en el panel y en el portal; las imágenes existen en `imagenes_noticias`, `thumbnails` y `thumbnails_190x80` |
| Editar esa noticia y luego "Eliminar noticia" | Se borra junto con sus imágenes |
| `/tec_noticias/imagenes_noticias/` | **No** lista archivos (error 403) |
| `/tec_noticias/una-pagina-que-no-existe` | Página "404" sencilla, **sin** detalles técnicos (si aparecen, `APP_DEBUG` está en `true`) |
| "Cerrar sesión" | Regresa al login |

Revisar que no haya errores en `C:\xampp\tec_noticias_app\storage\logs\laravel.log`.

Cuando todo funcione, la carpeta `tec_noticias_anterior` puede conservarse unos días y luego borrarse
(los respaldos del paso 2 siguen disponibles).

---

## 9. (Opcional) Limpieza de datos

El sistema incluye un comando que **revisa** la base y reporta: noticias con código malicioso inyectado,
fotos sin noticia, noticias vacías y fechas inválidas. Primero solo reporta, sin cambiar nada:

    cd C:\xampp\tec_noticias_app
    "C:\xampp\php\php.exe" artisan tecnoticias:limpiar-datos

Para limpiar el código malicioso de las noticias (pide confirmación y guarda un respaldo de lo que cambia):

    "C:\xampp\php\php.exe" artisan tecnoticias:limpiar-datos --aplicar

Para borrar las fotos sin noticia (no se ven en ningún lado):

    "C:\xampp\php\php.exe" artisan tecnoticias:limpiar-datos --borrar-huerfanas

Los respaldos de estos cambios quedan en `C:\xampp\tec_noticias_app\storage\app\respaldos\`.

---

## 10. Regresar al sistema anterior (si algo falla)

1. Renombrar `C:\xampp\htdocs\tec_noticias` a `C:\xampp\htdocs\tec_noticias_laravel`.
2. Mover `C:\xampp\htdocs\tec_noticias_laravel\imagenes_noticias` de regreso a
   `C:\xampp\htdocs\tec_noticias_anterior\imagenes_noticias`.
3. Renombrar `C:\xampp\htdocs\tec_noticias_anterior` a `C:\xampp\htdocs\tec_noticias`.

Las noticias e imágenes creadas con el sistema nuevo **se conservan y se ven en el anterior**, porque usan las mismas
tablas y el mismo formato. Las tablas `users` y `migrations` no afectan al sistema anterior y pueden quedarse.
Si se quiere volver exactamente al estado previo, restaurar el respaldo del paso 2.

---

## 11. Seguridad

- `APP_DEBUG` siempre en `false` en producción.
- No mover `tec_noticias_app` (ni su `.env`) dentro de `htdocs`.
- Las contraseñas del panel se guardan cifradas. Las de `tec_config` (sistema anterior) estaban en texto plano:
  conviene cambiar la contraseña del usuario de la base de datos y no reutilizar las anteriores.
- El inicio de sesión se bloquea un minuto tras 5 intentos fallidos.

---

## 12. Actualizaciones futuras

Con un paquete nuevo:

1. Respaldo (paso 2).
2. Reemplazar el contenido de `C:\xampp\tec_noticias_app` **excepto** el archivo `.env` y la carpeta `storage`.
3. Reemplazar el contenido de `C:\xampp\htdocs\tec_noticias` **excepto** la carpeta `imagenes_noticias`.
4. Ejecutar:

        cd C:\xampp\tec_noticias_app
        "C:\xampp\php\php.exe" artisan migrate --force
        "C:\xampp\php\php.exe" artisan view:clear