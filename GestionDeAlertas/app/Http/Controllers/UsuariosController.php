<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;

class UsuariosController extends Controller
{
    public function index()
    {
        return view('usuarios.usuarios');
    }

    // DEFENSA: Consulta las cuentas para que el administrador pueda revisar solicitudes y usuarios activos.
    public function mostrarUsuarios()
    {
        if (!Session::has('idUsuario')) {
            return redirect('/login');
        }

        if (Session::get('rol') != 'Administrador') {
            return redirect('/inicio');
        }

        // Mostrar primero los usuarios pendientes.
        $usuarios = DB::select("
            SELECT *
            FROM usuarios
            ORDER BY
                CASE
                    WHEN estado = 'Inactivo' THEN 0
                    ELSE 1
                END,
                idUsuario DESC
        ");

        return view(
            'usuarios.usuarios',
            compact('usuarios')
        );
    }

    // DEFENSA: Recupera los datos del usuario seleccionado para el formulario.
    public function editar($id)
    {
        if (!Session::has('idUsuario')) {
            return redirect('/login');
        }
        if (Session::get('rol') != 'Administrador') {
            return redirect('/inicio');
        }

        $usuario = DB::select("
            SELECT *
            FROM usuarios
            WHERE idUsuario = ?
        ", [$id]);

        if (count($usuario) === 0) {
            abort(404);
        }

        return view(
            'usuarios.editaru',
            compact('usuario')
        );
    }

    // DEFENSA: Valida los cambios, comprueba correo único y exige mayoría de edad al aprobar una cuenta pendiente.
    public function actualizar(Request $request, $id)
    {
        if (!Session::has('idUsuario')) {
            return redirect('/login');
        }
        if (Session::get('rol') !== 'Administrador') {
            return redirect('/inicio');
        }

        abort_unless(ctype_digit((string) $id) && (int) $id > 0, 404);
        abort_unless(DB::table('usuarios')->where('idUsuario', $id)->exists(), 404);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['nullable', 'string', 'max:150'],
            'fechaNacimiento' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'email' => ['required', 'email', 'max:100', Rule::unique('usuarios', 'email')->ignore((int) $id, 'idUsuario')],
            'telefono' => ['required', 'string', 'regex:/^\\+?[0-9]{7,15}$/', 'max:20'],
            'rol' => ['required', 'in:Administrador,Usuario'],
            'estado' => ['required', 'in:Activo,Inactivo'],
        ], [
            'email.unique' => 'Este correo electrónico ya pertenece a otro usuario.',
            'telefono.required' => 'El teléfono de contacto es obligatorio.',
            'telefono.regex' => 'El teléfono debe tener entre 7 y 15 dígitos; puede comenzar con +.',
        ]);

        $anterior = DB::table('usuarios')->where('idUsuario', $id)->first();
        if ($datos['estado'] === 'Activo' && $anterior->estado !== 'Activo'
            && !$this->cumpleEdadMinima($datos['fechaNacimiento'] ?? null)) {
            return back()->withInput()->withErrors(['fechaNacimiento' => 'El usuario debe tener al menos 18 años cumplidos para ser aprobado.']);
        }

        $actualizacion = [
            'nombre' => trim($datos['nombre']),
            'apellido' => isset($datos['apellido']) ? trim($datos['apellido']) : null,
            'fechaNacimiento' => $datos['fechaNacimiento'] ?? null,
            'email' => trim($datos['email']),
            'telefono' => trim($datos['telefono']),
            'rol' => $datos['rol'],
            'estado' => $datos['estado'],
        ];

        DB::table('usuarios')->where('idUsuario', $id)->update($actualizacion);

        return redirect('/usuarios')
            ->with('success', 'Usuario actualizado correctamente.');
    }

    // =====================================================
    // ACTIVAR USUARIO
    // =====================================================

    // DEFENSA: Aprueba una solicitud tras comprobar los permisos y la fecha de nacimiento.
    public function activar($id)
    {
        if (!Session::has('idUsuario')) {
            return redirect('/login');
        }

        if (Session::get('rol') != 'Administrador') {
            return redirect('/inicio');
        }

        abort_unless(ctype_digit((string) $id) && (int) $id > 0, 404);
        abort_unless(DB::table('usuarios')->where('idUsuario', $id)->exists(), 404);

        $usuario = DB::table('usuarios')->where('idUsuario', $id)->first();
        if ($usuario->estado !== 'Activo' && !$this->cumpleEdadMinima($usuario->fechaNacimiento)) {
            return redirect('/usuarios')->withErrors(['edad' => 'El usuario debe tener al menos 18 años cumplidos para ser aprobado.']);
        }

        DB::update("
            UPDATE usuarios
            SET estado = 'Activo'
            WHERE idUsuario = ?
        ", [$id]);

        return redirect('/usuarios')
            ->with(
                'success',
                'Usuario aprobado y activado correctamente.'
            );
    }

    // DEFENSA: Comprueba una fecha real y la compara con el límite de 18 años en Bolivia.
    private function cumpleEdadMinima($fecha): bool
    {
        if (!$fecha || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', (string)$fecha)) return false;
        [$y, $m, $d] = array_map('intval', explode('-', $fecha));
        return checkdate($m, $d, $y)
            && $fecha <= now('America/La_Paz')->subYearsNoOverflow(18)->toDateString();
    }

    // DEFENSA: Elimina una solicitud inactiva de vecino si no tiene reportes asociados.
    public function rechazar($id)
    {
        if (!Session::has('idUsuario')) return redirect('/login');
        if (Session::get('rol') !== 'Administrador') return redirect('/inicio');
        abort_unless(ctype_digit((string)$id) && (int)$id > 0, 404);
        try {
            $eliminado = DB::table('usuarios')->where('idUsuario', $id)
                ->where('rol', 'Usuario')->where('estado', 'Inactivo')
                ->whereNotExists(function ($q) {
                    $q->selectRaw('1')->from('reportes')->whereColumn('reportes.idUsuario', 'usuarios.idUsuario');
                })->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            return redirect('/usuarios')->withErrors(['rechazo'=>'No se pudo rechazar la solicitud porque tiene datos relacionados.']);
        }
        return $eliminado
            ? redirect('/usuarios')->with('success', 'Solicitud rechazada correctamente.')
            : redirect('/usuarios')->withErrors(['rechazo'=>'Solo se pueden rechazar solicitudes pendientes sin reportes asociados.']);
    }

    // DEFENSA: Elimina el usuario seleccionado mediante su identificador.
    public function eliminar($id)
    {
        if (!Session::has('idUsuario')) {
            return redirect('/login');
        }

        if (Session::get('rol') != 'Administrador') {
            return redirect('/inicio');
        }

        abort_unless(ctype_digit((string) $id) && (int) $id > 0, 404);
        abort_unless(DB::table('usuarios')->where('idUsuario', $id)->exists(), 404);

        DB::delete("
            DELETE FROM usuarios
            WHERE idUsuario = ?
        ", [$id]);

        return redirect('/usuarios')
            ->with(
                'success',
                'Usuario eliminado correctamente.'
            );
    }
}