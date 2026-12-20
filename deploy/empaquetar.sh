#!/usr/bin/env bash
# Genera el paquete de instalación de Tec Noticias para XAMPP (sin Docker).
# Uso (desde ~/tecnoticias):  bash deploy/empaquetar.sh
set -euo pipefail

RAIZ="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$RAIZ"

# El paquete se arma desde el último commit: así nunca lleva .env, data/ ni archivos de prueba
if [ -n "$(git status --porcelain)" ]; then
  echo "ERROR: hay cambios sin commit. Haz commit primero (el paquete se arma desde el último commit)." >&2
  exit 1
fi

FECHA="$(date +%Y%m%d-%H%M)"
NOMBRE="tec_noticias_laravel_${FECHA}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT
DESTINO="$TMP/$NOMBRE"
mkdir -p "$DESTINO" "$RAIZ/dist"

echo "1/6 Copiando los archivos del último commit..."
git archive HEAD app | tar -x -C "$TMP"
mv "$TMP/app" "$DESTINO/tec_noticias_app"
CORE="$DESTINO/tec_noticias_app"

echo "2/6 Instalando dependencias de producción (sin paquetes de desarrollo)..."
docker run --rm -u "$(id -u):$(id -g)" -e COMPOSER_HOME=/tmp/composer \
  -v "$CORE":/app -w /app composer:2 \
  install --no-dev --optimize-autoloader --no-interaction --no-progress

echo "3/6 Separando la carpeta pública (va en htdocs/tec_noticias)..."
mv "$CORE/public" "$DESTINO/htdocs_tec_noticias"
PUB="$DESTINO/htdocs_tec_noticias"
rm -rf "$PUB/imagenes_noticias"   # la carpeta de imágenes del servidor NO se reemplaza
# index.php debe buscar el núcleo en C:\xampp\tec_noticias_app (dos niveles arriba de htdocs\tec_noticias)
sed -i "s#__DIR__.'/../#__DIR__.'/../../tec_noticias_app/#g" "$PUB/index.php"
if [ "$(grep -c "tec_noticias_app/" "$PUB/index.php")" -lt 3 ]; then
  echo "ERROR: no se pudo ajustar index.php" >&2
  exit 1
fi

echo "4/6 Quitando lo que no va a producción..."
rm -rf "$CORE/tests" "$CORE/node_modules" "$CORE/resources/js" "$CORE/resources/css"
rm -f "$CORE/package.json" "$CORE/package-lock.json" "$CORE/vite.config.js" "$CORE/phpunit.xml" \
      "$CORE/.env" "$CORE/.env.example" "$CORE/README.md"

echo "5/6 Agregando el manual y los archivos de configuración..."
cp deploy/INSTALACION.md "$DESTINO/"
cp deploy/env.produccion.ejemplo "$DESTINO/"
cp deploy/imagenes_noticias.htaccess "$DESTINO/"

echo "6/6 Comprobando que arranca con PHP 8.2 y creando el ZIP..."
docker run --rm -u "$(id -u):$(id -g)" -v "$CORE":/app -w /app php:8.2-cli php artisan --version
(cd "$TMP" && python3 -m zipfile -c "$RAIZ/dist/$NOMBRE.zip" "$NOMBRE")

echo
echo "Listo: dist/$NOMBRE.zip"
ls -lh "$RAIZ/dist/$NOMBRE.zip"
