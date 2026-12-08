<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

/**
 * Fase 1: consultas de solo lectura para dos apartados independientes.
 * No modifica reportes, documentos, API ni esquema de base de datos.
 */
class ModulosSeguimientoController extends Controller
{
    private function soloAdministrador()
    {
        if (!Session::has('idUsuario')) {
            return redirect('/login');
        }
        if (Session::get('rol') !== 'Administrador') {
            abort(403, 'Este apartado es exclusivo de administración.');
        }
        return null;
    }

    private function listado(Request $request, bool $solucionados)
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:100'],
            'categoria' => ['nullable', 'integer', 'exists:categorias,idCategoria'],
        ]);

        $query = DB::table('reportes as r')
            ->join('categorias as c', 'c.idCategoria', '=', 'r.idCategoria')
            ->join('usuarios as u', 'u.idUsuario', '=', 'r.idUsuario')
            ->select(
                'r.idReporte', 'r.titulo', 'r.descripcion', 'r.estado',
                'r.imagen', 'r.direccion', 'r.ubicacion', 'r.fechaCreacion',
                'r.idCategoria', 'c.nombre as categoria',
                'u.nombre as usuario', 'u.apellido as apellido'
            );

        if ($solucionados) {
            $query->whereRaw("LOWER(TRIM(r.estado)) IN ('solucionado', 'resuelto')");
        } else {
            // Cartas sirve también para seguimientos de un caso ya solucionado.
            // Seleccionar un reporte no cambia su estado.
        }

        if (isset($filtros['categoria'])) {
            $query->where('r.idCategoria', $filtros['categoria']);
        }
        if (!empty($filtros['buscar'])) {
            $buscar = mb_strtolower(trim($filtros['buscar']));
            $query->where(function ($q) use ($buscar) {
                $q->whereRaw('LOWER(r.titulo) LIKE ?', ['%'.$buscar.'%'])
                  ->orWhereRaw('LOWER(u.nombre) LIKE ?', ['%'.$buscar.'%'])
                  ->orWhere('r.idReporte', 'like', '%'.$buscar.'%');
            });
        }

        return [
            'registros' => $query->orderByDesc('r.idReporte')->limit(250)->get(),
            'categorias' => DB::table('categorias')->orderBy('nombre')->get(['idCategoria', 'nombre']),
            'filtros' => $filtros,
        ];
    }

    /**
     * Casos activos: coincidencias actuales de Reportes.
     * Casos cerrados: miembros persistidos por el cierre documentado.
     * Así una carta posterior al cierre sigue abarcando a todos.
     */
    private function gruposParaCartas(): array
    {
        $grupos = app(ReportesController::class)->casosColectivosActivos();
        foreach ($grupos as &$grupo) {
            $grupo['estadoCaso'] = 'Activo';
        }
        unset($grupo);

        $soluciones = DB::table('soluciones_documentadas as s')
            ->join('reportes as r', 'r.idReporte', '=', 's.reporte_representativo')
            ->join('categorias as c', 'c.idCategoria', '=', 'r.idCategoria')
            ->select('s.id as idSolucion', 's.reporte_representativo', 's.reportes_ids',
                'r.titulo', 'r.direccion', 'c.nombre as categoria')
            ->get();

        foreach ($soluciones as $solucion) {
            $ids = array_values(array_unique(array_map('intval',
                json_decode($solucion->reportes_ids, true) ?: []
            )));
            if (count($ids) < 2) continue;
            $participantes = DB::table('reportes as r')
                ->join('usuarios as u', 'u.idUsuario', '=', 'r.idUsuario')
                ->whereIn('r.idReporte', $ids)
                ->select('u.idUsuario', 'u.nombre')
                ->get()->unique('idUsuario');
            $grupos[] = [
                'idReporte' => (int)$solucion->reporte_representativo,
                'titulo' => $solucion->titulo,
                'categoria' => $solucion->categoria,
                'direccion' => $solucion->direccion,
                'cantidadVecinos' => $participantes->count(),
                'cantidadReportes' => count($ids),
                'usuarios' => $participantes->pluck('nombre')->all(),
                'idsReportes' => $ids,
                'estadoCaso' => 'Solucionado',
            ];
        }
        return $grupos;
    }

    public function cartas(Request $request)
    {
        if ($respuesta = $this->soloAdministrador()) return $respuesta;

        $data = $this->listado($request, false);
        $data['documentos'] = DB::table('cartas_documentos')
            ->select('id','codigo','estado','asunto','reportes_json','creado_por','created_at','updated_at','emitida_en')
            ->orderByDesc('updated_at')->limit(200)->get();

        // Grupos auténticos del módulo Reportes; no se generan agrupaciones
        // alternativas ni se modifican los reportes originales.
        $todosGrupos = $this->gruposParaCartas();
        $idsAgrupados = [];
        foreach ($todosGrupos as $grupo) {
            foreach ($grupo['idsReportes'] as $idMiembro) {
                $idsAgrupados[(int)$idMiembro] = true;
            }
        }
        $visibles = $data['registros']->pluck('idReporte')->map(fn($id)=>(int)$id)->all();
        $data['gruposCartas'] = collect($todosGrupos)->filter(function($grupo) use ($data,$visibles) {
            if (!empty($data['filtros']['categoria'])) {
                $reporte = DB::table('reportes')->where('idReporte', $grupo['idReporte'])->first();
                if (!$reporte || (int)$reporte->idCategoria !== (int)$data['filtros']['categoria']) return false;
            }
            return empty($data['filtros']['buscar'])
                || count(array_intersect($grupo['idsReportes'], $visibles)) > 0;
        })->values();
        $data['registrosIndividuales'] = $data['registros']
            ->reject(fn($r)=>isset($idsAgrupados[(int)$r->idReporte]))->values();
        return view('seguimiento.cartas', $data);
    }

    public function prepararCartaColectiva(int $id)
    {
        if ($respuesta = $this->soloAdministrador()) return $respuesta;
        $grupo = collect($this->gruposParaCartas())
            ->first(fn($g) => (int)$g['idReporte'] === $id);
        if (!$grupo) return redirect()->route('cartas.index')
            ->withErrors(['grupo'=>'El caso colectivo cambió. Actualiza la lista e inténtalo nuevamente.']);
        // El editor de cartas actual acepta hasta 30 reportes.
        if (count($grupo['idsReportes']) > 30) {
            return redirect()->route('cartas.index')
                ->withErrors(['grupo'=>'Este caso tiene más de 30 reportes. No se emitirá una carta incompleta.']);
        }
        return redirect()->route('documentos.preparar', ['reportes'=>$grupo['idsReportes']]);
    }

    public function solucionados(Request $request)
    {
        if ($respuesta = $this->soloAdministrador()) return $respuesta;

        $data = $this->listado($request, true);
        $ids = $data['registros']->pluck('idReporte')->map(fn ($id) => (int)$id)->all();
        // Una solución colectiva puede aparecer junto a varios reportes originales.
        // Cada fila conserva su referencia a un mismo expediente.
        $data['solucionesPorReporte'] = [];
        $data['cartasPorReporte'] = [];
        $documentosEmitidos = DB::table('cartas_documentos')
            ->where('estado', 'Emitida')
            ->select('id', 'codigo', 'asunto', 'reportes_json', 'emitida_en')
            ->orderByDesc('emitida_en')->limit(500)->get();
        foreach ($documentosEmitidos as $carta) {
            foreach ((json_decode($carta->reportes_json, true) ?: []) as $idCarta) {
                $data['cartasPorReporte'][(int)$idCarta][] = $carta;
            }
        }
        if ($ids) {
            $vinculos = DB::table('solucion_reporte as sr')
                ->join('soluciones_documentadas as s', 's.id', '=', 'sr.solucion_id')
                ->whereIn('sr.reporte_id', $ids)
                ->select('sr.reporte_id', 's.id', 's.reportes_ids',
                    's.explicacion', 's.responsable', 's.foto_despues',
                    's.anexos', 's.registrado_por', 's.created_at')
                ->get();
            foreach ($vinculos as $vinculo) {
                $data['solucionesPorReporte'][(int)$vinculo->reporte_id] = $vinculo;
            }
        }
        // Un caso colectivo tiene un único expediente de solución, aunque
        // varios reportes originales conserven sus propias filas en MySQL.
        $vistos = [];
        $data['registros'] = $data['registros']->filter(function ($reporte) use (&$vistos, $data) {
            $solucion = $data['solucionesPorReporte'][(int)$reporte->idReporte] ?? null;
            if (!$solucion) return true; // Casos históricos sin expediente.
            if (isset($vistos[$solucion->id])) return false;
            $vistos[$solucion->id] = true;
            return true;
        })->values();
        return view('seguimiento.solucionados', $data);
    }

    // Herramienta temporal de corrección documental: no cambia estados ni reportes originales.
    public function editarSolucionTemporal(Request $request, int $id)
    {
        if ($respuesta = $this->soloAdministrador()) return $respuesta;
        $datos = $request->validate([
            'explicacion' => ['required','string','min:15','max:10000'],
            'responsable' => ['nullable','string','max:180'],
            'foto_despues' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:6144'],
        ]);
        $rutaNueva = null;
        try {
            DB::transaction(function () use ($request, $datos, $id, &$rutaNueva) {
                $reporte = DB::table('reportes')->where('idReporte', $id)->lockForUpdate()->first();
                abort_unless($reporte && in_array(strtolower(trim($reporte->estado)), ['solucionado','resuelto'], true), 404);
                $vinculo = DB::table('solucion_reporte')->where('reporte_id', $id)->first();
                $solucion = $vinculo ? DB::table('soluciones_documentadas')->where('id', $vinculo->solucion_id)->lockForUpdate()->first() : null;
                abort_if($vinculo && !$solucion, 409);
                if (!$solucion && !$request->hasFile('foto_despues')) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['foto_despues'=>'Adjunta una fotografía real de la solución para documentar este reporte.']);
                }
                $cambios = [
                    'explicacion' => trim($datos['explicacion']),
                    'responsable' => isset($datos['responsable']) ? trim($datos['responsable']) : null,
                ];
                if ($request->hasFile('foto_despues')) {
                    $rutaNueva = $request->file('foto_despues')->store('soluciones', 'public');
                    if (!$rutaNueva) throw new \RuntimeException('No se pudo guardar la imagen.');
                    $cambios['foto_despues'] = $rutaNueva;
                }
                if ($solucion) {
                    DB::table('soluciones_documentadas')->where('id', $solucion->id)->update($cambios);
                } else {
                    $idSolucion = DB::table('soluciones_documentadas')->insertGetId($cambios + [
                        'reporte_representativo' => $id,
                        'reportes_ids' => json_encode([$id]),
                        'anexos' => json_encode([]),
                        'registrado_por' => (int)Session::get('idUsuario'),
                        'created_at' => now(),
                    ]);
                    DB::table('solucion_reporte')->insert(['solucion_id'=>$idSolucion,'reporte_id'=>$id]);
                }
            });
        } catch (\Throwable $e) {
            if ($rutaNueva) \Illuminate\Support\Facades\Storage::disk('public')->delete($rutaNueva);
            throw $e;
        }
        return redirect()->route('solucionados.index')->with('success','Documentación de la solución actualizada correctamente.');
    }

    // Herramienta temporal: elimina únicamente el reporte seleccionado.
    public function borrarSolucionadoTemporal(Request $request, int $id)
    {
        if ($respuesta = $this->soloAdministrador()) return $respuesta;
        $request->validate(['confirmar' => ['required','accepted']]);
        try {
            DB::transaction(function () use ($id) {
                $reporte = DB::table('reportes')->where('idReporte', $id)->lockForUpdate()->first();
                abort_unless($reporte && in_array(strtolower(trim($reporte->estado)), ['solucionado','resuelto'], true), 404);
                foreach (DB::table('cartas_documentos')->select('reportes_json')->cursor() as $carta) {
                    $ids = json_decode($carta->reportes_json, true);
                    if (!is_array($ids) || in_array($id, array_map('intval', $ids), true)) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['borrar'=>'No se puede eliminar este reporte: hay una carta relacionada o datos de cartas que requieren revisión.']);
                    }
                }
                $vinculo = DB::table('solucion_reporte')->where('reporte_id', $id)->first();
                if ($vinculo) {
                    $solucion = DB::table('soluciones_documentadas')->where('id', $vinculo->solucion_id)->lockForUpdate()->first();
                    abort_unless($solucion, 409);
                    $miembros = DB::table('solucion_reporte')->where('solucion_id', $solucion->id)->pluck('reporte_id')->map(fn($rid)=>(int)$rid)->all();
                    $declarados = json_decode($solucion->reportes_ids, true);
                    abort_unless(is_array($declarados) && !array_diff($miembros, array_map('intval',$declarados)) && !array_diff(array_map('intval',$declarados),$miembros), 409);
                    $restantes = array_values(array_filter($miembros, fn($rid)=>$rid !== $id));
                    DB::table('solucion_reporte')->where('solucion_id', $solucion->id)->where('reporte_id', $id)->delete();
                    if ($restantes) {
                        DB::table('soluciones_documentadas')->where('id', $solucion->id)->update([
                            'reportes_ids'=>json_encode($restantes),
                            'reporte_representativo'=>in_array((int)$solucion->reporte_representativo,$restantes,true) ? $solucion->reporte_representativo : $restantes[0],
                        ]);
                    } else {
                        DB::table('soluciones_documentadas')->where('id', $solucion->id)->delete();
                    }
                }
                DB::table('notificaciones')->where('idReporte', $id)->delete();
                DB::table('reportes')->where('idReporte', $id)->delete();
            });
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect()->route('solucionados.index')->withErrors(['borrar'=>'No se pudo eliminar el reporte debido a datos relacionados. No se aplicaron cambios.']);
        }
        return redirect()->route('solucionados.index')->with('success', 'Reporte #'.$id.' eliminado correctamente.');
    }
}
