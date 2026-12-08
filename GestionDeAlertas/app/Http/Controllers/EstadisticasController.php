<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class EstadisticasController extends Controller
{

    // DEFENSA: Reutiliza los datos filtrados del panel para generar el PDF estadístico.
    public function exportarPdf(Request $request)
    {
        // Reutilizar exactamente las consultas y validaciones del panel,
        // incluidos los filtros y las restricciones de acceso.
        $resultado = $this->index($request);

        if (!$resultado instanceof \Illuminate\View\View) {
            return $resultado;
        }

        $datos = $resultado->getData();
        $datos['fechaGeneracion'] = Carbon::now()->format('d/m/Y H:i');

        return Pdf::loadView('estadisticas.pdf', $datos)
            ->setPaper('a4', 'portrait')
            ->stream('Estadisticas_ComuniMap_' . ($datos['periodo'] ?? 'mes') . '_' . Carbon::now()->format('Y-m-d') . '.pdf');
    }

    // DEFENSA: Calcula indicadores, totales y distribuciones a partir de reportes y filtros del administrador.
    public function index(Request $request)
    {
        if (!Session::has('idUsuario')) {
            return redirect('/login');
        }

        if (Session::get('rol') !== 'Administrador') {
            return redirect('/inicio');
        }

        $filtros = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'categoria' => ['nullable', 'integer', 'min:1'],
            'estado' => ['nullable', 'in:Pendiente,En Proceso,Solucionado'],
            'periodo' => ['nullable', 'in:semana,mes,anio,personalizado'],
            'referencia' => ['nullable', 'date_format:Y-m-d'],
        ]);

        // Una fecha de referencia permite consultar semanas, meses y años anteriores.
        // Los rangos personalizados siguen disponibles para el administrador.
        $periodo = $filtros['periodo'] ?? 'mes';
        $referencia = $filtros['referencia'] ?? Carbon::today()->toDateString();
        $fechaReferencia = Carbon::createFromFormat('!Y-m-d', $referencia);
        if ($periodo === 'semana') {
            $desde = $fechaReferencia->copy()->startOfWeek(Carbon::MONDAY)->toDateString();
            $hasta = $fechaReferencia->copy()->endOfWeek(Carbon::SUNDAY)->toDateString();
            $tituloPeriodo = 'Semana del '.Carbon::parse($desde)->format('d/m/Y').' al '.Carbon::parse($hasta)->format('d/m/Y');
        } elseif ($periodo === 'mes') {
            $desde = $fechaReferencia->copy()->startOfMonth()->toDateString();
            $hasta = $fechaReferencia->copy()->endOfMonth()->toDateString();
            $tituloPeriodo = 'Mes de '.$fechaReferencia->copy()->locale('es')->translatedFormat('F Y');
        } elseif ($periodo === 'anio') {
            $desde = $fechaReferencia->copy()->startOfYear()->toDateString();
            $hasta = $fechaReferencia->copy()->endOfYear()->toDateString();
            $tituloPeriodo = 'Año '.$fechaReferencia->format('Y');
        } else {
            $desde = $filtros['desde'] ?? null;
            $hasta = $filtros['hasta'] ?? null;
            $tituloPeriodo = 'Rango personalizado';
        }
        $categoriaSeleccionada = $filtros['categoria'] ?? null;
        $estadoSeleccionado = $filtros['estado'] ?? null;

        $categoriasDisponibles = DB::table('categorias')
            ->select('idCategoria', 'nombre')
            ->orderBy('nombre')
            ->get();

        $consulta = function () use ($desde, $hasta, $categoriaSeleccionada, $estadoSeleccionado) {
            return DB::table('reportes as r')
                ->when($desde, fn ($q) => $q->where('r.fechaCreacion', '>=', $desde . ' 00:00:00'))
                ->when($hasta, fn ($q) => $q->where('r.fechaCreacion', '<=', $hasta . ' 23:59:59'))
                ->when($categoriaSeleccionada, fn ($q) => $q->where('r.idCategoria', $categoriaSeleccionada))
                ->when($estadoSeleccionado, fn ($q) => $q->where('r.estado', $estadoSeleccionado));
        };

        $totalReportes = (clone $consulta())->count();
        $totalUsuarios = DB::table('usuarios')->count();

        $estados = (clone $consulta())
            ->select('r.estado', DB::raw('COUNT(*) as total'))
            ->groupBy('r.estado')
            ->pluck('total', 'estado');

        $pendientes = (int) ($estados['Pendiente'] ?? 0);
        $enProceso = (int) ($estados['En Proceso'] ?? 0);
        $solucionados = (int) ($estados['Solucionado'] ?? 0);
        $otrosEstados = max(0, $totalReportes - $pendientes - $enProceso - $solucionados);
        $porcentajeResolucion = $totalReportes ? round($solucionados * 100 / $totalReportes, 1) : 0;

        $categorias = DB::table('categorias as c')
            ->leftJoinSub(
                (clone $consulta())
                    ->select('r.idCategoria', DB::raw('COUNT(*) as total'))
                    ->groupBy('r.idCategoria'),
                'conteos',
                'conteos.idCategoria',
                '=',
                'c.idCategoria'
            )
            ->select('c.nombre as categoria', DB::raw('COALESCE(conteos.total, 0) as total'))
            ->when($categoriaSeleccionada, fn ($q) => $q->where('c.idCategoria', $categoriaSeleccionada))
            ->orderByDesc('total')
            ->orderBy('c.nombre')
            ->get();

        // Evolución coherente con el rango realmente elegido.
        // Semana y mes: días. Año: meses. Personalizado: días hasta 31,
        // y meses para rangos más amplios, evitando gráficos interminables.
        $evolucion = collect();
        $inicioGrafico = $desde ? Carbon::parse($desde)->startOfDay() : null;
        $finGrafico = $hasta ? Carbon::parse($hasta)->endOfDay() : null;
        if (!$inicioGrafico || !$finGrafico) {
            $primeraFecha = (clone $consulta())->min('r.fechaCreacion');
            $ultimaFecha = (clone $consulta())->max('r.fechaCreacion');
            $inicioGrafico = Carbon::parse($primeraFecha ?: Carbon::today()->toDateString())->startOfDay();
            $finGrafico = Carbon::parse($ultimaFecha ?: Carbon::today()->toDateString())->endOfDay();
        }
        if ($inicioGrafico->gt($finGrafico)) {
            $finGrafico = $inicioGrafico->copy()->endOfDay();
        }
        $porMes = $periodo === 'anio' || $inicioGrafico->diffInDays($finGrafico) > 31;
        $evolucionUnidad = $porMes ? 'mensual' : 'diaria';
        $conteosEvolucion = (clone $consulta())
            ->selectRaw($porMes
                ? "DATE_FORMAT(r.fechaCreacion, '%Y-%m') as periodo, COUNT(*) as total"
                : "DATE(r.fechaCreacion) as periodo, COUNT(*) as total")
            ->groupBy('periodo')->orderBy('periodo')->pluck('total','periodo');
        $cursor = $porMes ? $inicioGrafico->copy()->startOfMonth() : $inicioGrafico->copy()->startOfDay();
        $ultimo = $porMes ? $finGrafico->copy()->startOfMonth() : $finGrafico->copy()->startOfDay();
        // Rango personalizado excepcionalmente grande: condensar a 60 meses.
        if ($porMes && $cursor->diffInMonths($ultimo) > 59) {
            $cursor = $ultimo->copy()->subMonths(59);
            $tituloPeriodo .= ' (evolución: últimos 60 meses)';
        }
        for (; $cursor->lte($ultimo); $porMes ? $cursor->addMonth() : $cursor->addDay()) {
            $clave = $porMes ? $cursor->format('Y-m') : $cursor->toDateString();
            $evolucion->push([
                'periodo' => $porMes ? $cursor->format('m/Y') : $cursor->format('d/m'),
                'total' => (int)($conteosEvolucion[$clave] ?? 0),
            ]);
        }
        $ultimoReporte = (clone $consulta())->max('r.fechaCreacion');

        return view('estadisticas.estadisticas', [
            'totalUsuarios' => $totalUsuarios,
            'totalReportes' => $totalReportes,
            'pendientes' => $pendientes,
            'enProceso' => $enProceso,
            'solucionados' => $solucionados,
            'otrosEstados' => $otrosEstados,
            'porcentajeResolucion' => $porcentajeResolucion,
            'categorias' => $categorias,
            'categoriasDisponibles' => $categoriasDisponibles,
            'evolucion' => $evolucion,
            'ultimoReporte' => $ultimoReporte,
            'desde' => $desde,
            'hasta' => $hasta,
            'categoriaSeleccionada' => $categoriaSeleccionada,
            'estadoSeleccionado' => $estadoSeleccionado,
            'periodo' => $periodo,
            'referencia' => $referencia,
            'tituloPeriodo' => $tituloPeriodo,
            'evolucionUnidad' => $evolucionUnidad,
        ]);
    }
}
