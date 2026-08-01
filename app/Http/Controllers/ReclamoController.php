<?php

namespace App\Http\Controllers;

use App\Models\Reclamo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ReclamoController extends Controller
{
    public function store(Request $request)
    {
        // 1. Validar que el usuario llene todo correctamente
        $request->validate([
            'nombres' => 'required|string|max:255',
            'dni' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'celular' => 'required|string|max:20',
            'tipo' => 'required|in:reclamo,queja',
            'numero_pedido' => 'nullable|string|max:50',
            'fecha_pedido' => 'nullable|date',
            'monto_reclamo' => 'nullable|numeric|min:0',
            'detalle' => 'required|string|max:2000',
        ]);

        // 2. Generar un código único (Ej: REC-2026-A4F2)
        $codigo = 'REC-' . date('Y') . '-' . strtoupper(Str::random(4));

        // 3. Guardar en la Base de Datos
        Reclamo::create([
            'codigo_reclamo' => $codigo,
            'nombres' => $request->nombres,
            'dni' => $request->dni,
            'email' => $request->email,
            'celular' => $request->celular,
            'tipo' => $request->tipo,
            'numero_pedido' => $request->numero_pedido,
            'fecha_pedido' => $request->fecha_pedido,
            'monto_reclamo' => $request->monto_reclamo,
            'detalle' => $request->detalle,
        ]);

        // 4. Redirigir con mensaje de éxito
        return back()->with('success', 'Su ' . $request->tipo . ' ha sido registrado exitosamente. Su código de seguimiento es: ' . $codigo);
    }

    // Esta función trae todos los reclamos ordenados por el más reciente
    public function index(Request $request)
    {
        // "auth:admin" (ver routes/web.php) solo exige estar logueado en el
        // guard admin -- cualquier usuario de la tabla `users` puede tener
        // sesión ahí (ej. alguien que pasó el login de Filament pero no es
        // admin). Acá validamos explícitamente is_admin, mismo criterio que
        // User::canAccessPanel().
        abort_unless((bool) $request->user('admin')?->is_admin, 403);

        // Traemos todos los reclamos, del más nuevo al más viejo
        $reclamos = Reclamo::orderBy('created_at', 'desc')->get();

        return view('admin.reclamos', compact('reclamos'));
    }
}