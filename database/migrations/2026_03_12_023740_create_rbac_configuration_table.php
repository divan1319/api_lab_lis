<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabla de Roles
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // Ej: 'Administrador'
            $table->string('slug')->unique(); // Ej: 'admin'
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 2. Tabla de Permisos (Adaptada para Permisos por Módulo)
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');           // Ej: 'Crear Usuarios'
            $table->string('slug')->unique(); // Ej: 'usuarios.crear'
            $table->string('group')->nullable()->index(); // Ej: 'Usuarios' (Agrupador lógico para el Frontend)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Tabla de Menús
        Schema::create('menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('menus')->onDelete('cascade');
            $table->string('name');           // Nombre a mostrar (Ej: 'Dashboard')
            $table->string('slug')->unique(); // Slug (Ej: 'dashboard')
            $table->string('route')->nullable(); // Ruta o URL (Ej: '/dashboard')
            $table->string('icon')->nullable();  // Clase de icono (Ej: 'fas fa-home')
            $table->enum('type', ['link', 'header', 'divider', 'dropdown', 'detail'])->default('link');
            $table->integer('sort_order')->default(0); // Orden de aparición
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // --- TABLAS PIVOTE (Relaciones Muchos a Muchos) ---

        // 4. Relación: Usuarios - Roles
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('role_id')->constrained()->onDelete('cascade');
            $table->primary(['user_id', 'role_id']);
            $table->timestamps();
        });

        // 5. Relación: Roles - Permisos
        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('permission_id')->constrained()->onDelete('cascade');
            $table->foreignId('role_id')->constrained()->onDelete('cascade');
            $table->primary(['permission_id', 'role_id']);
            $table->timestamps();
        });

        // 6. Relación: Menús - Roles
        Schema::create('menu_role', function (Blueprint $table) {
            $table->foreignId('menu_id')->constrained()->onDelete('cascade');
            $table->foreignId('role_id')->constrained()->onDelete('cascade');
            $table->primary(['menu_id', 'role_id']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('menu_role');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::enableForeignKeyConstraints();
    }
};
