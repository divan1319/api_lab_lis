<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resultado de Laboratorio - {{ $orden['codigo_orden'] }}</title>
    <style>
        @page {
            margin: 14mm 12mm 16mm 12mm;
        }

        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        /* Utilidades */
        .text-left { text-align: left; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .uppercase { text-transform: uppercase; }
        .w-full { width: 100%; }
        .no-break { page-break-inside: avoid; }

        /* Encabezado */
        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            border-bottom: 2px solid #0f4c81;
            padding-bottom: 6px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .lab-name {
            font-size: 15px;
            font-weight: bold;
            color: #0f4c81;
            margin: 0;
            letter-spacing: 0.5px;
        }

        .lab-subtitle {
            font-size: 8.5px;
            color: #475569;
            margin: 2px 0;
        }

        .lab-contact {
            font-size: 8px;
            color: #64748b;
            margin: 1px 0;
        }

        .doc-title-container {
            text-align: right;
        }

        .doc-title {
            font-size: 12px;
            font-weight: bold;
            color: #0f4c81;
            margin: 0 0 4px 0;
            text-transform: uppercase;
        }

        .order-badge {
            display: inline-block;
            background-color: #0f4c81;
            color: #ffffff;
            font-size: 9px;
            font-weight: bold;
            padding: 3px 8px;
            border-radius: 3px;
        }

        .order-status {
            font-size: 8.5px;
            font-weight: bold;
            margin-top: 3px;
        }

        .status-validada { color: #15803d; }
        .status-borrador { color: #b45309; }

        /* Ficha del Paciente y de la Orden */
        .info-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
        }

        .info-box td {
            padding: 4px 8px;
            font-size: 8.5px;
            vertical-align: top;
        }

        .info-label {
            font-weight: bold;
            color: #334155;
            width: 90px;
        }

        .info-value {
            color: #0f172a;
        }

        .section-separator {
            border-top: 1px solid #e2e8f0;
        }

        /* Contenedores de Exámenes y Resultados */
        .item-container {
            margin-bottom: 12px;
            page-break-inside: avoid;
        }

        .perfil-banner {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 4px 8px;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            border-radius: 2px 2px 0 0;
        }

        .examen-header {
            background-color: #0284c7;
            color: #ffffff;
            padding: 4px 8px;
            font-size: 9.5px;
            font-weight: bold;
            letter-spacing: 0.3px;
        }

        .perfil-item .examen-header {
            background-color: #e0f2fe;
            color: #0369a1;
            border-left: 3px solid #0284c7;
            font-size: 9px;
        }

        /* Tablas de Resultados */
        .results-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            table-layout: fixed;
        }

        .results-table th {
            background-color: #f1f5f9;
            color: #334155;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 5px 6px;
            border-bottom: 1.5px solid #94a3b8;
            border-top: 1px solid #cbd5e1;
        }

        .results-table td {
            padding: 4px 6px;
            font-size: 8.5px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .col-parametro { width: 38%; }
        .col-resultado { width: 22%; }
        .col-unidades { width: 15%; }
        .col-referencia { width: 25%; }

        .row-seccion td {
            background-color: #f8fafc;
            font-weight: bold;
            color: #0f4c81;
            font-size: 8.5px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
            padding: 3px 6px;
        }

        .param-name {
            color: #1e293b;
        }

        .param-result {
            font-weight: bold;
            font-size: 9px;
            color: #0f172a;
        }

        .param-result-alert {
            font-weight: bold;
            font-size: 9px;
            color: #b91c1c;
            background-color: #fef2f2;
            padding: 2px 4px;
            border-radius: 2px;
            border-left: 2px solid #ef4444;
            display: inline-block;
        }

        .param-unit {
            color: #475569;
            font-style: italic;
        }

        .param-ref {
            color: #475569;
            font-size: 8px;
        }

        /* Tabla de Antibiograma */
        .antibiograma-box {
            margin: 4px 0 8px 15px;
            background-color: #fdfefe;
            border: 1px solid #e2e8f0;
            border-radius: 3px;
        }

        .antibiograma-title {
            font-size: 8px;
            font-weight: bold;
            color: #0f4c81;
            padding: 3px 6px;
            background-color: #f1f5f9;
            border-bottom: 1px solid #e2e8f0;
        }

        .antibiograma-table {
            width: 100%;
            border-collapse: collapse;
        }

        .antibiograma-table th {
            font-size: 7.5px;
            background-color: #f8fafc;
            padding: 3px 6px;
            border-bottom: 1px solid #e2e8f0;
        }

        .antibiograma-table td {
            font-size: 8px;
            padding: 2.5px 6px;
            border-bottom: 1px solid #f1f5f9;
        }

        .sens-S { color: #15803d; font-weight: bold; }
        .sens-I { color: #b45309; font-weight: bold; }
        .sens-R { color: #b91c1c; font-weight: bold; }

        /* Pie de página y Validación */
        .footer-container {
            margin-top: 15px;
            page-break-inside: avoid;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .signature-table td {
            vertical-align: top;
            width: 50%;
        }

        .validation-stamp-box {
            border: 1px dashed #0f4c81;
            background-color: #f8fafc;
            padding: 8px;
            border-radius: 4px;
            margin-right: 15px;
        }

        .stamp-title {
            font-size: 8.5px;
            font-weight: bold;
            color: #0f4c81;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .stamp-text {
            font-size: 7.5px;
            color: #475569;
            line-height: 1.25;
        }

        .signature-box {
            text-align: center;
            padding: 5px 20px;
        }

        .signature-line {
            border-top: 1px solid #334155;
            margin-top: 30px;
            margin-bottom: 4px;
        }

        .signature-name {
            font-size: 9px;
            font-weight: bold;
            color: #0f172a;
        }

        .signature-role {
            font-size: 8px;
            color: #64748b;
        }

        .disclaimer-text {
            font-size: 7.5px;
            color: #64748b;
            text-align: center;
            margin-top: 10px;
            border-top: 1px solid #e2e8f0;
            padding-top: 5px;
            line-height: 1.2;
        }

        /* Marca de agua si es borrador */
        .watermark {
            position: fixed;
            top: 35%;
            left: 10%;
            width: 80%;
            text-align: center;
            opacity: 0.08;
            font-size: 42px;
            font-weight: bold;
            color: #dc2626;
            transform: rotate(-30deg);
            z-index: -1000;
        }
    </style>
</head>
<body>

    @if ($orden['es_borrador'])
        <div class="watermark">PRELIMINAR / NO VALIDADO</div>
    @endif

    {{-- Encabezado Institucional --}}
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <h1 class="lab-name">{{ $laboratorio['nombre'] }}</h1>
                <div class="lab-subtitle">{{ $laboratorio['subtitulo'] }}</div>
                <div class="lab-contact">
                    <strong>Dirección:</strong> {{ $laboratorio['direccion'] }} | <strong>Tel:</strong> {{ $laboratorio['telefono'] }}
                </div>
                <div class="lab-contact">
                    <strong>Email:</strong> {{ $laboratorio['email'] }} | <strong>{{ $laboratorio['registro_sanitario'] }}</strong>
                </div>
            </td>
            <td style="width: 40%;" class="doc-title-container">
                <div class="doc-title">Informe de Resultados</div>
                <div class="order-badge">{{ $orden['codigo_orden'] }}</div>
                <div class="order-status">
                    @if ($orden['es_borrador'])
                        <span class="status-borrador">ESTADO: {{ $orden['estado_formateado'] }} (NO VALIDADO)</span>
                    @else
                        <span class="status-validada">ESTADO: VALIDADA OFICIALMENTE</span>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Ficha del Paciente y de la Orden --}}
    <table class="info-box">
        <tr>
            <td class="info-label">Paciente:</td>
            <td class="info-value"><strong>{{ $paciente['nombre_completo'] }}</strong></td>
            <td class="info-label">No. Orden:</td>
            <td class="info-value"><strong>{{ $orden['codigo_orden'] }}</strong></td>
        </tr>
        <tr>
            <td class="info-label">DUI / ID:</td>
            <td class="info-value">{{ $paciente['dui'] }}</td>
            <td class="info-label">Fecha Ingreso:</td>
            <td class="info-value">{{ $orden['fecha_ingreso'] }}</td>
        </tr>
        <tr>
            <td class="info-label">Edad / Sexo:</td>
            <td class="info-value">{{ $paciente['edad'] }} / {{ $paciente['genero'] }}</td>
            <td class="info-label">Fecha Validación:</td>
            <td class="info-value">{{ $orden['fecha_validacion'] }}</td>
        </tr>
        <tr class="section-separator">
            <td class="info-label">Teléfono:</td>
            <td class="info-value">{{ $paciente['telefono'] }}</td>
            <td class="info-label">Validado Por:</td>
            <td class="info-value">{{ $orden['tecnico_nombre'] }}</td>
        </tr>
    </table>

    {{-- Resultados de Exámenes --}}
    @foreach ($items as $item)
        @if ($item['tipo'] === 'perfil')
            <div class="item-container perfil-item">
                <div class="perfil-banner">
                    PERFIL: {{ $item['nombre'] }} ({{ $item['codigo'] ?? 'PRF' }})
                </div>

                @foreach ($item['examenes'] as $examen)
                    <div style="margin-top: 4px;">
                        <div class="examen-header">
                            ANÁLISIS: {{ $examen['nombre'] }}
                            @if (!empty($examen['codigo_interno']))
                                <span style="font-size: 8px; font-weight: normal; opacity: 0.9;">({{ $examen['codigo_interno'] }})</span>
                            @endif
                        </div>

                        <table class="results-table">
                            <thead>
                                <tr>
                                    <th class="col-parametro text-left">Prueba / Parámetro</th>
                                    <th class="col-resultado text-left">Resultado</th>
                                    <th class="col-unidades text-left">Unidades</th>
                                    <th class="col-referencia text-left">Intervalo de Referencia</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($examen['elementos'] as $elem)
                                    @if ($elem['tipo'] === 'seccion')
                                        <tr class="row-seccion">
                                            <td colspan="4" style="padding-left: {{ 6 + ($elem['nivel'] * 10) }}px;">
                                                <strong>&bull; {{ $elem['nombre'] }}</strong>
                                            </td>
                                        </tr>
                                    @else
                                        <tr>
                                            <td class="param-name" style="padding-left: {{ 6 + ($elem['nivel'] * 12) }}px;">
                                                {{ $elem['nombre'] }}
                                            </td>
                                            <td>
                                                @if ($elem['valor'] !== null && $elem['valor'] !== '')
                                                    @if ($elem['alerta_fuera_rango'])
                                                        <span class="param-result-alert">
                                                            {{ $elem['valor'] }} *
                                                        </span>
                                                    @else
                                                        <span class="param-result">
                                                            {{ $elem['valor'] }}
                                                        </span>
                                                    @endif
                                                @else
                                                    <span style="color: #94a3b8; font-style: italic;">Pendiente</span>
                                                @endif
                                            </td>
                                            <td class="param-unit">
                                                {{ $elem['unidad_medida'] ?? '-' }}
                                            </td>
                                            <td class="param-ref">
                                                {{ $elem['rango_referencia'] ?? 'N/A' }}
                                            </td>
                                        </tr>

                                        {{-- Si tiene Antibiograma asociado --}}
                                        @if (!empty($elem['antibiogramas']))
                                            <tr>
                                                <td colspan="4" style="padding: 0;">
                                                    <div class="antibiograma-box">
                                                        <div class="antibiograma-title">Antibiograma / Sensibilidad Antibiótica</div>
                                                        <table class="antibiograma-table">
                                                            <thead>
                                                                <tr>
                                                                    <th class="text-left" style="width: 50%;">Antibiótico</th>
                                                                    <th class="text-center" style="width: 25%;">Sensibilidad</th>
                                                                    <th class="text-left" style="width: 25%;">Interpretación</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($elem['antibiogramas'] as $ab)
                                                                    <tr>
                                                                        <td>{{ $ab['antibiotico'] }}</td>
                                                                        <td class="text-center font-bold sens-{{ $ab['sensibilidad'] }}">
                                                                            {{ $ab['sensibilidad'] }}
                                                                        </td>
                                                                        <td class="sens-{{ $ab['sensibilidad'] }}">
                                                                            {{ $ab['sensibilidad_texto'] }}
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endif
                                    @endif
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center" style="color: #94a3b8; padding: 8px;">
                                            No se han configurado parámetros para este examen.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @else
            {{-- Examen Individual --}}
            <div class="item-container">
                <div class="examen-header">
                    ANÁLISIS: {{ $item['nombre'] }}
                    @if (!empty($item['codigo']))
                        <span style="font-size: 8px; font-weight: normal; opacity: 0.9;">({{ $item['codigo'] }})</span>
                    @endif
                </div>

                <table class="results-table">
                    <thead>
                        <tr>
                            <th class="col-parametro text-left">Prueba / Parámetro</th>
                            <th class="col-resultado text-left">Resultado</th>
                            <th class="col-unidades text-left">Unidades</th>
                            <th class="col-referencia text-left">Intervalo de Referencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($item['examen']['elementos'] as $elem)
                            @if ($elem['tipo'] === 'seccion')
                                <tr class="row-seccion">
                                    <td colspan="4" style="padding-left: {{ 6 + ($elem['nivel'] * 10) }}px;">
                                        <strong>&bull; {{ $elem['nombre'] }}</strong>
                                    </td>
                                </tr>
                            @else
                                <tr>
                                    <td class="param-name" style="padding-left: {{ 6 + ($elem['nivel'] * 12) }}px;">
                                        {{ $elem['nombre'] }}
                                    </td>
                                    <td>
                                        @if ($elem['valor'] !== null && $elem['valor'] !== '')
                                            @if ($elem['alerta_fuera_rango'])
                                                <span class="param-result-alert">
                                                    {{ $elem['valor'] }} *
                                                </span>
                                            @else
                                                <span class="param-result">
                                                    {{ $elem['valor'] }}
                                                </span>
                                            @endif
                                        @else
                                            <span style="color: #94a3b8; font-style: italic;">Pendiente</span>
                                        @endif
                                    </td>
                                    <td class="param-unit">
                                        {{ $elem['unidad_medida'] ?? '-' }}
                                    </td>
                                    <td class="param-ref">
                                        {{ $elem['rango_referencia'] ?? 'N/A' }}
                                    </td>
                                </tr>

                                {{-- Antibiograma --}}
                                @if (!empty($elem['antibiogramas']))
                                    <tr>
                                        <td colspan="4" style="padding: 0;">
                                            <div class="antibiograma-box">
                                                <div class="antibiograma-title">Antibiograma / Sensibilidad Antibiótica</div>
                                                <table class="antibiograma-table">
                                                    <thead>
                                                        <tr>
                                                            <th class="text-left" style="width: 50%;">Antibiótico</th>
                                                            <th class="text-center" style="width: 25%;">Sensibilidad</th>
                                                            <th class="text-left" style="width: 25%;">Interpretación</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach ($elem['antibiogramas'] as $ab)
                                                            <tr>
                                                                <td>{{ $ab['antibiotico'] }}</td>
                                                                <td class="text-center font-bold sens-{{ $ab['sensibilidad'] }}">
                                                                    {{ $ab['sensibilidad'] }}
                                                                </td>
                                                                <td class="sens-{{ $ab['sensibilidad'] }}">
                                                                    {{ $ab['sensibilidad_texto'] }}
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </td>
                                    </tr>
                                @endif
                            @endif
                        @empty
                            <tr>
                                <td colspan="4" class="text-center" style="color: #94a3b8; padding: 8px;">
                                    No se han configurado parámetros para este examen.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    @endforeach

    {{-- Notas sobre valores de alerta si existen --}}
    <div style="font-size: 7.5px; color: #475569; margin-bottom: 10px;">
        <strong>Nota:</strong> Los valores marcados con asterisco (<strong style="color: #b91c1c;">*</strong>) representan resultados fuera de los límites e intervalos de referencia biológicos habituales.
    </div>

    {{-- Bloque de Validación y Firma --}}
    <div class="footer-container">
        <table class="signature-table">
            <tr>
                <td>
                    <div class="validation-stamp-box">
                        <div class="stamp-title">Validación Electrónica Facultativa</div>
                        <div class="stamp-text">
                            <strong>Código de Verificación:</strong> {{ $orden['codigo_orden'] }}<br>
                            <strong>Fecha/Hora Emisión:</strong> {{ $fecha_impresion }}<br>
                            <strong>Estado Clínico:</strong> {{ $orden['estado_formateado'] }}<br>
                            <em>Resultados procesados mediante metodología estandarizada y controles de calidad certificados.</em>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="signature-box">
                        <div class="signature-line"></div>
                        <div class="signature-name">{{ $orden['tecnico_nombre'] }}</div>
                        <div class="signature-role">Lic. en Laboratorio Clínico / Responsable Técnico</div>
                        <div class="signature-role">Firma y Sello Autorizado</div>
                    </div>
                </td>
            </tr>
        </table>

        <div class="disclaimer-text">
            Este informe es de carácter estrictamente confidencial. Los resultados contenidos deben ser interpretados exclusivamente por su médico tratante considerando la correlación clínica del paciente.
        </div>
    </div>

    {{-- Script embebido de Dompdf para numeración de páginas --}}
    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont("Helvetica", "normal");
            $size = 8;
            $color = array(0.4, 0.45, 0.5);

            // Numeración en la esquina inferior derecha
            $text = "Página " . $PAGE_NUM . " de " . $PAGE_COUNT;
            $textWidth = $fontMetrics->getTextWidth($text, $font, $size);
            $x = $pdf->get_width() - 34 - $textWidth;
            $y = $pdf->get_height() - 25;
            $pdf->page_text($x, $y, $text, $font, $size, $color);

            // Texto en esquina inferior izquierda
            $leftText = "Laboratorio Clínico LIS - Orden: " . "{{ $orden['codigo_orden'] }}";
            $pdf->page_text(34, $y, $leftText, $font, $size, $color);
        }
    </script>
</body>
</html>
