#!/bin/bash
set -euo pipefail

# Validar que existe el archivo de entorno de producción
if [ ! -f .env.production ]; then
    echo "❌ Error: No se encuentra el archivo .env.production"
    exit 1
fi

echo "🏗️  Iniciando DESPLIEGUE en PRODUCCIÓN (AWS Lightsail)..."

# 1. Bajar y reconstruir
docker compose up -d --build

# 2. Esperar a que la app esté lista
echo "⏳ Esperando a que la app esté lista..."
until docker exec api_lab_lis php -r 'echo "ready";' 2>/dev/null; do
    sleep 2
done

# 3. Optimización de Laravel
echo "⚡ Optimizando Laravel para producción..."
docker exec api_lab_lis php artisan optimize
docker exec api_lab_lis php artisan view:cache

# 4. Migraciones
#echo "🗄️  Ejecutando migraciones..."
#docker exec api_lab_lis php artisan migrate --force

# 5. Reiniciar Worker para que tome los cambios
echo "🔄 Reiniciando Worker..."
docker exec worker_lab_lis php artisan queue:restart

echo "🚀 ¡Despliegue completado con éxito!"