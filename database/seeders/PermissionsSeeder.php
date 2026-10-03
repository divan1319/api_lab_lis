<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            // ── Examenes ──────────────────────────────────────────────
            ['name' => 'Crear examen', 'slug' => 'exams.create', 'group' => 'Examenes'],
            ['name' => 'Editar examen', 'slug' => 'exams.edit', 'group' => 'Examenes'],
            ['name' => 'Eliminar examen', 'slug' => 'exams.delete', 'group' => 'Examenes'],
            ['name' => 'Ver examen', 'slug' => 'exams.view', 'group' => 'Examenes'],

            // ── Nodos (Estructura de Exámenes) ────────────────────────
            ['name' => 'Crear nodo', 'slug' => 'nodes.create', 'group' => 'Examenes'],
            ['name' => 'Editar nodo', 'slug' => 'nodes.edit', 'group' => 'Examenes'],
            ['name' => 'Eliminar nodo', 'slug' => 'nodes.delete', 'group' => 'Examenes'],

            // ── Perfiles ──────────────────────────────────────────────
            ['name' => 'Crear perfil', 'slug' => 'profiles.create', 'group' => 'Perfiles'],
            ['name' => 'Editar perfil', 'slug' => 'profiles.edit', 'group' => 'Perfiles'],
            ['name' => 'Eliminar perfil', 'slug' => 'profiles.delete', 'group' => 'Perfiles'],
            ['name' => 'Ver perfil', 'slug' => 'profiles.view', 'group' => 'Perfiles'],

            // ── Órdenes ───────────────────────────────────────────────
            ['name' => 'Crear orden', 'slug' => 'ordenes.create', 'group' => 'Ordenes'],
            ['name' => 'Editar orden', 'slug' => 'ordenes.edit', 'group' => 'Ordenes'],
            ['name' => 'Eliminar orden', 'slug' => 'ordenes.delete', 'group' => 'Ordenes'],
            ['name' => 'Ver orden', 'slug' => 'ordenes.view', 'group' => 'Ordenes'],
            ['name' => 'Asignar técnico a orden', 'slug' => 'ordenes.assign-technician', 'group' => 'Ordenes'],
            ['name' => 'Entregar y cobrar orden', 'slug' => 'ordenes.deliver', 'group' => 'Ordenes'],
            ['name' => 'Descargar reporte PDF', 'slug' => 'ordenes.download-report', 'group' => 'Ordenes'],

            // ── Resultados ────────────────────────────────────────────
            ['name' => 'Ver resultados', 'slug' => 'resultados.view', 'group' => 'Resultados'],
            ['name' => 'Capturar resultados', 'slug' => 'resultados.capture', 'group' => 'Resultados'],
            ['name' => 'Validar resultados', 'slug' => 'resultados.validate', 'group' => 'Resultados'],

            // ── Categorías del catálogo ───────────────────────────────
            ['name' => 'Crear categoría', 'slug' => 'categorias.create', 'group' => 'Categorias'],
            ['name' => 'Editar categoría', 'slug' => 'categorias.edit', 'group' => 'Categorias'],
            ['name' => 'Eliminar categoría', 'slug' => 'categorias.delete', 'group' => 'Categorias'],
            ['name' => 'Ver categoría', 'slug' => 'categorias.view', 'group' => 'Categorias'],

            // ── Técnicos ──────────────────────────────────────────────
            ['name' => 'Crear técnico', 'slug' => 'tecnicos.create', 'group' => 'Tecnicos'],
            ['name' => 'Editar técnico', 'slug' => 'tecnicos.edit', 'group' => 'Tecnicos'],
            ['name' => 'Eliminar técnico', 'slug' => 'tecnicos.delete', 'group' => 'Tecnicos'],
            ['name' => 'Ver técnico', 'slug' => 'tecnicos.view', 'group' => 'Tecnicos'],

            // ── Secretarias ───────────────────────────────────────────
            ['name' => 'Crear secretaria', 'slug' => 'secretarias.create', 'group' => 'Secretarias'],
            ['name' => 'Editar secretaria', 'slug' => 'secretarias.edit', 'group' => 'Secretarias'],
            ['name' => 'Eliminar secretaria', 'slug' => 'secretarias.delete', 'group' => 'Secretarias'],
            ['name' => 'Ver secretaria', 'slug' => 'secretarias.view', 'group' => 'Secretarias'],

            // ── Pacientes ─────────────────────────────────────────────
            ['name' => 'Crear paciente', 'slug' => 'pacientes.create', 'group' => 'Pacientes'],
            ['name' => 'Editar paciente', 'slug' => 'pacientes.edit', 'group' => 'Pacientes'],
            ['name' => 'Eliminar paciente', 'slug' => 'pacientes.delete', 'group' => 'Pacientes'],
            ['name' => 'Ver paciente', 'slug' => 'pacientes.view', 'group' => 'Pacientes'],

            // ── Accesos — Roles ───────────────────────────────────────
            ['name' => 'Crear rol', 'slug' => 'roles.create', 'group' => 'Accesos'],
            ['name' => 'Editar rol', 'slug' => 'roles.edit', 'group' => 'Accesos'],
            ['name' => 'Eliminar rol', 'slug' => 'roles.delete', 'group' => 'Accesos'],
            ['name' => 'Ver rol', 'slug' => 'roles.view', 'group' => 'Accesos'],

            // ── Accesos — Permisos ────────────────────────────────────
            ['name' => 'Crear permiso', 'slug' => 'permisos.create', 'group' => 'Accesos'],
            ['name' => 'Editar permiso', 'slug' => 'permisos.edit', 'group' => 'Accesos'],
            ['name' => 'Eliminar permiso', 'slug' => 'permisos.delete', 'group' => 'Accesos'],
            ['name' => 'Ver permiso', 'slug' => 'permisos.view', 'group' => 'Accesos'],

            // ── Accesos — Menús ───────────────────────────────────────
            ['name' => 'Crear menú', 'slug' => 'menus.create', 'group' => 'Accesos'],
            ['name' => 'Editar menú', 'slug' => 'menus.edit', 'group' => 'Accesos'],
            ['name' => 'Eliminar menú', 'slug' => 'menus.delete', 'group' => 'Accesos'],
            ['name' => 'Ver menú', 'slug' => 'menus.view', 'group' => 'Accesos'],

            // ── Accesos — Usuarios/Roles ──────────────────────────────
            ['name' => 'Crear usuario', 'slug' => 'usuarios.create', 'group' => 'Accesos'],
            ['name' => 'Editar usuario', 'slug' => 'usuarios.edit', 'group' => 'Accesos'],
            ['name' => 'Eliminar usuario', 'slug' => 'usuarios.delete', 'group' => 'Accesos'],
            ['name' => 'Asignar roles a usuario', 'slug' => 'usuarios.assign-roles', 'group' => 'Accesos'],
            ['name' => 'Ver usuarios y roles', 'slug' => 'usuarios.view', 'group' => 'Accesos'],
        ];

        DB::table('permissions')->upsert($data, ['slug'], ['name', 'group']);
    }
}
