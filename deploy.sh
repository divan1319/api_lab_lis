#!/bin/bash

# Validar que existe el archivo de entorno de producción
if [ ! -f .env.production ]; then
    echo "❌ Error: No se encuentra el archivo .env.production"
    exit 1
fi


echo "🏗️  Iniciando DESPLIEGUE en PRODUCCIÓN..."

# 1. Bajar y reconstruir (Zero-downtime simple)
docker compose up -d --build

# 2. LIMPIEZA CRUCIAL (Añade esta línea)
echo "🧹 Limpiando restos de caché..."
docker exec -it api_lab_lis php artisan config:clear

# 2. Ejecutar optimizaciones dentro del contenedor
echo "⚡ Optimizando Laravel para producción..."
docker exec -it api_lab_lis php artisan optimize
docker exec -it api_lab_lis php artisan view:cache
docker exec -it api_lab_lis php artisan event:cache

# 3. Migraciones (con --force porque es producción)
#echo "🗄️  Ejecutando migraciones..."
#docker exec -it api_lab_lis php artisan migrate --force

echo "🔄 Reiniciando Worker..."
docker exec -it worker_lab_lis php artisan queue:restart

echo "🚀 ¡Despliegue completado con éxito!"