<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pais;
use Illuminate\Http\Request;

class PaisController extends Controller
{
    public function index(Request $request)
    {
        $query = Pais::query();

        if ($request->buscar) {
            $query->where('nombre', 'like', "%{$request->buscar}%")
                  ->orWhere('codigo_iso2', 'like', "%{$request->buscar}%")
                  ->orWhere('codigo_iso3', 'like', "%{$request->buscar}%");
        }

        if ($request->has('activo')) {
            $query->where('activo', $request->activo);
        }

        if ($request->continente) {
            $query->where('continente', $request->continente);
        }

        return $query->paginate($request->per_page ?? 10);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'codigo_iso2' => 'required|string|size:2|unique:pais',
            'codigo_iso3' => 'required|string|size:3|unique:pais',
            'codigo_telefonico' => 'nullable|string|max:10',
            'moneda_principal' => 'nullable|string|max:10',
            'idioma_principal' => 'nullable|string|max:50',
            'continente' => 'nullable|string|max:50',
            'latitud' => 'nullable|numeric',
            'longitud' => 'nullable|numeric',
            'zona_horaria' => 'nullable|string|max:50',
            'formato_fecha' => 'nullable|string|max:20',
            'formato_moneda' => 'nullable|string|max:20',
            'impuesto_predeterminado' => 'nullable|numeric|min:0|max:100',
            'separador_miles' => 'nullable|string|max:1',
            'separador_decimales' => 'nullable|string|max:1',
            'decimales_moneda' => 'nullable|integer|min:0|max:4',
            'activo' => 'boolean',
        ]);

        $pais = Pais::create($validated);

        return response()->json($pais, 201);
    }

    public function show(Pais $pais)
    {
        return response()->json($pais);
    }

    public function update(Request $request, Pais $pais)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'codigo_iso2' => 'required|string|size:2|unique:pais,codigo_iso2,' . $pais->id,
            'codigo_iso3' => 'required|string|size:3|unique:pais,codigo_iso3,' . $pais->id,
            'codigo_telefonico' => 'nullable|string|max:10',
            'moneda_principal' => 'nullable|string|max:10',
            'idioma_principal' => 'nullable|string|max:50',
            'continente' => 'nullable|string|max:50',
            'latitud' => 'nullable|numeric',
            'longitud' => 'nullable|numeric',
            'zona_horaria' => 'nullable|string|max:50',
            'formato_fecha' => 'nullable|string|max:20',
            'formato_moneda' => 'nullable|string|max:20',
            'impuesto_predeterminado' => 'nullable|numeric|min:0|max:100',
            'separador_miles' => 'nullable|string|max:1',
            'separador_decimales' => 'nullable|string|max:1',
            'decimales_moneda' => 'nullable|integer|min:0|max:4',
            'activo' => 'boolean',
        ]);

        $pais->update($validated);

        return response()->json($pais);
    }

    public function destroy(Pais $pais)
    {
        $pais->delete();

        return response()->json(['message' => 'País eliminado exitosamente']);
    }

    public function stats()
    {
        $total = Pais::count();
        $activos = Pais::where('activo', true)->count();

        return response()->json([
            'total' => $total,
            'activos' => $activos,
            'inactivos' => $total - $activos,
            'por_continente' => Pais::whereNotNull('continente')
                ->selectRaw('continente, count(*) as total')
                ->groupBy('continente')
                ->pluck('total', 'continente'),
        ]);
    }

    public function activos()
    {
        return response()->json(Pais::where('activo', true)->get());
    }

    public function toggleActivo(Pais $pais)
    {
        $pais->update(['activo' => !$pais->activo]);

        return response()->json($pais);
    }
}
