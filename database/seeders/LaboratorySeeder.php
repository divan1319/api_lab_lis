<?php

namespace Database\Seeders;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\ParametroConfig;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LaboratorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. CREACIÓN DE EXÁMENES INDIPENDIENTES (INGRÉDIENTES)
        $glucosa = ItemCatalogo::create([
            'nombre' => 'Glucosa en Ayunas',
            'tipo' => 'examen',
            'precio' => 5.00,
            'codigo_interno' => 'GLU01'
        ]);

        // Estructura para Glucosa (Solo un parámetro)
        $pGlucosa = EstructuraExamen::create([
            'examen_id' => $glucosa->id,
            'nombre' => 'Resultado de Glucosa',
            'tipo' => 'parametro',
            'orden' => 1
        ]);

        ParametroConfig::create([
            'estructura_examen_id' => $pGlucosa->id,
            'unidad_medida' => 'mg/dL',
            'rango_referencia_texto' => '70 - 110',
            'tipo_dato' => 'numerico'
        ]);

        // 2. CREACIÓN DE UN EXAMEN COMPLEJO (GENERAL DE ORINA)
        $orina = ItemCatalogo::create([
            'nombre' => 'General de Orina',
            'tipo' => 'examen',
            'precio' => 8.00,
            'codigo_interno' => 'URI01'
        ]);

        // SECCIÓN: EXAMEN FÍSICO
        $secFisico = EstructuraExamen::create([
            'examen_id' => $orina->id,
            'nombre' => 'Examen Físico',
            'tipo' => 'seccion',
            'orden' => 1
        ]);

        // Parámetro: Color (dentro de Examen Físico)
        $pColor = EstructuraExamen::create([
            'examen_id' => $orina->id,
            'parent_id' => $secFisico->id,
            'nombre' => 'Color',
            'tipo' => 'parametro',
            'orden' => 1
        ]);

        ParametroConfig::create([
            'estructura_examen_id' => $pColor->id,
            'tipo_dato' => 'seleccion',
            'opciones_seleccion' => ['Amarillo', 'Pajizo', 'Ambar', 'Rojizo']
        ]);

        // SECCIÓN: EXAMEN QUÍMICO
        $secQuimico = EstructuraExamen::create([
            'examen_id' => $orina->id,
            'nombre' => 'Examen Químico',
            'tipo' => 'seccion',
            'orden' => 2
        ]);

        // Parámetro: pH
        $ppH = EstructuraExamen::create([
            'examen_id' => $orina->id,
            'parent_id' => $secQuimico->id,
            'nombre' => 'pH',
            'tipo' => 'parametro',
            'orden' => 1
        ]);

        ParametroConfig::create([
            'estructura_examen_id' => $ppH->id,
            'rango_referencia_texto' => '5.0 - 8.0',
            'tipo_dato' => 'numerico'
        ]);

        // 3. CREACIÓN DE UN PERFIL (COMBO)
        $perfilBasico = ItemCatalogo::create([
            'nombre' => 'Perfil Básico de Salud',
            'tipo' => 'perfil',
            'precio' => 10.00, // Precio de oferta
            'codigo_interno' => 'P-BASICO'
        ]);

        // Vinculamos Glucosa y Orina al Perfil usando la tabla perfil_contenido
        $perfilBasico->examenes()->attach([$glucosa->id, $orina->id]);
    }
}
