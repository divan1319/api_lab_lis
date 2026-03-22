#!/bin/bash

echo "🚀 Iniciando entorno de DESARROLLO..."

# Exportar UID/GID del usuario actual para que los archivos creados en el contenedor
# tengan los mismos permisos que en el host (evita "Insufficient permissions")
export UID=$(id -u)
export GID=$(id -g)

# Levantar contenedores
docker compose -f docker-compose.dev.yml up -d --build

echo "📦 Instalando dependencias de Composer..."
#docker exec -it api_lab_lis_dev composer install
docker exec -it api_lab_lis_dev composer update


echo "🧹 Limpiando y regenerando caché de Laravel..."
docker exec -it api_lab_lis_dev php artisan optimize:clear

echo "✅ Entorno listo en http://localhost:8080"
