#!/bin/bash


echo "🏗️  Iniciando DESPLIEGUE en PRODUCCIÓN..."

# 1. Bajar y reconstruir (Zero-downtime simple)
docker compose up -d --build

# 2. Ejecutar optimizaciones dentro del contenedor
echo "⚡ Optimizando Laravel para producción..."
docker exec -it api_lab_lis php artisan optimize
docker exec -it api_lab_lis php artisan view:cache
docker exec -it api_lab_lis php artisan event:cache

# 3. Migraciones (con --force porque es producción)
echo "🗄️  Ejecutando migraciones..."
docker exec -it api_lab_lis php artisan migrate --force

echo "🚀 ¡Despliegue completado con éxito!"