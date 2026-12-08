@include('plantillas.encabezado')
<body>
<div class="preloader"><div class="lds-ripple"><div class="lds-pos"></div><div class="lds-pos"></div></div></div>
<div id="main-wrapper" data-layout="vertical" data-navbarbg="skin5" data-sidebartype="full"
     data-sidebar-position="absolute" data-header-position="absolute" data-boxed-layout="full">
@include('plantillas.encabezado2')
@include('plantillas.menu')
<div class="page-wrapper">
  <div class="page-breadcrumb"><div class="container-fluid">
    <div class="cm-page-heading">
      <h4 class="page-title"><i class="fa-solid fa-circle-check me-2" aria-hidden="true"></i>Solucionados</h4>
      <p class="cm-subtitle mb-0">Consulta las soluciones, fotografías del antes y después, responsables y anexos.</p>
    </div>
  </div></div>
  <div class="container-fluid">
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="card"><div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h5 class="mb-1">Expedientes solucionados</h5><small class="text-muted">Los colectivos aparecen como un solo caso con su foto posterior, explicación y anexos compartidos.</small></div>
        <span class="badge bg-success">{{ $registros->count() }} visibles</span>
      </div>
      <form method="GET" action="{{ route('solucionados.index') }}" autocomplete="off" class="row g-2 mb-3">
        <div class="col-md-7"><label for="cmSolBuscar" class="form-label">Buscar reporte o vecino</label>
          <input id="cmSolBuscar" class="form-control" name="buscar" maxlength="100" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Título, vecino o número"></div>
        <div class="col-md-3"><label for="cmSolCategoria" class="form-label">Categoría</label>
          <select id="cmSolCategoria" class="form-select" name="categoria"><option value="">Todas</option>
          @foreach($categorias as $cat)<option value="{{ $cat->idCategoria }}" @selected((string)($filtros['categoria'] ?? '') === (string)$cat->idCategoria)>{{ $cat->nombre }}</option>@endforeach
          </select></div>
        <div class="col-md-2 d-flex align-items-end gap-2"><button class="btn btn-primary" type="submit">Filtrar</button>
          <a class="btn btn-outline-secondary" href="{{ route('solucionados.index') }}">Limpiar</a></div>
      </form>
      <div class="table-responsive"><table class="table cm-report-table align-middle">
        <thead><tr><th>Reporte</th><th>Categoría</th><th>Estado</th><th>Foto inicial</th><th>Reportante</th><th>Fecha del reporte</th><th>Acciones</th></tr></thead>
        <tbody>
        @forelse($registros as $r)
          <tr>
            @php
              $solucionFila = $solucionesPorReporte[(int)$r->idReporte] ?? null;
              $integrantesFila = $solucionFila ? (json_decode($solucionFila->reportes_ids, true) ?: [(int)$r->idReporte]) : [(int)$r->idReporte];
              $esColectivo = count($integrantesFila) > 1;
            @endphp
            <td>
              <strong>{{ $r->titulo }}</strong>
              <div class="small text-muted">#{{ $r->idReporte }} @if($solucionFila)· Expediente de cierre #{{ $solucionFila->id }}@endif</div>
              <span class="badge {{ $esColectivo ? 'bg-info text-dark' : 'bg-secondary' }}">{{ $esColectivo ? 'Colectivo' : 'Individual' }}</span>
              @if($esColectivo)<div class="small text-muted mt-1">{{ count($integrantesFila) }} reportes vinculados · 1 solución compartida</div>@endif
            </td>
            <td>{{ $r->categoria }}</td>
            <td><span class="badge bg-success">Solucionado</span>
              @if($solucionFila)<div><small class="text-success">Con evidencia de cierre</small></div>@else<div><small class="text-muted">Histórico sin evidencia nueva</small></div>@endif
            </td>
            <td>@if($r->imagen)<img src="{{ asset('storage/'.$r->imagen) }}" alt="Fotografía inicial del reporte" style="height:54px;width:65px;object-fit:cover;border-radius:7px">@else<span class="text-muted small">Sin foto</span>@endif</td>
            <td>
              @if($esColectivo)<span class="small fw-semibold">{{ count($integrantesFila) }} reportes</span><div class="small text-muted">Ver integrantes en detalle</div>
              @else {{ trim($r->usuario.' '.($r->apellido ?? '')) }} @endif
            </td>
            <td class="small">{{ $r->fechaCreacion }}</td>
            <td><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#cmSolDetalle{{ $r->idReporte }}" aria-label="Ver detalle de solución del reporte {{ $r->idReporte }}"><i class="fa-solid fa-eye"></i> Detalle</button> <button type="button" class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#cmSolEditar{{ $r->idReporte }}"><i class="fa-solid fa-pen"></i> Editar solución</button> <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cmSolBorrar{{ $r->idReporte }}"><i class="fa-solid fa-trash"></i> Borrar</button></td>
          </tr>
        @empty
          <tr><td colspan="7" class="text-center text-muted py-4">No hay reportes solucionados que coincidan con los filtros.</td></tr>
        @endforelse
        </tbody>
      </table></div>
      <div class="alert alert-info mb-0 mt-2 small">
        <i class="fa-solid fa-circle-info me-1" aria-hidden="true"></i>
        Los reportes solucionados antes de esta mejora siguen disponibles como históricos. Los nuevos cierres web exigen explicación y fotografía posterior.
      </div>
    </div></div>
  </div>
  @include('plantillas.pie')
</div></div>
@foreach($registros as $r)
<div class="modal fade" id="cmSolDetalle{{ $r->idReporte }}" tabindex="-1" aria-labelledby="cmSolTitulo{{ $r->idReporte }}" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="cmSolTitulo{{ $r->idReporte }}">Solucionado #{{ $r->idReporte }} · {{ $r->titulo }}</h5>
      <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
    @php
      $solucion = $solucionesPorReporte[(int)$r->idReporte] ?? null;
      $idsDelCaso = $solucion ? (json_decode($solucion->reportes_ids, true) ?: [(int)$r->idReporte]) : [(int)$r->idReporte];
      $cartasRelacionadas = collect($idsDelCaso)->flatMap(
          fn($id) => $cartasPorReporte[(int)$id] ?? []
      )->unique('id')->values();
    @endphp
    <div class="modal-body">
      <div class="d-flex flex-wrap gap-2 mb-3">
        <span class="badge {{ count($idsDelCaso)>1 ? 'bg-info text-dark' : 'bg-secondary' }}">
          {{ count($idsDelCaso)>1 ? 'Expediente colectivo' : 'Reporte individual' }}
        </span>
        @if(count($idsDelCaso)>1)
          <span class="badge bg-light text-dark border">{{ count($idsDelCaso) }} reportes · Una sola solución y anexos</span>
        @endif
      </div>
      @if($solucion)
      <div class="alert alert-success small"><i class="fa-solid fa-check-circle me-1"></i>
        Cierre documentado #{{ $solucion->id }} · {{ count(json_decode($solucion->reportes_ids, true) ?: []) }} reporte(s) vinculados
      </div>
      @endif
      <dl class="row">
        <dt class="col-sm-3">Categoría</dt><dd class="col-sm-9">{{ $r->categoria }}</dd>
        <dt class="col-sm-3">Reportado por</dt><dd class="col-sm-9">{{ trim($r->usuario.' '.($r->apellido ?? '')) }}</dd>
        <dt class="col-sm-3">Estado</dt><dd class="col-sm-9">{{ $r->estado }}</dd>
        <dt class="col-sm-3">Dirección</dt><dd class="col-sm-9">{{ $r->direccion ?: 'No especificada' }}</dd>
        <dt class="col-sm-3">Fecha original</dt><dd class="col-sm-9">{{ $r->fechaCreacion }}</dd>
        <dt class="col-sm-3">Descripción</dt><dd class="col-sm-9" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $r->descripcion }}</dd>
      </dl>
      <div class="row g-3">
        <div class="col-md-6"><div class="border rounded p-3 h-100">
          <h6>Antes · Fotografía original</h6>
          @if($r->imagen)<img class="img-fluid rounded" src="{{ asset('storage/'.$r->imagen) }}" alt="Evidencia fotográfica original" style="max-height:250px;object-fit:contain">
          @else<p class="small text-muted mb-0">No se adjuntó fotografía inicial.</p>@endif
        </div></div>
        <div class="col-md-6"><div class="border rounded p-3 h-100">
          <h6>Después · Evidencia del cierre</h6>
          @if($solucion)
            <a href="{{ asset('storage/'.$solucion->foto_despues) }}" target="_blank" rel="noopener">
              <img class="img-fluid rounded" src="{{ asset('storage/'.$solucion->foto_despues) }}" alt="Fotografía posterior de la solución" style="max-height:250px;object-fit:contain">
            </a>
          @else
            <p class="small text-muted mb-0">Caso histórico: la evidencia posterior no era obligatoria cuando se solucionó.</p>
          @endif
        </div></div>
      </div>
      @if(count($idsDelCaso) > 1)
        <div class="border rounded p-3 mt-3">
          <h6>Reportes y vecinos del expediente colectivo</h6>
          <p class="small text-muted">Cada vecino conserva su reporte original, pero todos comparten la misma fotografía posterior, explicación y anexos.</p>
          <div class="d-flex flex-wrap gap-2">
            @foreach($idsDelCaso as $reporteRelacionado)
              <a class="btn btn-outline-primary btn-sm" href="{{ route('reportes.ver', ['id' => $reporteRelacionado]) }}">
                Reporte #{{ $reporteRelacionado }}
              </a>
            @endforeach
          </div>
        </div>
      @endif
      <div class="border rounded p-3 mt-3">
        <h6>Cartas emitidas relacionadas</h6>
        @forelse($cartasRelacionadas as $carta)
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-bottom">
            <div>
              <div class="fw-semibold small">{{ $carta->asunto ?: 'Carta emitida' }}</div>
              <div class="text-muted small">{{ $carta->codigo }} · {{ $carta->emitida_en }}</div>
            </div>
            <a href="{{ route('cartas.pdf', ['id' => $carta->id]) }}" class="btn btn-outline-primary btn-sm" target="_blank" rel="noopener">
              <i class="fa-solid fa-file-pdf me-1"></i>Ver PDF
            </a>
          </div>
        @empty
          <p class="small text-muted mb-0">Todavía no hay cartas emitidas asociadas a estos reportes.</p>
        @endforelse
      </div>
      <div class="border rounded p-3 mt-3">
        <h6>Explicación de la solución</h6>
        @if($solucion)
          <p style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $solucion->explicacion }}</p>
          <dl class="row small mb-2">
            <dt class="col-sm-4">Responsable de atención</dt><dd class="col-sm-8">{{ $solucion->responsable ?: 'No indicado' }}</dd>
            <dt class="col-sm-4">Registrado por usuario</dt><dd class="col-sm-8">#{{ $solucion->registrado_por }}</dd>
            <dt class="col-sm-4">Fecha de cierre</dt><dd class="col-sm-8">{{ $solucion->created_at }}</dd>
          </dl>
          <h6>Historial del caso</h6>
          <ol class="small mb-3"><li>Reporte registrado el {{ $r->fechaCreacion }}.</li><li>Solución documentada el {{ $solucion->created_at }}.</li></ol>
          <h6>Anexos adicionales</h6>
          @php($anexos = json_decode($solucion->anexos ?? '[]', true) ?: [])
          @forelse($anexos as $archivo)
            <div><a href="{{ asset('storage/'.$archivo['ruta']) }}" target="_blank" rel="noopener">
              <i class="fa-solid fa-paperclip me-1"></i>{{ $archivo['nombre'] }}</a></div>
          @empty
            <p class="small text-muted mb-0">No se adjuntaron archivos adicionales.</p>
          @endforelse
        @else
          <p class="small text-muted mb-0">Este reporte se solucionó antes de habilitar las evidencias. No se inventan explicaciones ni fechas de cierre.</p>
        @endif
      </div>
    </div>
    <div class="modal-footer">
      <a class="btn btn-outline-primary" href="{{ route('reportes.ver',['id'=>$r->idReporte]) }}">Ver reporte original</a>
      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
    </div>
  </div></div>
</div>
<div class="modal fade" id="cmSolEditar{{ $r->idReporte }}" tabindex="-1" aria-labelledby="cmSolEditarTitulo{{ $r->idReporte }}" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <form method="POST" enctype="multipart/form-data" action="{{ route('solucionados.editar-temporal',['id'=>$r->idReporte]) }}">
      @csrf
      <div class="modal-header"><h5 class="modal-title" id="cmSolEditarTitulo{{ $r->idReporte }}">Editar solución #{{ $r->idReporte }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
      <div class="modal-body">
        @if(count($idsDelCaso)>1)<div class="alert alert-info small">Los cambios se aplicarán a la solución compartida de los {{ count($idsDelCaso) }} reportes vinculados.</div>@endif
        @if(!$solucion)<div class="alert alert-info small">Caso histórico: se registrará la documentación ahora, sin modificar la fecha original del reporte.</div>@endif
        <div class="mb-3">
          <label class="form-label" for="cmSolFoto{{ $r->idReporte }}">Fotografía de la solución</label>
          @if($solucion && $solucion->foto_despues)<div class="mb-2"><img src="{{ asset('storage/'.$solucion->foto_despues) }}" alt="Fotografía actual" class="img-fluid rounded" style="max-height:180px;object-fit:contain"></div>@endif
          <input type="file" class="form-control" name="foto_despues" id="cmSolFoto{{ $r->idReporte }}" accept="image/jpeg,image/png,image/webp" @if(!$solucion) required @endif>
          <small class="text-muted">JPG, PNG o WEBP, máximo 6 MB. {{ $solucion ? 'Si no eliges otra imagen, se conserva la actual.' : 'Adjunta evidencia real del trabajo realizado.' }}</small>
        </div>
        <div class="mb-3"><label class="form-label" for="cmSolExp{{ $r->idReporte }}">Explicación de la solución</label><textarea class="form-control" name="explicacion" id="cmSolExp{{ $r->idReporte }}" rows="5" minlength="15" maxlength="10000" required>{{ $solucion->explicacion ?? '' }}</textarea></div>
        <div class="mb-3"><label class="form-label" for="cmSolResp{{ $r->idReporte }}">Responsable de atención (opcional)</label><input class="form-control" name="responsable" id="cmSolResp{{ $r->idReporte }}" maxlength="180" value="{{ $solucion->responsable ?? '' }}"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button><button type="submit" class="btn btn-primary">Guardar cambios</button></div>
    </form>
  </div></div>
</div>
<div class="modal fade" id="cmSolBorrar{{ $r->idReporte }}" tabindex="-1" aria-labelledby="cmSolBorrarTitulo{{ $r->idReporte }}" aria-hidden="true">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="cmSolBorrarTitulo{{ $r->idReporte }}">Borrar reporte solucionado</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
    <div class="modal-body">
      <p>Esta acción elimina definitivamente el reporte seleccionado y sus notificaciones de la base de datos. También dejará de aparecer en Android y estadísticas.</p>
      @if(count($idsDelCaso)>1)<p class="small text-muted">Selecciona únicamente el integrante que deseas borrar. La solución y los demás reportes se conservarán.</p>@endif
      <p class="small text-muted">No se permite borrar reportes vinculados a cartas.</p>
      @foreach($idsDelCaso as $idBorrar)
        <form class="d-flex align-items-center justify-content-between gap-2 border rounded p-2 mb-2" method="POST" action="{{ route('solucionados.borrar-temporal',['id'=>(int)$idBorrar]) }}" onsubmit="return confirm('¿Eliminar definitivamente el reporte #{{ (int)$idBorrar }}?');">
          @csrf
          <input type="hidden" name="confirmar" value="1">
          <a href="{{ route('reportes.ver',['id'=>(int)$idBorrar]) }}" target="_blank" rel="noopener">Reporte #{{ (int)$idBorrar }}</a>
          <button class="btn btn-danger btn-sm" type="submit">Borrar #{{ (int)$idBorrar }}</button>
        </form>
      @endforeach
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button></div>
  </div></div>
</div>
@endforeach
@include('plantillas.scripts')
</body></html>
