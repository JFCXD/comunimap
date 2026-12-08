<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Problema</title>
    <style>
        @page { margin: 28px 34px 30px; }
        body { font-family: DejaVu Sans, sans-serif; color:#263449; font-size:11px; margin:0; }
        .encabezado { position:relative; min-height:65px; padding:8px 85px 10px; text-align:center; border-bottom:2px solid #0b4e89; margin-bottom:13px; }
        .logo-otb { position:absolute; right:6px; top:3px; width:65px; max-height:65px; }
        .titulo-sistema { color:#153e6e; font-size:18px; font-weight:bold; margin-top:5px; }
        .subtitulo { font-size:10px; color:#58677a; line-height:1.5; margin-top:4px; }
        .titulo-reporte { text-align:center; color:#0b4e89; font-size:16px; font-weight:bold; margin:12px 0; }
        .reporte { border:1px solid #d5dfe9; padding:12px 14px; }
        .datos-titulo { font-size:12px; text-align:center; font-weight:bold; color:#0b4e89; margin:0 0 9px; }
        .datos { width:100%; border-collapse:collapse; table-layout:fixed; margin-bottom:10px; }
        .datos td { border:1px solid #d4dce6; padding:7px 9px; vertical-align:top; overflow-wrap:break-word; }
        .datos .etiqueta { width:24%; color:#153e6e; background:#edf4fb; }
        .datos tr:nth-child(even) td.valor { background:#f6f9fc; }
        .etiqueta { font-weight:bold; }
        .estado { display:inline-block; padding:3px 8px; background:#fff1d0; color:#805500; font-weight:bold; }
        .estado-solucionado { background:#e7f3e9; color:#24623b; }
        .foto-titulo { font-size:12px; color:#0b4e89; font-weight:bold; text-align:center; margin:12px 0 8px; }
        .foto-panel { border:1px solid #d5dfe9; padding:10px; text-align:center; page-break-inside:avoid; }
        .foto { max-width:94%; max-height:230px; }
        .solucion { margin-top:12px; border:1px solid #d5dfe9; padding:10px; }
        .solucion-titulo { font-size:12px; font-weight:bold; color:#0b4e89; text-align:center; margin-bottom:9px; page-break-after:avoid; }
        .solucion-texto { background:#f0f6fc; border-left:4px solid #08b1df; padding:9px; white-space:pre-wrap; overflow-wrap:break-word; line-height:1.5; margin:7px 0 10px; }
        .evidencias { width:100%; border-collapse:collapse; table-layout:fixed; page-break-inside:avoid; }
        .evidencias td { width:50%; border:1px solid #d4dce6; padding:8px; vertical-align:top; text-align:center; }
        .evidencia-img { max-width:100%; max-height:155px; }
        .evidencia-label { font-weight:bold; color:#153e6e; background:#edf4fb; padding:5px; margin-bottom:7px; }
        .pie { margin-top:15px; padding-top:8px; border-top:1px solid #d4dce6; text-align:center; font-size:9px; color:#64748b; }
    </style>
</head>
<body>
@php
    $logoOtbPdf = null;
    foreach (['logo-otb-compacto.jpg.base64', 'logo-otb-real.jpg.base64', 'logo-nuevo.jpg.base64', 'logo.jpg.base64'] as $archivoLogoOtb) {
        $rutaLogoOtb = resource_path('otb-documentos/'.$archivoLogoOtb);
        if (!is_readable($rutaLogoOtb)) continue;
        $contenidoLogoOtb = trim(file_get_contents($rutaLogoOtb));
        $bytesLogoOtb = base64_decode($contenidoLogoOtb, true);
        if ($bytesLogoOtb !== false && substr($bytesLogoOtb, 0, 2) === "\xFF\xD8") {
            $logoOtbPdf = 'data:image/jpeg;base64,'.$contenidoLogoOtb;
            break;
        }
    }
@endphp
    @foreach($reportes as $reporte)
        @php
            $esSolucionadoPdf = in_array(strtolower(trim((string)$reporte->estado)), ['solucionado', 'resuelto'], true);
            $evidenciaSolucionPdf = $esSolucionadoPdf ? ($solucionPdf ?? null) : null;
        @endphp
        <div class="encabezado">
            @if($logoOtbPdf)<img class="logo-otb" src="{{ $logoOtbPdf }}" alt="Logo OTB Universitario Alto">@endif
            <div class="titulo-sistema">
                Barrio Universitario Alto
            </div>
            <div class="subtitulo">
                Sistema Digital para la Gestión y Alerta de Problemas Comunitarios
            </div>
        </div>
        <div class="titulo-reporte">
            REPORTE DE PROBLEMA COMUNITARIO
        </div>
        <div class="reporte">
            <div class="datos-titulo">Información del reporte</div>
            <table class="datos">
                <tr><td class="etiqueta">N.º de Reporte:</td><td class="valor">{{ $reporte->idReporte }}</td></tr>
                <tr><td class="etiqueta">Título:</td><td class="valor">{{ $reporte->titulo }}</td></tr>
                <tr><td class="etiqueta">Categoría:</td><td class="valor">{{ $reporte->categoria }}</td></tr>
                <tr><td class="etiqueta">Descripción:</td><td class="valor">{{ $reporte->descripcion }}</td></tr>
                <tr><td class="etiqueta">Dirección:</td><td class="valor">{{ $reporte->direccion }}</td></tr>
                <tr><td class="etiqueta">Ubicación:</td><td class="valor">{{ $reporte->ubicacion }}</td></tr>
                <tr><td class="etiqueta">Estado:</td><td class="valor"><span class="estado{{ $esSolucionadoPdf ? ' estado-solucionado' : '' }}">
                    {{ $reporte->estado }}
                </span></td></tr>
                <tr><td class="etiqueta">Reportado por:</td><td class="valor">{{ $reporte->usuario }}</td></tr>
            </table>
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
                <div class="foto-panel">
                <div class="foto-titulo">
                    Evidencia fotográfica
                </div>
                <img
                    src="{{ public_path('storage/' . $reporte->imagen) }}"
                    class="foto"
                >
                </div>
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