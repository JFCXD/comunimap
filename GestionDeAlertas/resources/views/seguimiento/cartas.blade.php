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
      <h4 class="page-title"><i class="fa-solid fa-file-lines me-2" aria-hidden="true"></i>Cartas</h4>
      <p class="cm-subtitle mb-0">Gestiona borradores, consulta cartas emitidas y prepara nuevos documentos.</p>
    </div>
  </div></div>
  <div class="container-fluid">
    @if($errors->any()) <div class="alert alert-danger">{{ $errors->first() }}</div> @endif
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    <div class="row g-3 mb-3">
      <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-3"><i class="fa-solid fa-file-pen text-primary fa-lg"></i><h5 class="mb-0">Borradores</h5>
          <span class="badge bg-secondary ms-auto">{{ $documentos->where('estado','Borrador')->count() }}</span></div>
        <div style="max-height:310px;overflow-y:auto">
        @forelse($documentos->where('estado','Borrador') as $doc)
          <div class="border rounded p-3 mb-2">
            <div class="fw-semibold">{{ $doc->asunto ?: 'Carta sin asunto' }}</div>
            <div class="small text-muted mb-2"><span class="badge {{ count(json_decode($doc->reportes_json, true) ?: []) > 1 ? 'bg-info text-dark' : 'bg-secondary' }}">{{ count(json_decode($doc->reportes_json, true) ?: []) > 1 ? 'Colectiva' : 'Individual' }}</span> · {{ count(json_decode($doc->reportes_json, true) ?: []) }} reporte(s) · Actualizado: {{ $doc->updated_at }}</div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <a class="btn btn-primary btn-sm" href="{{ route('cartas.editar',['id'=>$doc->id]) }}"><i class="fa-solid fa-pen me-1"></i>Continuar edición</a>
              <form method="POST" action="{{ route('cartas.eliminar',['id'=>$doc->id]) }}" onsubmit="return confirm('¿Eliminar este borrador?');">
                @csrf <button class="btn btn-outline-danger btn-sm" type="submit">Eliminar</button>
              </form>
            </div>
          </div>
        @empty
          <p class="small text-muted">Todavía no hay borradores guardados.</p>
        @endforelse
        </div>
      </div></div></div>
      <div class="col-md-6"><div class="card h-100"><div class="card-body">
        <div class="d-flex align-items-center gap-2 mb-3"><i class="fa-solid fa-file-circle-check text-success fa-lg"></i><h5 class="mb-0">Emitidas</h5>
          <span class="badge bg-success ms-auto">{{ $documentos->where('estado','Emitida')->count() }}</span></div>
        <div style="max-height:310px;overflow-y:auto">
        @forelse($documentos->where('estado','Emitida') as $doc)
          <div class="border rounded p-3 mb-2">
            <div class="fw-semibold">{{ $doc->asunto ?: 'Carta emitida' }}</div>
            <div class="small text-muted">{{ $doc->codigo }} · <span class="badge {{ count(json_decode($doc->reportes_json, true) ?: []) > 1 ? 'bg-info text-dark' : 'bg-secondary' }}">{{ count(json_decode($doc->reportes_json, true) ?: []) > 1 ? 'Colectiva' : 'Individual' }}</span> · {{ count(json_decode($doc->reportes_json, true) ?: []) }} reporte(s)</div>
            <div class="small text-muted mb-2">Emisión: {{ $doc->emitida_en }}</div>
            <a class="btn btn-outline-primary btn-sm" href="{{ route('cartas.pdf',['id'=>$doc->id]) }}" target="_blank" rel="noopener"><i class="fa-solid fa-file-pdf me-1"></i>Ver / imprimir PDF</a>
          </div>
        @empty
          <p class="small text-muted">Todavía no hay cartas emitidas y archivadas.</p>
        @endforelse
        </div>
      </div></div></div>
    </div>
    <details class="card mb-3" {{ request()->filled('buscar') || request()->filled('categoria') || request()->boolean('crear') || $documentos->isEmpty() ? 'open' : '' }}>
      <summary class="card-header" style="cursor:pointer;list-style:none">
        <span class="fw-semibold"><i class="fa-solid fa-plus-circle me-1"></i> Preparar nueva carta desde reportes</span>
        <small class="text-muted ms-2">Abrir selección de reportes</small>
      </summary>
      <div class="card-body">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div><h5 class="mb-1">Seleccionar un caso para la carta</h5>
        <small class="text-muted">Los colectivos generan una sola carta para todos sus integrantes. Los individuales se preparan por separado.</small></div>
        <span class="badge bg-primary">{{ $gruposCartas->count() }} colectivos · {{ $registrosIndividuales->count() }} individuales</span>
      </div>
      <form method="GET" action="{{ route('cartas.index') }}" class="row g-2 mb-3" autocomplete="off">
        <div class="col-md-7"><label class="form-label" for="buscarCartas">Buscar reporte o vecino</label>
          <input class="form-control" id="buscarCartas" name="buscar" maxlength="100" value="{{ $filtros['buscar'] ?? '' }}" placeholder="Título, vecino o número de reporte"></div>
        <div class="col-md-3"><label class="form-label" for="categoriaCartas">Categoría</label>
          <select class="form-select" id="categoriaCartas" name="categoria"><option value="">Todas</option>
          @foreach($categorias as $cat)<option value="{{ $cat->idCategoria }}" @selected((string)($filtros['categoria'] ?? '') === (string)$cat->idCategoria)>{{ $cat->nombre }}</option>@endforeach
          </select></div>
        <div class="col-md-2 d-flex align-items-end gap-2"><button class="btn btn-primary" type="submit">Filtrar</button>
          <a class="btn btn-outline-secondary" href="{{ route('cartas.index') }}">Limpiar</a></div>
      </form>
      <div class="d-flex flex-wrap gap-2 mb-3" role="group" aria-label="Tipo de caso">
        <button type="button" class="btn btn-primary cm-cartas-tab" data-cm-carta-tab="colectivos" aria-pressed="true">
          <i class="fa-solid fa-people-group me-1"></i> Colectivos ({{ $gruposCartas->count() }})
        </button>
        <button type="button" class="btn btn-outline-primary cm-cartas-tab" data-cm-carta-tab="individuales" aria-pressed="false">
          <i class="fa-solid fa-user me-1"></i> Individuales ({{ $registrosIndividuales->count() }})
        </button>
      </div>
      <section id="cmCartasColectivos" aria-label="Cartas para casos colectivos">
        @forelse($gruposCartas as $grupo)
          <div class="border rounded p-3 mb-3" style="border-left:4px solid #2563eb!important">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
              <div>
                <strong>{{ $grupo['titulo'] }}</strong>
                <div class="small text-muted">{{ $grupo['categoria'] }} · {{ $grupo['direccion'] ?: 'Sin dirección' }}</div>
              </div>
              <div class="d-flex flex-wrap gap-1">
                <span class="badge bg-info text-dark">Caso colectivo</span>
                <span class="badge {{ $grupo['estadoCaso'] === 'Solucionado' ? 'bg-success' : 'bg-primary' }}">{{ $grupo['estadoCaso'] }}</span>
              </div>
            </div>
            <div class="small my-2"><i class="fa-solid fa-users me-1"></i>{{ $grupo['cantidadReportes'] }} reportes · {{ $grupo['cantidadVecinos'] }} vecinos</div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <a href="{{ route('cartas.colectiva.preparar', ['id'=>$grupo['idReporte']]) }}" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-file-circle-plus me-1"></i> Carta para todos
              </a>
              <details class="d-inline-block">
                <summary class="btn btn-outline-secondary btn-sm">Ver integrantes</summary>
                <div class="border rounded p-3 mt-2">
                  <div class="small fw-semibold mb-2">Vecinos reportantes</div>
                  <ul class="small mb-2">@foreach($grupo['usuarios'] as $vecino)<li>{{ $vecino }}</li>@endforeach</ul>
                  <div class="small fw-semibold mb-1">Reportes originales</div>
                  <div class="d-flex flex-wrap gap-1">
                    @foreach($grupo['idsReportes'] as $miembro)
                      <a class="btn btn-outline-primary btn-sm" href="{{ route('reportes.ver',['id'=>$miembro]) }}">#{{ $miembro }}</a>
                    @endforeach
                  </div>
                </div>
              </details>
            </div>
          </div>
        @empty
          <div class="alert alert-light border">No hay casos colectivos activos que coincidan con la búsqueda.</div>
        @endforelse
        <p class="small text-muted mb-3">Los casos colectivos activos y los que ya cuentan con cierre documentado permanecen agrupados. Una carta incorpora todos sus reportes automáticamente.</p>
      </section>
      <section id="cmCartasIndividuales" aria-label="Cartas para reportes individuales" hidden>
      <form method="GET" action="{{ route('documentos.preparar') }}" id="cmCartasSeleccion">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
          <button class="btn btn-primary" type="submit" id="cmPrepararCarta" disabled><i class="fa-solid fa-file-circle-plus me-1"></i> Preparar carta</button>
          <span class="text-muted small" id="cmSeleccionContador">Seleccionados: 0/30</span>
        </div>
        <div class="table-responsive">
          <table class="table cm-report-table align-middle">
            <thead><tr><th>Elegir</th><th>Reporte</th><th>Categoría</th><th>Estado</th><th>Vecino</th><th>Fecha</th><th>Acciones</th></tr></thead>
            <tbody>
            @forelse($registrosIndividuales as $r)
              <tr>
                <td><input type="checkbox" class="form-check-input cm-carta-check" name="reportes[]" value="{{ $r->idReporte }}" aria-label="Seleccionar reporte {{ $r->idReporte }}"></td>
                <td><strong>{{ $r->titulo }}</strong><div class="small text-muted">#{{ $r->idReporte }}</div></td>
                <td>{{ $r->categoria }}</td>
                <td><span class="badge {{ in_array($r->estado, ['Solucionado','Resuelto']) ? 'bg-success' : ($r->estado === 'Pendiente' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ $r->estado }}</span></td>
                <td>{{ trim($r->usuario.' '.($r->apellido ?? '')) }}</td>
                <td class="small">{{ $r->fechaCreacion }}</td>
                <td><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#cmCartaDetalle{{ $r->idReporte }}" aria-label="Ver detalle del reporte {{ $r->idReporte }}"><i class="fa-solid fa-eye"></i> Detalle</button></td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted py-4">No hay reportes disponibles para los filtros seleccionados.</td></tr>
            @endforelse
            </tbody>
          </table>
        </div>
      </form>
      <p class="small text-muted mb-0">Esta selección corresponde solo a reportes individuales. Las cartas de casos colectivos se crean desde su propia ficha, incluyendo a todos los vecinos.</p>
      </section>
    </div></details>
  </div>
  @include('plantillas.pie')
</div></div>
@foreach($registros as $r)
<div class="modal fade" id="cmCartaDetalle{{ $r->idReporte }}" tabindex="-1" aria-labelledby="cmCartaTitulo{{ $r->idReporte }}" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="cmCartaTitulo{{ $r->idReporte }}">Reporte #{{ $r->idReporte }} · {{ $r->titulo }}</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button></div>
    <div class="modal-body">
      <dl class="row">
        <dt class="col-sm-3">Categoría</dt><dd class="col-sm-9">{{ $r->categoria }}</dd>
        <dt class="col-sm-3">Vecino</dt><dd class="col-sm-9">{{ trim($r->usuario.' '.($r->apellido ?? '')) }}</dd>
        <dt class="col-sm-3">Estado</dt><dd class="col-sm-9">{{ $r->estado }}</dd>
        <dt class="col-sm-3">Dirección</dt><dd class="col-sm-9">{{ $r->direccion ?: 'No especificada' }}</dd>
        <dt class="col-sm-3">Fecha</dt><dd class="col-sm-9">{{ $r->fechaCreacion }}</dd>
        <dt class="col-sm-3">Descripción</dt><dd class="col-sm-9" style="white-space:pre-wrap;overflow-wrap:anywhere">{{ $r->descripcion }}</dd>
      </dl>
      @if($r->imagen)<img src="{{ asset('storage/'.$r->imagen) }}" class="img-fluid rounded" alt="Fotografía original del reporte" style="max-height:260px;object-fit:contain">@endif
    </div>
    <div class="modal-footer"><a class="btn btn-outline-primary" href="{{ route('reportes.ver',['id'=>$r->idReporte]) }}">Ver reporte completo</a>
      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button></div>
  </div></div>
</div>
@endforeach
@include('plantillas.scripts')
<script>
document.addEventListener('DOMContentLoaded',function(){
  const cajas=[...document.querySelectorAll('.cm-carta-check')],boton=document.getElementById('cmPrepararCarta'),contador=document.getElementById('cmSeleccionContador');
  function actualizar(){
    const seleccionadas=cajas.filter(c=>c.checked);
    boton.disabled=seleccionadas.length===0 || seleccionadas.length>30;
    contador.textContent='Seleccionados: '+seleccionadas.length+'/30';
  }
  cajas.forEach(c=>c.addEventListener('change',function(){
    if(cajas.filter(x=>x.checked).length>30){c.checked=false;alert('Puedes seleccionar como máximo 30 reportes.');}
    actualizar();
  }));
  actualizar();
  const tabs=[...document.querySelectorAll('.cm-cartas-tab')];
  const colectivos=document.getElementById('cmCartasColectivos');
  const individuales=document.getElementById('cmCartasIndividuales');
  function seleccionar(tipo){
    colectivos.hidden=tipo!=='colectivos';
    individuales.hidden=tipo!=='individuales';
    tabs.forEach(b=>{
      const activo=b.dataset.cmCartaTab===tipo;
      b.classList.toggle('btn-primary',activo);
      b.classList.toggle('btn-outline-primary',!activo);
      b.setAttribute('aria-pressed',activo?'true':'false');
    });
  }
  tabs.forEach(b=>b.addEventListener('click',()=>seleccionar(b.dataset.cmCartaTab)));
  seleccionar({{ $gruposCartas->count() }} ? 'colectivos' : 'individuales');
});
</script>
</body></html>
