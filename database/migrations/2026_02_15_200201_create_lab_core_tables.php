<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pacientes
        Schema::create('pacientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users', 'id');
            $table->string('nombres', 100);
            $table->string('apellidos', 100);
            $table->date('fecha_nacimiento');
            $table->char('genero', 1); // M, F
            $table->string('dui', 20)->unique()->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('email', 100)->nullable();
            $table->text('direccion')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 2. Doctores
        Schema::create('doctores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users', 'id');
            $table->string('nombre_doctor', 150);
            $table->string('jvpm', 20)->nullable();
            $table->decimal('comision_porcentaje', 5, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('categoria_item_catalogo', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->string('nombre');
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 3. Catálogo de Items (Lo que se vende)
        Schema::create('items_catalogo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categoria_item_catalogo_id')->nullable()->constrained('categoria_item_catalogo', 'id');
            $table->string('nombre', 150);
            $table->text('descripcion')->nullable();
            $table->enum('tipo', ['perfil', 'examen']);
            $table->decimal('precio', 10, 2)->default(0);
            $table->string('codigo_interno', 20)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 4. Perfil Contenido (Pivot Mucho a Muchos entre Perfiles y Exámenes)
        Schema::create('perfil_contenido', function (Blueprint $table) {
            $table->foreignId('perfil_id')->constrained('items_catalogo', 'id')->onDelete('cascade');
            $table->foreignId('examen_id')->constrained('items_catalogo', 'id')->onDelete('cascade');
            $table->timestamps();
            $table->primary(['perfil_id', 'examen_id']);
        });

        // 5. Estructura de los Exámenes (La jerarquía técnica interna)
        Schema::create('estructura_examen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examen_id')->constrained('items_catalogo', 'id')->onDelete('cascade');
            $table->foreignId('parent_id')->nullable()->constrained('estructura_examen', 'id')->onDelete('cascade');
            $table->string('nombre', 150);
            $table->enum('tipo', ['seccion', 'parametro']);
            $table->integer('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // 6. Configuración de Parámetros
        Schema::create('parametros_config', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estructura_examen_id')->unique()->constrained('estructura_examen', 'id')->onDelete('cascade');
            $table->string('unidad_medida', 20)->nullable();
            $table->text('rango_referencia_texto')->nullable();
            $table->enum('tipo_dato', ['numerico', 'texto', 'booleano', 'seleccion', 'formula'])->default('numerico');
            $table->jsonb('opciones_seleccion')->nullable(); // Para dropdowns
            $table->text('formula')->nullable(); // Lógica de cálculo
            $table->integer('decimales')->default(2);
            $table->timestamps();
        });

        // 7. Órdenes (Transaccional)
        Schema::create('ordenes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paciente_id')->constrained('pacientes', 'id');
            $table->foreignId('tecnico_id')->nullable()->constrained('users', 'id');
            $table->foreignId('recepcionista_id')->constrained('users', 'id'); // Recepcionista
            $table->string('codigo_orden', 75)->unique();
            $table->enum('estado', ['pendiente', 'en_proceso', 'validada', 'entregada', 'anulada', 'asignada'])->default('pendiente');
            $table->decimal('total_bruto', 10, 2);
            $table->decimal('porcentaje_descuento', 10, 2)->default(0);
            $table->decimal('total_neto', 10, 2);
            $table->boolean('pago_parcial')->default(false);
            $table->decimal('cantidad_pago_parcial', 10, 2)->nullable();
            $table->decimal('total_pagado', 10, 2)->default(0);
            $table->timestamps();

            $table->index('codigo_orden', 'idx_orden_codigo_orden');
        });

        // 8. Detalle de la Orden (Items comprados)
        Schema::create('orden_detalles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes', 'id')->onDelete('cascade');
            $table->foreignId('item_id')->constrained('items_catalogo', 'id');
            $table->decimal('precio_aplicado', 10, 2);
            $table->timestamps();
        });

        // 9. Resultados Clínicos
        Schema::create('resultados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('orden_id')->constrained('ordenes', 'id')->onDelete('cascade');
            $table->foreignId('estructura_examen_id')->constrained('estructura_examen', 'id');
            $table->text('valor_resultado')->nullable();
            $table->boolean('alerta_fuera_rango')->default(false);
            $table->foreignId('validado_por')->nullable()->constrained('users', 'id');
            $table->timestamps();
        });

        // 10. Antibióticos y Antibiogramas
        Schema::create('antibioticos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('resultados_antibiograma', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resultado_id')->constrained('resultados', 'id')->onDelete('cascade');
            $table->foreignId('antibiotico_id')->constrained('antibioticos', 'id');
            $table->char('sensibilidad', 1); // S, I, R
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('resultados_antibiograma');
        Schema::dropIfExists('antibioticos');
        Schema::dropIfExists('resultados');
        Schema::dropIfExists('orden_detalles');
        Schema::dropIfExists('ordenes');
        Schema::dropIfExists('parametros_config');
        Schema::dropIfExists('estructura_examen');
        Schema::dropIfExists('perfil_contenido');
        Schema::dropIfExists('items_catalogo');
        Schema::dropIfExists('doctores');
        Schema::dropIfExists('pacientes');
    }
};
