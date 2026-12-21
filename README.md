# Tec Noticias

Sistema de noticias del **Instituto Tecnológico de La Laguna**. Tiene dos partes:

- **Portal público:** portada con las noticias recientes, buscador por palabra y por fechas, y página de cada noticia con su galería de imágenes y créditos.
- **Panel de administración:** con usuario y contraseña. Desde ahí se redactan, editan, publican y eliminan noticias, se suben imágenes con su pie de foto y se registran los créditos de cada nota.

Es una **reconstrucción en Laravel del sistema original hecho en PHP sin framework**. Usa la misma base de datos, la misma carpeta de imágenes y las mismas direcciones públicas. Puede reemplazar al sistema anterior sin romper lo que ya depende de él.

## Índice

- [Tecnologías y requisitos](#tecnologías-y-requisitos)
- [Compatibilidad con el sistema original](#compatibilidad-con-el-sistema-original)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Desarrollo local con Docker (WSL)](#desarrollo-local-con-docker-wsl)
- [Comandos útiles](#comandos-útiles)
- [Despliegue en XAMPP (producción)](#despliegue-en-xampp-producción)
- [Seguridad](#seguridad)
- [Créditos](#créditos)

---

## Tecnologías y requisitos

| Componente | Versión | Dónde se define |
|---|---|---|
| Laravel | 12 | `app/composer.json` (`laravel/framework: ^12.0`) |
| PHP | **8.2 o superior** | `app/composer.json` (`php: ^8.2` y `config.platform.php: 8.2.0`) |
| MariaDB | 10.4 | `docker-compose.yml` (`mariadb:10.4`) |
| Composer | 2 | `docker/php/Dockerfile` (`composer:2`) |
| HTMLPurifier | 4.19 o superior | `app/composer.json` (`ezyang/htmlpurifier`) |

- **PHP:** `config.platform.php` está fijado en `8.2.0`. Composer instala solo versiones de dependencias que funcionan en PHP 8.2, aunque la máquina de desarrollo tenga una versión más nueva. Con PHP 8.1 o anterior el sistema **no arranca**.
- **MariaDB 10.4:** el entorno de desarrollo usa la misma versión que el servidor de producción (10.4.24, según el comentario en `docker-compose.yml`). Así las consultas, los tipos de datos y los respaldos `.sql` se comportan igual en las dos partes.
- **Extensiones de PHP:**
  - El `Dockerfile` agrega `pdo_mysql`, `gd` (con soporte JPEG, FreeType y **WebP**) y `zip`. El resto ya viene en la imagen oficial `php:8.2-apache`.
  - En el servidor de producción deben estar activas: `ctype`, `dom`, `fileinfo`, `filter`, `gd`, `mbstring`, `openssl`, `pdo_mysql`, `session`, `tokenizer` y `xml`.
  - `gd` es la que genera las miniaturas de las imágenes.
- **Composer:** solo se necesita en desarrollo. Ya viene dentro del contenedor. El paquete de producción incluye la carpeta `vendor/` lista, así que en el servidor no hace falta Composer.
- **Apache:** necesita el módulo `mod_rewrite` activo.

---

## Compatibilidad con el sistema original

Esta es la regla más importante del proyecto. El **carrusel de la página principal del Tec** (`carouselMonta.php`) y `new.php` no forman parte de este repositorio. Leen **directamente** la base de datos y la carpeta de imágenes. Para que sigan funcionando:

- **No renombrar** las tablas `tec_noticias` y `tec_fotos`, ni ninguna de sus columnas.
- **No cambiar** los IDs existentes (`id_noticia`, `id_foto`).
- **No mover ni renombrar** la carpeta `imagenes_noticias`.
- **No cambiar el formato de nombre de las imágenes:** cada archivo se llama `{id_foto}.{ext}` (por ejemplo `5321.jpg`). Hay tres copias de cada imagen:
  - `imagenes_noticias/`: la original.
  - `imagenes_noticias/thumbnails/`: miniatura de 150 px por el lado mayor.
  - `imagenes_noticias/thumbnails_190x80/`: 190 px de ancho si es horizontal, 80 px de alto si es vertical.
- **`habilitada = 1` significa "publicada".** Cualquier otro valor es un borrador y no aparece en el portal ni en el carrusel.

La tabla `tec_config` (usuarios del sistema anterior) no se modifica en la operación normal. Solo se lee para crear los usuarios nuevos. El sistema **agrega** dos tablas propias, `users` y `migrations`, que el sistema anterior ignora.

### Direcciones públicas conservadas

Las rutas de `app/routes/web.php` mantienen las URLs del sistema original, así siguen funcionando los enlaces y favoritos existentes:

| URL | Qué muestra |
|---|---|
| `/tec_noticias/tecnoticias.php` | Portada del portal |
| `/tec_noticias/tecnoticias.php?idn=123` | Noticia con ID 123 (solo si está publicada) |
| `/tec_noticias/login.php` | Inicio de sesión |
| `/tec_noticias/publicar.php` | Redactar una noticia nueva (requiere sesión) |
| `/tec_noticias/acerca.php` | Acerca del sistema (requiere sesión) |
| `/tec_noticias/` | Panel con la lista de noticias (requiere sesión) |

---

## Estructura del proyecto

```text
tecnoticias/
├── app/                  Aplicación Laravel: código, vistas, rutas, CSS/JS y comandos
├── docker/               Configuración de PHP 8.2 + Apache para el contenedor (solo desarrollo)
├── deploy/               Script de empaquetado, manual INSTALACION.md y configuración para XAMPP
├── data/                 Respaldo SQL e imágenes para trabajar en local (NO se sube a git)
└── docker-compose.yml    Servicios "app" (PHP + Apache) y "db" (MariaDB 10.4)
```

Lo que **nunca** se sube al repositorio (según `.gitignore` y `app/.gitignore`):

- **`data/`:** contiene el respaldo de la base de datos real. Ese respaldo incluye la tabla `tec_config`, donde el sistema anterior guardaba las contraseñas **en texto plano**. También contiene miles de fotos que no pertenecen al código.
- **`app/.env`:** guarda la clave de la aplicación y la contraseña de la base de datos.
- **`app/public/imagenes_noticias/`, `dist/` (paquetes generados), `app/vendor/` y archivos `*.sql`.**

> `app/README.md` es el README que trae Laravel por defecto. La documentación del proyecto es este archivo.

---

## Desarrollo local con Docker (WSL)

### Requisitos

- Windows con **WSL 2** y **Docker** (Docker Desktop con integración WSL, o Docker Engine dentro de WSL).
- Una copia del respaldo de la base (`.sql`) y de la carpeta de imágenes del servidor.

### 1. Colocar los datos en `data/`

```text
data/
├── sql/                      Aquí va el respaldo .sql de la base "tecno"
└── imagenes_noticias/        Aquí va el contenido de la carpeta de imágenes del servidor
    ├── thumbnails/
    └── thumbnails_190x80/
```

- **El respaldo `.sql`:** MariaDB importa automáticamente todo lo que hay en `data/sql/`, pero **solo la primera vez** que se crea la base, cuando el volumen `db_data` todavía no existe.
- **La carpeta de imágenes:** se monta dentro del contenedor como `app/public/imagenes_noticias`.

### 2. Levantar los contenedores

Desde la raíz del repositorio (`~/tecnoticias`):

```bash
docker compose up -d --build
```

El contenedor `app` espera a que la base de datos esté lista antes de arrancar. Apache corre con el mismo UID que tu usuario de WSL, para poder escribir en `storage/` sin problemas de permisos.

### 3. Instalar dependencias

```bash
docker compose exec -u www-data app composer install
```

### 4. Crear el archivo `.env`

```bash
cp app/.env.example app/.env
```

`app/.env.example` es el de Laravel por defecto: usa SQLite y guarda sesiones y caché en tablas que este proyecto no crea. Cambia en `app/.env` estos valores:

```ini
APP_NAME="Tec Noticias"
APP_URL=http://localhost:8080/tec_noticias
APP_LOCALE=es
APP_FALLBACK_LOCALE=es

DB_CONNECTION=mariadb
DB_HOST=db
DB_PORT=3306
DB_DATABASE=tecno
DB_USERNAME=tecno
DB_PASSWORD=TU_CONTRASEÑA

SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
```

`DB_PASSWORD` debe ser el valor de `MARIADB_PASSWORD` que está en `docker-compose.yml`. Las líneas `DB_*` que vienen comentadas con `#` en `.env.example` hay que descomentarlas.

### 5. Generar la clave, crear la tabla de usuarios y migrar los usuarios

```bash
docker compose exec -u www-data app php artisan key:generate
docker compose exec -u www-data app php artisan migrate
docker compose exec -u www-data app php artisan tecnoticias:migrar-usuarios
```

- **`migrate`:** solo crea las tablas `users` y `migrations`. No toca las tablas de noticias.
- **`tecnoticias:migrar-usuarios`:** crea un usuario del panel por cada usuario de `tec_config` y muestra en pantalla su **contraseña temporal**. Anótalas: no se vuelven a mostrar. Al entrar por primera vez, el sistema obliga a cambiarla.

### 6. Abrir el sistema

| Qué | Dirección |
|---|---|
| Portal público | <http://localhost:8080/tec_noticias/tecnoticias.php> |
| Inicio de sesión | <http://localhost:8080/tec_noticias/login.php> |
| Panel (después de iniciar sesión) | <http://localhost:8080/tec_noticias/> |

El puerto `8080` viene de `docker-compose.yml` (`"8080:80"`). La ruta `/tec_noticias` viene de `docker/apache/tecnoticias.conf` (`Alias /tec_noticias /var/www/app/public`).

### Volver a importar la base desde cero

> **Atención:** esto **borra** la base de datos local, incluidas las noticias y los usuarios que hayas creado en desarrollo.

```bash
docker compose down -v
docker compose up -d
```

Después repite el paso 5 (`migrate` y `tecnoticias:migrar-usuarios`).

---

## Comandos útiles

Todos se ejecutan desde la raíz del repositorio. En producción el equivalente es `"C:\xampp\php\php.exe" artisan ...` desde `C:\xampp\tec_noticias_app`.

### `tecnoticias:migrar-usuarios`

```bash
docker compose exec -u www-data app php artisan tecnoticias:migrar-usuarios
```

- Crea los usuarios del panel a partir de `tec_config`, con contraseña temporal y cambio obligatorio en el primer acceso.
- Las contraseñas antiguas **no se copian**, porque estaban en texto plano.
- También copia los créditos predeterminados de cada usuario (edición, redacción, fotografía y webmaster) y les quita cualquier etiqueta HTML o código.
- Si un usuario ya existe, lo deja igual. Se puede ejecutar más de una vez sin riesgo.

### `tecnoticias:limpiar-datos`

Revisa la base y reporta problemas heredados del sistema anterior. **Sin opciones no cambia nada**:

```bash
docker compose exec -u www-data app php artisan tecnoticias:limpiar-datos
```

El reporte incluye:

1. Noticias con código peligroso (`<script>`, `<iframe>`, `<object>`, `<embed>`, `javascript:` o atributos `on...=`).
2. Registros de `tec_config` con código en los créditos.
3. Fotos huérfanas, es decir, cuya noticia no existe.
4. Noticias sin título o sin contenido.
5. Noticias con fecha `0000-00-00`.
6. Títulos repetidos.

Opciones:

| Opción | Qué hace |
|---|---|
| `--aplicar` | Limpia el código peligroso de las noticias (con HTMLPurifier) y quita las etiquetas de los créditos de `tec_config`. Pide confirmación. |
| `--borrar-huerfanas` | Borra los registros de `tec_fotos` sin noticia y sus archivos (original y las dos miniaturas). Pide confirmación. |

Antes de cambiar algo, las dos opciones guardan un respaldo en JSON de los valores originales en `storage/app/respaldos/`. Los puntos 4, 5 y 6 del reporte son solo informativos.

### Limpiar las vistas compiladas

Úsalo después de modificar una plantilla Blade si no ves el cambio:

```bash
docker compose exec -u www-data app php artisan view:clear
```

### Entrar a la base de datos

```bash
docker compose exec db mariadb -u tecno -p tecno
```

Pedirá la contraseña: es la de `MARIADB_PASSWORD` en `docker-compose.yml`.

---

## Despliegue en XAMPP (producción)

En producción no se usa Docker. El sistema se instala en el XAMPP del servidor del Tec, en Windows. Esta sección resume el proceso. Los pasos detallados, con los resultados esperados de cada comando, están en [`deploy/INSTALACION.md`](deploy/INSTALACION.md).

Se asume que XAMPP está en `C:\xampp`. Si está en otra ruta, hay que ajustarla en todos los pasos y en `APP_PUBLIC_PATH`.

### Cómo queda instalado

```text
C:\xampp\
├── tec_noticias_app\            Núcleo: código, vendor\, storage\ y .env   (FUERA de htdocs)
└── htdocs\
    └── tec_noticias\            Solo la parte pública: index.php, .htaccess, assets\
        └── imagenes_noticias\   Las imágenes de siempre, con su .htaccess
```

El núcleo va **fuera de `htdocs`** por seguridad. Todo lo que está dentro de `htdocs` se puede pedir desde el navegador, y el núcleo contiene el archivo `.env` (con la contraseña de la base y la clave de la aplicación), el código fuente y la carpeta `vendor/`. Dentro de `htdocs\tec_noticias` solo quedan los archivos que el navegador sí necesita. El `index.php` del paquete ya viene ajustado para buscar el núcleo en `..\..\tec_noticias_app`.

### Paso 1. Generar el paquete

En la máquina de desarrollo, desde `~/tecnoticias`:

```bash
bash deploy/empaquetar.sh
```

Necesita Docker funcionando, `python3` y que **no haya cambios sin commit**. El paquete se arma desde el último commit, así nunca incluye `.env`, `data/` ni archivos de prueba. El script:

1. Extrae la carpeta `app/` del último commit.
2. Instala las dependencias de producción, sin paquetes de desarrollo (`composer install --no-dev --optimize-autoloader`).
3. Separa la carpeta pública como `htdocs_tec_noticias`, sin la carpeta de imágenes, y ajusta `index.php` para que apunte a `tec_noticias_app`.
4. Quita lo que no va a producción: pruebas, archivos de Node y Vite, `phpunit.xml`, `.env` y `.env.example`.
5. Agrega el manual, `env.produccion.ejemplo` e `imagenes_noticias.htaccess`.
6. Comprueba que el sistema arranca con PHP 8.2 y crea el ZIP.

Resultado: `dist/tec_noticias_laravel_AAAAMMDD-HHMM.zip`, con este contenido:

| Elemento del ZIP | Destino en el servidor |
|---|---|
| `tec_noticias_app\` | `C:\xampp\tec_noticias_app\` |
| `htdocs_tec_noticias\` | contenido de `C:\xampp\htdocs\tec_noticias\` |
| `env.produccion.ejemplo` | se copia como `C:\xampp\tec_noticias_app\.env` |
| `imagenes_noticias.htaccess` | se copia como `C:\xampp\htdocs\tec_noticias\imagenes_noticias\.htaccess` |
| `deploy/INSTALACION.md` | manual de instalación |


### Paso 2. Revisar los requisitos del servidor

En una ventana de `cmd`:

```bat
"C:\xampp\php\php.exe" -v
"C:\xampp\php\php.exe" -m
```

- **Versión:** debe ser **PHP 8.2 o superior**. Con 8.1 o anterior hay que actualizar XAMPP antes de seguir.
- **Extensiones:** deben aparecer las de la sección [Tecnologías y requisitos](#tecnologías-y-requisitos). Si falta alguna, quita el `;` de su línea en `C:\xampp\php\php.ini` (por ejemplo `;extension=gd`) y reinicia Apache.

**`mod_rewrite`:** en `C:\xampp\apache\conf\httpd.conf` esta línea debe estar **sin `#`**:

```apache
LoadModule rewrite_module modules/mod_rewrite.so
```

En el bloque `<Directory "C:/xampp/htdocs">` debe decir `AllowOverride All` (es lo normal en XAMPP).

**Límites de `php.ini`:** son los que usa el entorno de desarrollo (`docker/php/php.ini`). Ajústalos en `C:\xampp\php\php.ini` y reinicia Apache:

```ini
upload_max_filesize = 20M
post_max_size = 100M
max_file_uploads = 50
memory_limit = 256M
date.timezone = America/Mexico_City
```

- **Límites del publicador:** acepta hasta 20 imágenes por noticia, de 10 MB cada una como máximo. `max_file_uploads` debe ser al menos 20. `deploy/INSTALACION.md` usa 20 y Docker usa 50; los dos valores funcionan.
- **`post_max_size`:** al publicar, todas las imágenes nuevas se envían juntas, así que este valor es el **total** permitido por publicación.

### Paso 3. Respaldos (obligatorio)

**No continuar sin estos dos respaldos.**

```bat
mkdir C:\respaldos
"C:\xampp\mysql\bin\mysqldump.exe" -u USUARIO -p --single-transaction tecno > C:\respaldos\tecno_antes_laravel.sql
```

- Cambia `USUARIO` por el usuario de la base. Pedirá la contraseña.
- Verifica que el `.sql` exista y no pese 0 KB.
- Copia también la carpeta completa `C:\xampp\htdocs\tec_noticias` a `C:\respaldos\tec_noticias_antes_laravel`.

### Paso 4. Copiar el núcleo fuera de `htdocs`

Copia la carpeta `tec_noticias_app` del paquete a `C:\xampp\tec_noticias_app`.

### Paso 5. Configurar el archivo `.env`

Copia `env.produccion.ejemplo` como `C:\xampp\tec_noticias_app\.env`. El nombre es exactamente `.env`, sin extensión. Luego llena estos valores:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://DOMINIO_DEL_TEC/tec_noticias
APP_PUBLIC_PATH="C:/xampp/htdocs/tec_noticias"

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tecno
DB_USERNAME=TU_USUARIO
DB_PASSWORD=TU_CONTRASEÑA

SESSION_SECURE_COOKIE=true
```

| Variable | Qué poner |
|---|---|
| `APP_ENV` / `APP_DEBUG` | Ya vienen como `production` y `false`. **`APP_DEBUG` nunca debe estar en `true` en producción:** mostraría errores con datos internos. |
| `APP_URL` | La dirección real del sistema, con `https://` si el sitio lo usa. |
| `APP_PUBLIC_PATH` | Ruta absoluta de la carpeta pública (la que contiene `imagenes_noticias`), escrita con `/`. Con ella el sistema sabe dónde guardar las imágenes, porque la carpeta pública ya no está junto al núcleo. Solo cambia si XAMPP no está en `C:\xampp`. |
| `DB_USERNAME`, `DB_PASSWORD`, `DB_DATABASE` | Los mismos del sistema actual. Están en `C:\xampp\htdocs\tec_noticias\config\database.php` como `MYSQL_USER`, `MYSQL_PASS` y `MYSQL_DB`. |
| `DB_CONNECTION` | `mariadb`. Si el servidor usa MySQL, cambiar a `mysql`. |
| `SESSION_SECURE_COOKIE` | `true` si el sitio se abre con `https://`; si no, `false`. |

### Paso 6. Generar la clave de la aplicación

```bat
cd C:\xampp\tec_noticias_app
"C:\xampp\php\php.exe" artisan key:generate --force
```

Debe responder `Application key set successfully`.

### Paso 7. Crear la tabla de usuarios y migrar los usuarios

```bat
"C:\xampp\php\php.exe" artisan migrate --force
"C:\xampp\php\php.exe" artisan tecnoticias:migrar-usuarios
```

- **`migrate --force`:** solo **agrega** las tablas `users` y `migrations`. El sistema anterior sigue funcionando mientras tanto.
- **`migrar-usuarios`:** muestra cada usuario con su **contraseña temporal**. Anótalas en ese momento y entrégalas a cada persona en privado.

> **Nunca ejecutar** `migrate:fresh`, `migrate:refresh`, `migrate:reset`, `db:wipe` ni `db:seed` en el servidor. Algunos **borran todas las tablas**, incluidas las noticias.

### Paso 8. Cambiar al sistema nuevo y conectar la carpeta de imágenes

Hazlo en un horario de poco tráfico. Durante unos minutos el portal no estará disponible.

1. Renombra `C:\xampp\htdocs\tec_noticias` a `C:\xampp\htdocs\tec_noticias_anterior`.
2. Crea una carpeta nueva vacía `C:\xampp\htdocs\tec_noticias`.
3. Copia **el contenido** de `htdocs_tec_noticias` del paquete dentro de la carpeta nueva. Deben quedar `index.php`, `.htaccess`, `favicon.ico`, `robots.txt` y la carpeta `assets`.
4. **Mueve** (no copies) `C:\xampp\htdocs\tec_noticias_anterior\imagenes_noticias` a `C:\xampp\htdocs\tec_noticias\imagenes_noticias`. Así la carpeta queda **en la misma ruta de siempre, con el mismo nombre y los mismos archivos**, y el carrusel la sigue encontrando. Moverla evita duplicar miles de fotos.
5. Copia `imagenes_noticias.htaccess` del paquete como `C:\xampp\htdocs\tec_noticias\imagenes_noticias\.htaccess`. Ese archivo impide listar el contenido de la carpeta y bloquea la ejecución de scripts subidos ahí:

```apache
Options -Indexes
<FilesMatch "\.(php|php[0-9]|phtml|phar|pl|py|cgi|sh|asp|aspx|jsp)$">
    Require all denied
</FilesMatch>
```

> Los archivos del sistema anterior (`login.php`, `publicar.php`, `tecnoticias.php`, `ajax\`, etc.) **no** deben quedar dentro de la carpeta nueva. Apache los serviría en lugar del sistema nuevo.

### Paso 9. Permisos de escritura

El usuario con el que corre Apache debe poder **escribir** en:

- `C:\xampp\tec_noticias_app\storage\` y todas sus subcarpetas: sesiones, registros y vistas compiladas.
- `C:\xampp\tec_noticias_app\bootstrap\cache\`: archivos de caché de Laravel.
- `C:\xampp\htdocs\tec_noticias\imagenes_noticias\`, con `thumbnails\` y `thumbnails_190x80\`.

En una instalación normal de XAMPP en Windows esto ya se cumple.

### Paso 10. Cachear configuración, rutas y vistas

Este paso es opcional, pero recomendado: hace que el sistema responda más rápido.

```bat
cd C:\xampp\tec_noticias_app
"C:\xampp\php\php.exe" artisan optimize
```

Guarda en caché la configuración, los eventos, las rutas y las vistas. Desde ese momento los cambios en `.env` **no se aplican** hasta volver a ejecutar el comando. Para quitar la caché:

```bat
"C:\xampp\php\php.exe" artisan optimize:clear
```

### Paso 11. Lista de verificación

Abre cada dirección en el navegador, con el dominio real:

- [ ] `/tec_noticias/tecnoticias.php` muestra la portada con las noticias recientes y sus fotos.
- [ ] Al hacer clic en una noticia se abre el artículo con galería y "Anterior/Siguiente".
- [ ] El buscador del portal da resultados, y al bajar se cargan más.
- [ ] **La página principal del Tec muestra el carrusel** con las noticias recientes y su foto, igual que antes.
- [ ] `/tec_noticias/login.php` muestra el inicio de sesión.
- [ ] Al entrar con un usuario y su contraseña temporal, el sistema pide cambiar la contraseña.
- [ ] Publicar una noticia de prueba:
  - Con **"+ Nueva Noticia"**, crea una noticia con 2 imágenes, revisa la vista previa y usa "Finalizar y publicar".
  - La noticia aparece en el panel y en el portal.
  - Sus imágenes existen en `imagenes_noticias`, `thumbnails` y `thumbnails_190x80`.
- [ ] Editar esa noticia y usar "Eliminar noticia" la borra junto con sus imágenes.
- [ ] `/tec_noticias/imagenes_noticias/` **no** lista archivos (error 403).
- [ ] Una dirección que no existe muestra una página 404 sencilla, **sin** detalles técnicos.
- [ ] "Cerrar sesión" regresa al login.
- [ ] `C:\xampp\tec_noticias_app\storage\logs\laravel.log` no tiene errores nuevos.

Cuando todo funcione, conserva `tec_noticias_anterior` unos días y después puedes borrarla.

### Problemas comunes

| Síntoma | Causa probable | Solución |
|---|---|---|
| **Error 500** (página en blanco o "Server Error") | Falta `APP_KEY`, datos de la base incorrectos, `storage\` o `bootstrap\cache\` sin permiso de escritura, o `tec_noticias_app` en otra ruta | Lee el final de `C:\xampp\tec_noticias_app\storage\logs\laravel.log`: ahí está el error real. No actives `APP_DEBUG` en producción para verlo. Revisa los pasos 5, 6 y 9, y que `index.php` encuentre `C:\xampp\tec_noticias_app`. |
| **404 en todas las rutas** menos los archivos que existen | `mod_rewrite` apagado, `AllowOverride None`, o falta el `.htaccess` de `htdocs\tec_noticias` (es un archivo oculto y a veces no se copia) | Revisa el paso 2 y que exista `C:\xampp\htdocs\tec_noticias\.htaccess`. Ese archivo tiene `RewriteBase /tec_noticias/`: si la carpeta en `htdocs` tiene otro nombre, esa línea debe coincidir. |
| **Las imágenes no aparecen** o no se guardan las nuevas | `imagenes_noticias` no está dentro de `htdocs\tec_noticias`, `APP_PUBLIC_PATH` o `APP_URL` están mal, o falta permiso de escritura | Revisa los pasos 5, 8 y 9. Si usaste el paso 10, después de corregir `.env` ejecuta otra vez `artisan optimize`. |
| **Error de versión de PHP** al abrir el sistema o al ejecutar `artisan` | PHP 8.1 o anterior | Actualiza XAMPP a PHP 8.2 o superior (se recomienda 8.3 o más nueva). |
| **Los cambios en `.env` no se aplican** | La configuración está en caché (paso 10) | Ejecuta `artisan optimize:clear` y después `artisan optimize`. |
| **No se pueden subir muchas imágenes a la vez** | Límites de `php.ini` bajos | Revisa `post_max_size`, `upload_max_filesize` y `max_file_uploads` (paso 2) y reinicia Apache. |

### Actualizaciones futuras

1. Haz los respaldos del paso 3.
2. Reemplaza el contenido de `C:\xampp\tec_noticias_app` **excepto** el archivo `.env` y la carpeta `storage`.
3. Reemplaza el contenido de `C:\xampp\htdocs\tec_noticias` **excepto** la carpeta `imagenes_noticias`.
4. Ejecuta:

```bat
cd C:\xampp\tec_noticias_app
"C:\xampp\php\php.exe" artisan migrate --force
"C:\xampp\php\php.exe" artisan view:clear
"C:\xampp\php\php.exe" artisan optimize
```

La última línea solo es necesaria si usas el paso 10.

### Regresar al sistema anterior

Si algo falla, se puede volver atrás moviendo carpetas: el sistema anterior y el nuevo usan las mismas tablas y el mismo formato de imágenes. Las noticias creadas con el sistema nuevo se siguen viendo en el anterior. El procedimiento está en la sección 10 de `deploy/INSTALACION.md`.

**El detalle completo de la instalación, con todos los pasos y resultados esperados, está en [`deploy/INSTALACION.md`](deploy/INSTALACION.md).**

---

## Seguridad

### Lo que el sistema ya hace

- **Limpieza de HTML con HTMLPurifier:** el contenido de cada noticia pasa por HTMLPurifier antes de guardarse. Elimina scripts, iframes, eventos `on...` y enlaces `javascript:`. El comando `tecnoticias:limpiar-datos --aplicar` hace lo mismo con las noticias antiguas.
- **Protección CSRF:** todos los formularios y peticiones que modifican datos (POST, PUT, DELETE) llevan el token CSRF de Laravel.
- **Contraseñas con bcrypt:** las contraseñas del panel se guardan cifradas con bcrypt. Las del sistema anterior, que estaban en texto plano, no se copian.
- **Límite de intentos en el login:** como máximo 5 intentos por minuto.
- **Cambio de contraseña obligatorio:** los usuarios creados con contraseña temporal no pueden usar el panel hasta cambiarla. La nueva debe tener al menos 10 caracteres, con letras y números, y ser distinta de la actual.
- **Carpeta de imágenes protegida:** no lista su contenido ni ejecuta scripts.
- **Archivos sensibles fuera del navegador:** en producción el núcleo y el `.env` quedan fuera de `htdocs`.

### Recomendaciones

- **No compartir respaldos `.sql`** por correo, chat ni memorias USB. Incluyen `tec_config` con contraseñas antiguas en texto plano.
- **No subir `data/` ni `.env` al repositorio.** Ya están en `.gitignore`; no los fuerces con `git add -f`.
- **No reutilizar en producción las contraseñas de `docker-compose.yml`.** Son solo para desarrollo local.
- **Cambiar la contraseña del usuario de la base de datos** del servidor. Las contraseñas del sistema anterior ya circularon en texto plano.
- **Mantener `APP_DEBUG=false`** en producción.
- **Actualizar PHP:** PHP 8.2 deja de recibir parches de seguridad el **31 de diciembre de 2026**. Conviene actualizar el servidor a PHP 8.3 o superior. El sistema es compatible porque solo exige PHP 8.2 *o superior*.

---

## Créditos

Hecha por **Hugo Montaña** y **José González**.

Instituto Tecnológico de La Laguna.
