@include('plantillas.encabezado')

<body>

    <div class="preloader">
        <div class="lds-ripple">
            <div class="lds-pos"></div>
            <div class="lds-pos"></div>
        </div>
    </div>

    <div id="main-wrapper" data-layout="vertical" data-navbarbg="skin5" data-sidebartype="full"
        data-sidebar-position="absolute" data-header-position="absolute" data-boxed-layout="full">

        @include('plantillas.encabezado2')
        @include('plantillas.menu')

        <div class="page-wrapper">

            {{-- ENCABEZADO Y RESUMEN: SOLO PRESENTACIÓN --}}
            @php
                $cmTotalReportes = count($reportes);
                $cmPendientesReportes = collect($reportes)->filter(fn($r) => $r->estado === 'Pendiente')->count();
                $cmProcesoReportes = collect($reportes)->filter(fn($r) => $r->estado === 'En Proceso')->count();
                $cmSolucionadosReportes = collect($reportes)->filter(fn($r) => in_array($r->estado, ['Solucionado', 'Resuelto']))->count();
            @endphp
            <div class="page-breadcrumb">
                <div class="row align-items-center g-2">
                    <div class="col-md-7">
                        <div class="cm-page-heading">
                            <h4 class="page-title">{{ session('rol') == 'Administrador' ? 'Reportes del barrio' : 'Mis reportes' }}</h4>
                            <p class="cm-subtitle mb-0">{{ session('rol') == 'Administrador' ? 'Consulta y seguimiento de las incidencias registradas.' : 'Revisa el estado de tus incidencias registradas.' }}</p>
                        </div>
                    </div>
                    <div class="col-md-5 text-md-end">
                        @if(session('rol') == 'Administrador')
                            <a href="{{ route('cartas.index') }}" class="btn btn-outline-primary me-2">
                                <i class="fa-solid fa-file-lines me-1"></i> Ver Cartas
                            </a>
                            <a href="{{ route('solucionados.index') }}" class="btn btn-outline-success me-2">
                                <i class="fa-solid fa-check-circle me-1"></i> Ver Solucionados
                            </a>
                            <a href="/reportes/pdf-todos" target="_blank" class="btn btn-primary">
                                <i class="fa fa-file-pdf me-1"></i> Exportar todos
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="container-fluid">

{{-- MENSAJES DE RESULTADO --}}
                @if(session('success'))

                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}

                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                    </div>

                @endif

                @if($errors->any())

                    <div class="alert alert-danger alert-dismissible fade show" role="alert">

                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach

                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>

                    </div>

                @endif

                {{-- Vista administrativa compacta: dos pestañas dentro de Reportes.
                     Cartas y Solucionados conservan su propio menú independiente. --}}
                @if(session('rol') == 'Administrador')
                    @php
                        $cmTotalColectivos = count($casosAlta) + count($casosMedia) + count($casosBaja);
                        $cmIndividualesVisibles = collect($reportes)->filter(
                            fn($r) => !in_array($r->estado, ['Solucionado','Resuelto'], true)
                                && !isset($idsReportesColectivos[(int)$r->idReporte])
                        )->count();
                    @endphp
                    <div class="card mb-3"><div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div>
                                <h5 class="mb-1">Gestión de incidencias activas</h5>
                                <p class="small text-muted mb-0">Cada caso colectivo se muestra una sola vez. Sus reportes originales siguen disponibles en el detalle del caso.</p>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" class="btn btn-primary cm-vista-reporte" data-cm-vista="colectivos" aria-pressed="true">
                                    <i class="fa-solid fa-users me-1"></i> Colectivos ({{ $cmTotalColectivos }})
                                </button>
                                <button type="button" class="btn btn-outline-primary cm-vista-reporte" data-cm-vista="individuales" aria-pressed="false">
                                    <i class="fa-solid fa-user me-1"></i> Individuales ({{ $cmIndividualesVisibles }})
                                </button>
                            </div>
                        </div>
                    </div></div>
                    <section id="cmVistaColectivos" aria-label="Casos colectivos activos">
                @endif
                @if(session('rol') == 'Administrador')

                    @php
                        $secciones = [
                            [
                                'titulo' => 'Casos de atención urgente',
                                'descripcion' => 'Casos reportados por 5 o más vecinos diferentes.',
                                'prioridad' => 'Alta',
                                'color' => 'danger',
                                'icono' => 'fa-exclamation-triangle',
                                'casos' => $casosAlta
                            ],
                            [
                                'titulo' => 'Casos que requieren atención',
                                'descripcion' => 'Casos reportados por 3 o 4 vecinos diferentes.',
                                'prioridad' => 'Media',
                                'color' => 'warning',
                                'icono' => 'fa-exclamation-circle',
                                'casos' => $casosMedia
                            ],
                            [
                                'titulo' => 'Casos en seguimiento',
                                'descripcion' => 'Casos reportados por 2 vecinos diferentes.',
                                'prioridad' => 'Baja',
                                'color' => 'info',
                                'icono' => 'fa-clipboard-list',
                                'casos' => $casosBaja
                            ]
                        ];
                    @endphp

                    @if($cmTotalColectivos === 0)
                        <div class="card mb-3"><div class="card-body text-muted">No existen casos colectivos activos. Consulta la pestaña Individuales.</div></div>
                    @endif

                    @foreach($secciones as $seccion)

                        {{-- No mostrar secciones vacías --}}
                        @if(count($seccion['casos']) > 0)

                            <div class="card mb-4">

                                <div class="card-body">

                                    <h4 class="card-title mb-3 text-{{ $seccion['color'] }}">
                                        <i class="fa {{ $seccion['icono'] }}"></i>

                                        {{ $seccion['titulo'] }}
                                    </h4>

                                    <p class="text-muted">
                                        {{ $seccion['descripcion'] }}
                                    </p>

                                    <div class="table-responsive">

                                        <table class="table table-hover align-middle">

                                            <thead class="table-light">

                                                <tr>
                                                    <th>Problema</th>
                                                    <th>Categoría</th>
                                                    <th>Ubicación</th>
                                                    <th>Vecinos</th>
                                                    <th>Prioridad</th>
                                                    <th>Acciones</th>
                                                </tr>

                                            </thead>

                                            <tbody>

                                                @foreach($seccion['casos'] as $caso)

                                                    <tr>

                                                        {{-- PROBLEMA --}}
                                                        <td>

                                                            <strong>
                                                                {{ $caso['titulo'] }}
                                                            </strong>

                                                            <small class="d-block text-muted">
                                                                {{ $caso['cantidadReportes'] }}
                                                                reportes agrupados
                                                            </small>

                                                        </td>

                                                        {{-- CATEGORÍA --}}
                                                        <td>
                                                            {{ $caso['categoria'] }}
                                                        </td>

                                                        {{-- UBICACIÓN --}}
                                                        <td>

                                                            @if($caso['direccion'])

                                                                {{ $caso['direccion'] }}

                                                            @else

                                                                <span class="text-muted">
                                                                    Ubicación en el mapa
                                                                </span>

                                                            @endif

                                                        </td>

                                                        {{-- VECINOS --}}
                                                        <td>

                                                            <strong>
                                                                {{ $caso['cantidadVecinos'] }}
                                                                vecinos
                                                            </strong>

                                                            <div class="mt-2">

                                                                {{--
                                                                Botón de consulta.

                                                                Siempre dice "Usuarios".

                                                                No permite seleccionar
                                                                ni modificar personas.
                                                                --}}

                                                                <button type="button" class="btn btn-outline-primary btn-sm"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#usuariosCaso{{ $caso['idReporte'] }}">
                                                                    <i class="fa fa-users"></i>
                                                                    Usuarios
                                                                </button>

                                                            </div>

                                                        </td>

                                                        {{-- PRIORIDAD --}}
                                                        <td>

                                                            <span
                                                                class="badge bg-{{ $seccion['color'] }} {{ in_array($seccion['color'], ['warning', 'info']) ? 'text-dark' : '' }}">
                                                                {{ $seccion['prioridad'] }}
                                                            </span>

                                                        </td>

                                                        {{-- CAMBIAR ESTADO DEL GRUPO --}}
                                                        <td>

                                                            <form method="POST"
                                                                action="{{ url('/reportes/casos/' . $caso['idReporte'] . '/estado') }}"
                                                                class="form-estado-grupo"
                                                                data-reportes="{{ $caso['cantidadReportes'] }}">

                                                                @csrf

                                                                <div class="d-flex flex-column gap-2" style="min-width: 170px;">

                                                                    <select name="estado" class="form-select form-select-sm" required>

                                                                        <option value="" selected disabled>
                                                                            Seleccionar estado
                                                                        </option>

                                                                        <option value="Pendiente">
                                                                            Pendiente
                                                                        </option>

                                                                        <option value="En Proceso">
                                                                            En Proceso
                                                                        </option>

                                                                    </select>

                                                                    <button type="submit" class="btn btn-primary btn-sm">
                                                                        <i class="fa fa-save"></i>
                                                                        Guardar estado
                                                                    </button>

                                                                </div>

                                                            </form>
                                                            <a href="{{ route('soluciones.preparar', ['id' => $caso['idReporte'], 'tipo' => 'grupo']) }}"
                                                               class="btn btn-outline-success btn-sm mt-2">
                                                                <i class="fa-solid fa-camera me-1"></i> Registrar solución
                                                            </a>
                                                        </td>

                                                    </tr>

                                                @endforeach

                                            </tbody>

                                        </table>

                                    </div>

                                </div>

                            </div>

                        @endif

                    @endforeach

                @endif
                @if(session('rol') == 'Administrador')
                    </section>
                    <section id="cmVistaIndividuales" aria-label="Reportes individuales activos" hidden>
                @endif

                {{-- =========================================
                LISTA GENERAL DE REPORTES
                ========================================== --}}
                @php
                    $reportesActivos = collect($reportes)->reject(fn($r) => in_array($r->estado, ['Solucionado', 'Resuelto']))->values();
                    if (session('rol') === 'Administrador') {
                        $reportesActivos = $reportesActivos->reject(
                            fn($r) => isset($idsReportesColectivos[(int)$r->idReporte])
                        )->values();
                    }
                    $categoriasIndividuales = $reportesActivos->map(fn($r) => ['id' => $r->idCategoria, 'nombre' => $r->nombre])
                        ->unique('id')->sortBy('nombre')->values();
                    $filtroBuscar = mb_strtolower(trim($filtrosIndividuales['buscar'] ?? ''));
                    $filtroCategoria = $filtrosIndividuales['categoria'] ?? null;
                    $filtroEstado = $filtrosIndividuales['estado_individual'] ?? null;
                    $filtroDesde = $filtrosIndividuales['fecha_desde'] ?? null;
                    $filtroHasta = $filtrosIndividuales['fecha_hasta'] ?? null;
                    $filtrosActivos = $filtroBuscar !== '' || $filtroCategoria !== null || $filtroEstado !== null
                        || $filtroDesde !== null || $filtroHasta !== null;
                    $reportesActivosFiltrados = $reportesActivos->filter(function ($r) use ($filtroBuscar, $filtroCategoria, $filtroEstado, $filtroDesde, $filtroHasta) {
                        if ($filtroBuscar !== '' && !str_contains(mb_strtolower($r->titulo.' '.$r->usuario.' #'.$r->idReporte), $filtroBuscar)) return false;
                        if ($filtroCategoria !== null && (int) $r->idCategoria !== (int) $filtroCategoria) return false;
                        if ($filtroEstado !== null && $r->estado !== $filtroEstado) return false;
                        $fecha = substr((string) $r->fechaCreacion, 0, 10);
                        if ($filtroDesde !== null && $fecha < $filtroDesde) return false;
                        if ($filtroHasta !== null && $fecha > $filtroHasta) return false;
                        return true;
                    })->values();
                    $reportesSolucionados = collect($reportes)->filter(fn($r) => in_array($r->estado, ['Solucionado', 'Resuelto']))->values();
                @endphp
                @php
                    $listadosVisibles = [
                        ['titulo' => 'Reportes individuales', 'descripcion' => 'Problemas pendientes y en proceso.', 'registros' => $reportesActivosFiltrados, 'historial' => false]
                    ];
                    if (session('rol') !== 'Administrador') {
                        $listadosVisibles[] = [
                            'titulo' => 'Reportes solucionados',
                            'descripcion' => 'Historial de problemas atendidos.',
                            'registros' => $reportesSolucionados,
                            'historial' => true
                        ];
                    }
                @endphp
                @foreach($listadosVisibles as $grupoReportes)
                <div class="card mb-4" @if(!$grupoReportes['historial']) id="reportes-individuales" @endif>

                    <div class="card-body">

                        <h4 class="card-title mb-3">
                            {{ $grupoReportes['titulo'] }}
                        </h4>
                        <p class="text-muted mb-3">{{ $grupoReportes['descripcion'] }}</p>

                        @if(!$grupoReportes['historial'])
                            {{-- Filtrar únicamente la tabla individual; no se altera el conjunto de casos agrupados. --}}
                            <form method="GET" action="{{ url('/reportes') }}#reportes-individuales"
                                  autocomplete="off" class="border rounded p-3 mb-3 bg-light" aria-label="Filtros de reportes individuales">
                                <div class="row g-2 align-items-end">
                                    <div class="col-lg-3 col-md-6">
                                        <label for="cmBuscarIndividual" class="form-label mb-1">Buscar reporte o vecino</label>
                                        <input id="cmBuscarIndividual" name="buscar" type="search" maxlength="100"
                                               autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false"
                                               class="form-control form-control-sm" placeholder="Título, nombre o número"
                                               value="{{ $filtrosIndividuales['buscar'] ?? '' }}">
                                    </div>
                                    <div class="col-lg-2 col-md-6">
                                        <label for="cmCategoriaIndividual" class="form-label mb-1">Categoría</label>
                                        <select id="cmCategoriaIndividual" name="categoria" class="form-select form-select-sm">
                                            <option value="">Todas</option>
                                            @foreach($categoriasIndividuales as $categoriaIndividual)
                                                <option value="{{ $categoriaIndividual['id'] }}"
                                                    {{ (string) ($filtroCategoria ?? '') === (string) $categoriaIndividual['id'] ? 'selected' : '' }}>
                                                    {{ $categoriaIndividual['nombre'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-6">
                                        <label for="cmEstadoIndividual" class="form-label mb-1">Estado</label>
                                        <select id="cmEstadoIndividual" name="estado_individual" class="form-select form-select-sm">
                                            <option value="">Todos</option>
                                            <option value="Pendiente" {{ $filtroEstado === 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                                            <option value="En Proceso" {{ $filtroEstado === 'En Proceso' ? 'selected' : '' }}>En Proceso</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-2 col-md-6">
                                        <label for="cmFechaDesdeIndividual" class="form-label mb-1">Desde</label>
                                        <input id="cmFechaDesdeIndividual" name="fecha_desde" type="date"
                                               class="form-control form-control-sm" value="{{ $filtroDesde ?? '' }}">
                                    </div>
                                    <div class="col-lg-2 col-md-6">
                                        <label for="cmFechaHastaIndividual" class="form-label mb-1">Hasta</label>
                                        <input id="cmFechaHastaIndividual" name="fecha_hasta" type="date"
                                               class="form-control form-control-sm" value="{{ $filtroHasta ?? '' }}">
                                    </div>
                                    <div class="col-lg-1 col-md-6 d-flex gap-1 flex-wrap">
                                        <button type="submit" class="btn btn-primary btn-sm" title="Aplicar filtros">Filtrar</button>
                                        <a class="btn btn-outline-secondary btn-sm" href="{{ url('/reportes') }}#reportes-individuales" title="Quitar todos los filtros">Limpiar</a>
                                    </div>
                                </div>
                            </form>
                            <p class="small text-muted mb-3" role="status">
                                Mostrando {{ $reportesActivosFiltrados->count() }} de {{ $reportesActivos->count() }} reportes individuales.
                                @if($filtrosActivos) <span class="fw-semibold">Filtros aplicados.</span> @endif
                            </p>
                        @endif

                                                <div class="table-responsive">

                            <table class="table table-hover align-middle cm-report-table">

                                <thead class="table-light">

                                    <tr>
                                        <th>Título</th>
                                        <th>Categoría</th>
                                        <th>Estado</th>
                                        <th>Foto</th>
                                        <th>Usuario</th>
                                        <th>Acciones</th>
                                    </tr>

                                </thead>

                                <tbody>

                                    @forelse($grupoReportes['registros'] as $reporte)

                                        <tr>

                                            {{-- TÍTULO --}}
                                            <td>

                                                <strong>
                                                    {{ $reporte->titulo }}
                                                </strong>

                                            </td>

                                            {{-- CATEGORÍA --}}
                                            <td>
                                                {{ $reporte->nombre }}
                                            </td>

                                            {{-- ESTADO --}}
                                            <td>

                                                @if($reporte->estado == 'Pendiente')

                                                    <span class="badge bg-danger">
                                                        Pendiente
                                                    </span>

                                                @elseif($reporte->estado == 'En Proceso')

                                                    <span class="badge bg-warning text-dark">
                                                        En Proceso
                                                    </span>

                                                @elseif(
                                                        $reporte->estado == 'Solucionado' ||
                                                        $reporte->estado == 'Resuelto'
                                                    )

                                                    <span class="badge bg-success">
                                                        Solucionado
                                                    </span>

                                                @else

                                                    <span class="badge bg-secondary">
                                                        {{ $reporte->estado }}
                                                    </span>

                                                @endif

                                                @if(session('rol') == 'Administrador')
                                                    <form method="POST"
                                                        action="{{ route('reportes.estado.individual', ['id' => $reporte->idReporte]) }}"
                                                        class="mt-2 mb-0" style="min-width:155px;"
                                                        aria-label="Cambiar estado del reporte {{ $reporte->idReporte }}">
                                                        @csrf
                                                        <select name="estado" class="form-select form-select-sm"
                                                            style="width: 135px;" required
                                                            aria-label="Nuevo estado del reporte {{ $reporte->idReporte }}">
                                                            <option value="Pendiente" {{ $reporte->estado === 'Pendiente' ? 'selected' : '' }}>Pendiente</option>
                                                            <option value="En Proceso" {{ $reporte->estado === 'En Proceso' ? 'selected' : '' }}>En Proceso</option>
                                                        </select>
                                                        <div class="d-flex align-items-center gap-1 mt-2" style="white-space:nowrap;">
                                                        <button type="submit" class="btn btn-outline-primary btn-sm"
                                                            title="Guardar nuevo estado del reporte"
                                                            aria-label="Guardar estado del reporte {{ $reporte->idReporte }}">
                                                            <i class="fa fa-save" aria-hidden="true"></i>
                                                        </button>
                                                    @if(!$grupoReportes['historial'])
                                                        <a href="{{ route('soluciones.preparar', ['id' => $reporte->idReporte, 'tipo' => 'individual']) }}"
                                                           class="btn btn-outline-success btn-sm">
                                                            <i class="fa-solid fa-camera me-1"></i> Registrar solución
                                                        </a>
                                                    @endif
                                                        </div>
                                                    </form>
                                                @endif

                                            </td>

                                            {{-- FOTO --}}
                                            <td>

                                                @if($reporte->imagen)

                                                    <img src="{{ asset('storage/' . $reporte->imagen) }}" alt="Foto del reporte"
                                                        width="80" height="60" style="object-fit: cover; border-radius: 8px;">

                                                @else

                                                    <span class="text-muted">
                                                        Sin foto
                                                    </span>

                                                @endif

                                            </td>

                                            {{-- USUARIO --}}
                                            <td>
                                                {{ $reporte->usuario }}
                                            </td>

                                            {{-- ACCIONES GENERALES --}}
                                            <td>

                                                <a href="{{ route('reportes.ver', ['id' => $reporte->idReporte]) }}"
                                                    class="btn btn-outline-primary btn-sm text-nowrap" title="Ver detalles del reporte"
                                                    aria-label="Ver detalles del reporte {{ $reporte->idReporte }}">
                                                    <i class="fa-solid fa-eye me-1" aria-hidden="true"></i> Detalle
                                                </a>



                                            </td>

                                        </tr>

                                    @empty

                                        <tr>

                                            <td colspan="6" class="text-center text-muted py-4">
                                                {{ $grupoReportes['historial'] ? 'Todavía no hay reportes solucionados.' : ($filtrosActivos ? 'No se encontraron reportes con estos filtros.' : 'No hay reportes pendientes ni en proceso.') }}
                                            </td>

                                        </tr>

                                    @endforelse

                                </tbody>

                            </table>

                        </div>

                    </div>

                </div>

                @endforeach

                @if(session('rol') == 'Administrador')
                    </section>
                @endif

            </div>

            @include('plantillas.pie')

            {{--
            VENTANAS DE USUARIOS

            Se crean FUERA de las tablas responsive.
            Así no se recortan los nombres.

            Solo aparecen para los administradores.
            --}}
            @if(session('rol') == 'Administrador')

                @foreach($secciones as $seccion)

                    @foreach($seccion['casos'] as $caso)

                        <div class="modal fade" id="usuariosCaso{{ $caso['idReporte'] }}" tabindex="-1" aria-hidden="true">

                            <div class="modal-dialog modal-dialog-centered">

                                <div class="modal-content">

                                    <div class="modal-header">

                                        <h5 class="modal-title">

                                            <i class="fa fa-users me-2"></i>

                                            Usuarios del caso

                                        </h5>

                                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                            aria-label="Cerrar"></button>

                                    </div>

                                    <div class="modal-body">

                                        <p class="text-muted mb-3">

                                            <strong>
                                                {{ $caso['titulo'] }}
                                            </strong>

                                            <span class="d-block mt-1">

                                                {{ $caso['cantidadVecinos'] }}
                                                vecinos diferentes

                                            </span>

                                        </p>

                                        <div style="max-height: 300px; overflow-y: auto;">

                                            <ul class="list-group">

                                                @foreach($caso['usuarios'] as $usuario)

                                                    <li class="list-group-item d-flex align-items-center">

                                                        <i class="fa fa-user text-secondary me-3"></i>

                                                        <span>
                                                            {{ $usuario }}
                                                        </span>

                                                    </li>

                                                @endforeach

                                            </ul>

                                        </div>
                                        <hr>
                                        <h6>Reportes originales vinculados</h6>
                                        <div class="d-flex flex-wrap gap-2">
                                            @foreach($caso['idsReportes'] as $idIntegrante)
                                                <a class="btn btn-outline-primary btn-sm"
                                                   href="{{ route('reportes.ver', ['id' => $idIntegrante]) }}">
                                                    Ver reporte #{{ $idIntegrante }}
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="modal-footer">

                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                            Cerrar
                                        </button>

                                    </div>

                                </div>

                            </div>

                        </div>

                    @endforeach

                @endforeach

            @endif

        </div>

    </div>

    @include('plantillas.scripts')

    <script>
        // Confirmación antes de cambiar el estado
        // de todos los reportes de un grupo.

        document.addEventListener(
            'DOMContentLoaded',
            function () {
                const botonesVista = document.querySelectorAll('.cm-vista-reporte');
                const vistaColectivos = document.getElementById('cmVistaColectivos');
                const vistaIndividuales = document.getElementById('cmVistaIndividuales');
                function seleccionarVista(vista) {
                    if (!vistaColectivos || !vistaIndividuales) return;
                    vistaColectivos.hidden = vista !== 'colectivos';
                    vistaIndividuales.hidden = vista !== 'individuales';
                    botonesVista.forEach(function(boton) {
                        const seleccionado = boton.dataset.cmVista === vista;
                        boton.classList.toggle('btn-primary', seleccionado);
                        boton.classList.toggle('btn-outline-primary', !seleccionado);
                        boton.setAttribute('aria-pressed', seleccionado ? 'true' : 'false');
                    });
                }
                botonesVista.forEach(function(boton) {
                    boton.addEventListener('click', function() {
                        seleccionarVista(boton.dataset.cmVista);
                        if (history.replaceState) history.replaceState(null, '', '#'+boton.dataset.cmVista);
                    });
                });
                if (botonesVista.length) {
                    seleccionarVista(location.hash === '#individuales' || location.hash === '#reportes-individuales'
                        ? 'individuales' : ({{ $cmTotalColectivos ?? 0 }} ? 'colectivos' : 'individuales'));
                }

                const formularios = document.querySelectorAll(
                    '.form-estado-grupo'
                );

                formularios.forEach(function (formulario) {

                    formulario.addEventListener(
                        'submit',
                        function (evento) {

                            const selector = formulario.querySelector(
                                'select[name="estado"]'
                            );

                            if (!selector || !selector.value) {
                                evento.preventDefault();
                                return;
                            }

                            const cantidad = formulario.getAttribute(
                                'data-reportes'
                            );

                            const estado = selector.value;

                            const mensaje =
                                '¿Deseas cambiar a "' +
                                estado +
                                '" los ' +
                                cantidad +
                                ' reportes de este caso?';

                            if (!window.confirm(mensaje)) {
                                evento.preventDefault();
                            }

                        }
                    );

                });

            }
        );
    </script>

</body>

</html>