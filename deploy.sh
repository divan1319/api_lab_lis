#!/bin/bash

# Validar que existe el archivo de entorno de producción
if [ ! -f .env.production ]; then
    echo "❌ Error: No se encuentra el archivo .env.production"
    exit 1
fi

echo "🏗️  Iniciando DESPLIEGUE en PRODUCCIÓN (AWS Lightsail)..."

# 1. Bajar y reconstruir
docker compose up -d --build

# --- INICIO DE BLOQUE DE PERMISOS ---
echo "🔒 Reparando estructura y permisos (Fix Debian/Lightsail)..."

# Creamos las subcarpetas necesarias que Laravel 12 exige para el caché
docker exec -u root api_lab_lis mkdir -p \
    /var/www/storage/framework/cache/data \
    /var/www/storage/framework/sessions \
    /var/www/storage/framework/views \
    /var/www/storage/logs

# Asignamos el dueño correcto (www-data es el estándar de la imagen oficial PHP-FPM)
docker exec -u root api_lab_lis chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache

# Aplicamos permisos 775 (Seguro y funcional para producción)
docker exec -u root api_lab_lis chmod -R 775 /var/www/storage /var/www/bootstrap/cache
# --- FIN DE BLOQUE DE PERMISOS ---

# 2. Limpieza y Optimización
echo "🧹 Limpiando restos de caché..."
docker exec -it api_lab_lis php artisan config:clear

echo "⚡ Optimizando Laravel para producción..."
docker exec -it api_lab_lis php artisan optimize
docker exec -it api_lab_lis php artisan view:cache
docker exec -it api_lab_lis php artisan event:cache

# 3. Migraciones
#echo "🗄️  Ejecutando migraciones..."
#docker exec -it api_lab_lis php artisan migrate --force

echo "🔄 Reiniciando Worker..."
docker exec -it worker_lab_lis php artisan queue:restart

echo "🚀 ¡Despliegue completado con éxito!"