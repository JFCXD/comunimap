<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Problema</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #333;
            margin: 30px;
        }
        .encabezado {
            border-bottom: 3px solid #343a40;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .logo {
            width: 55px;
            height: 55px;
            object-fit: contain;
            float: left;
            margin-right: 12px;
        }
        .titulo-sistema {
            font-size: 20px;
            font-weight: bold;
            margin-top: 5px;
        }
        .subtitulo {
            font-size: 11px;
            color: #666;
            margin-top: 4px;
        }
        .limpiar {
            clear: both;
        }
        .titulo-reporte {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin: 20px 0;
        }
        .reporte {
            border: 1px solid #d5d5d5;
            border-radius: 5px;
            padding: 15px;
        }
        .dato {
            margin-bottom: 9px;
        }
        .etiqueta {
            font-weight: bold;
        }
        .estado {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 4px;
            background-color: #ffc107;
            color: #222;
            font-weight: bold;
        }
        .foto-titulo {
            font-weight: bold;
            margin-top: 18px;
            margin-bottom: 8px;
        }
        .foto {
            width: 300px;
            max-height: 220px;
            object-fit: contain;
            border: 1px solid #ccc;
        }
        .estado-solucionado {
            background-color: #e7f3e9;
            color: #24623b;
        }
        .solucion {
            margin-top: 15px;
            border-top: 1px solid #d5d5d5;
            padding-top: 12px;
        }
        .solucion-titulo {
            font-size: 13px;
            font-weight: bold;
            color: #24623b;
            margin-bottom: 10px;
            page-break-after: avoid;
        }
        .solucion-texto {
            white-space: pre-wrap;
            overflow-wrap: break-word;
            margin-bottom: 10px;
            line-height: 1.5;
        }
        .evidencias {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            page-break-inside: avoid;
        }
        .evidencias td {
            width: 50%;
            padding: 5px;
            vertical-align: top;
        }
        .evidencia-img {
            max-width: 100%;
            max-height: 155px;
        }
        .evidencia-label {
            font-weight: bold;
            margin-bottom: 6px;
        }
        .pie {
            margin-top: 25px;
            padding-top: 10px;
            border-top: 1px solid #ccc;
            text-align: center;
            font-size: 9px;
            color: #777;
        }
    </style>
</head>
<body>
    @foreach($reportes as $reporte)
        @php
            $esSolucionadoPdf = in_array(strtolower(trim((string)$reporte->estado)), ['solucionado', 'resuelto'], true);
            $evidenciaSolucionPdf = $esSolucionadoPdf ? ($solucionPdf ?? null) : null;
        @endphp
        <div class="encabezado">
            <div class="titulo-sistema">
                Barrio Universitario Alto
            </div>
            <div class="subtitulo">
                Sistema Digital para la Gestión y Alerta de Problemas Comunitarios
            </div>
            <div class="limpiar"></div>
        </div>
        <div class="titulo-reporte">
            REPORTE DE PROBLEMA COMUNITARIO
        </div>
        <div class="reporte">
            <div class="dato">
                <span class="etiqueta">N.º de Reporte:</span>
                {{ $reporte->idReporte }}
            </div>
            <div class="dato">
                <span class="etiqueta">Título:</span>
                {{ $reporte->titulo }}
            </div>
            <div class="dato">
                <span class="etiqueta">Categoría:</span>
                {{ $reporte->categoria }}
            </div>
            <div class="dato">
                <span class="etiqueta">Descripción:</span>
                {{ $reporte->descripcion }}
            </div>
            <div class="dato">
                <span class="etiqueta">Dirección:</span>
                {{ $reporte->direccion }}
            </div>
            <div class="dato">
                <span class="etiqueta">Ubicación:</span>
                {{ $reporte->ubicacion }}
            </div>
            <div class="dato">
                <span class="etiqueta">Estado:</span>
                <span class="estado{{ $esSolucionadoPdf ? ' estado-solucionado' : '' }}">
                    {{ $reporte->estado }}
                </span>
            </div>
            <div class="dato">
                <span class="etiqueta">Reportado por:</span>
                {{ $reporte->usuario }}
            </div>
            @if($evidenciaSolucionPdf)
                <div class="solucion">
                    <div class="solucion-titulo">SOLUCIÓN DEL REPORTE</div>
                    <div class="etiqueta">Descripción de la solución:</div>
                    <div class="solucion-texto">{{ $evidenciaSolucionPdf->explicacion }}</div>
                    <table class="evidencias">
                        <tr>
                            <td>
                                <div class="evidencia-label">Antes — evidencia original</div>
                                @if($reporte->imagen && is_file(public_path('storage/' . $reporte->imagen)))
                                    <img src="{{ public_path('storage/' . $reporte->imagen) }}" class="evidencia-img" alt="Evidencia original">
                                @else
                                    <span>Fotografía original no disponible.</span>
                                @endif
                            </td>
                            <td>
                                <div class="evidencia-label">Después — fotografía de la solución</div>
                                @if($evidenciaSolucionPdf->foto_despues && is_file(public_path('storage/' . $evidenciaSolucionPdf->foto_despues)))
                                    <img src="{{ public_path('storage/' . $evidenciaSolucionPdf->foto_despues) }}" class="evidencia-img" alt="Fotografía de la solución">
                                @else
                                    <span>Fotografía de la solución no disponible.</span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            @else
            @if($reporte->imagen)
                <div class="foto-titulo">
                    Evidencia fotográfica
                </div>
                <img
                    src="{{ public_path('storage/' . $reporte->imagen) }}"
                    class="foto"
                >
            @endif

                @if($esSolucionadoPdf)
                    <div class="solucion">
                        <div class="solucion-titulo">SOLUCIÓN DEL REPORTE</div>
                        <div>Este reporte no cuenta con evidencias de solución registradas.</div>
                    </div>
                @endif
            @endif
        </div>
        <div class="pie">
            Reporte generado desde el Sistema Digital de Gestión de Alertas
        </div>
    @endforeach
</body>

</html>