<?php

namespace Database\Seeders;

use App\Models\EstructuraExamen;
use App\Models\ItemCatalogo;
use App\Models\ParametroConfig;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LaboratoryProSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // --- 1. EXAMEN: HEMOGRAMA COMPLETO (Con Fórmulas) ---
        $hemograma = ItemCatalogo::create([
            'nombre' => 'Hemograma Completo',
            'tipo' => 'examen',
            'precio' => 15.00,
            'codigo_interno' => 'HEM-001'
        ]);

        // Parámetro: Hemoglobina
        $eHb = EstructuraExamen::create([
            'examen_id' => $hemograma->id,
            'nombre' => 'Hemoglobina',
            'tipo' => 'parametro',
            'orden' => 1
        ]);
        ParametroConfig::create([
            'estructura_examen_id' => $eHb->id,
            'unidad_medida' => 'g/dL',
            'rango_referencia_texto' => '12.0 - 16.0',
            'tipo_dato' => 'numerico'
        ]);

        // Parámetro: Hematocrito
        $eHt = EstructuraExamen::create([
            'examen_id' => $hemograma->id,
            'nombre' => 'Hematocrito',
            'tipo' => 'parametro',
            'orden' => 2
        ]);
        ParametroConfig::create([
            'estructura_examen_id' => $eHt->id,
            'unidad_medida' => '%',
            'rango_referencia_texto' => '37.0 - 47.0',
            'tipo_dato' => 'numerico',
            'formula' => '[Hemoglobina] * 3' // Ejemplo de cálculo automático
        ]);

        // --- 2. EXAMEN: GENERAL DE HECES (Estructura Jerárquica) ---
        $heces = ItemCatalogo::create([
            'nombre' => 'General de Heces',
            'tipo' => 'examen',
            'precio' => 10.00,
            'codigo_interno' => 'HEC-001'
        ]);

        // SECCIÓN: EXAMEN MACROSCÓPICO
        $secMacro = EstructuraExamen::create([
            'examen_id' => $heces->id,
            'nombre' => 'Examen Macroscópico',
            'tipo' => 'seccion',
            'orden' => 1
        ]);

        // Parámetro dentro de Macroscópico: Color
        $pColor = EstructuraExamen::create([
            'examen_id' => $heces->id,
            'parent_id' => $secMacro->id,
            'nombre' => 'Color',
            'tipo' => 'parametro',
            'orden' => 1
        ]);
        ParametroConfig::create([
            'estructura_examen_id' => $pColor->id,
            'tipo_dato' => 'seleccion',
            'opciones_seleccion' => ['Café', 'Amarillo', 'Verde', 'Negro']
        ]);

        // SECCIÓN: EXAMEN MICROSCÓPICO (PARASITOLOGÍA)
        $secMicro = EstructuraExamen::create([
            'examen_id' => $heces->id,
            'nombre' => 'Examen Microscópico',
            'tipo' => 'seccion',
            'orden' => 2
        ]);

        // Sub-Sección: Protozoarios (Una sección dentro de otra sección)
        $subProto = EstructuraExamen::create([
            'examen_id' => $heces->id,
            'parent_id' => $secMicro->id,
            'nombre' => 'Protozoarios',
            'tipo' => 'seccion',
            'orden' => 1
        ]);

        // Parámetro: Entamoeba Histolytica (Quistes)
        $pEntamoeba = EstructuraExamen::create([
            'examen_id' => $heces->id,
            'parent_id' => $subProto->id,
            'nombre' => 'Entamoeba Histolytica (Quistes)',
            'tipo' => 'parametro',
            'orden' => 1
        ]);
        ParametroConfig::create([
            'estructura_examen_id' => $pEntamoeba->id,
            'tipo_dato' => 'seleccion',
            'opciones_seleccion' => ['No se observan', 'Escasos', 'Moderados', 'Abundantes']
        ]);

        // --- 3. PERFIL: CHEQUEO EJECUTIVO (Une Hemograma y Heces) ---
        $perfil = ItemCatalogo::create([
            'nombre' => 'Perfil Chequeo Ejecutivo',
            'tipo' => 'perfil',
            'precio' => 22.00, // Descuento aplicado (15+10 = 25 -> 22)
            'codigo_interno' => 'PER-EXE'
        ]);

        // Aquí usamos la tabla perfil_contenido (relación muchos a muchos)
        $perfil->examenes()->sync([$hemograma->id, $heces->id]);
    }
}
