<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use Illuminate\Http\Request;

class EmpresaController extends Controller
{
    public function index(Request $request)
    {
        $query = Empresa::with('pais:id,nombre,codigo_iso2,latitud,longitud');

        if ($request->buscar) {
            $query->where(function ($q) use ($request) {
                $q->where('razon_social', 'like', "%{$request->buscar}%")
                  ->orWhere('documento', 'like', "%{$request->buscar}%")
                  ->orWhere('correo', 'like', "%{$request->buscar}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->pais_id) {
            $query->where('pais_id', $request->pais_id);
        }

        return $query->paginate($request->per_page ?? 10);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'razon_social' => 'required|string|max:255',
            'documento' => 'required|string|max:50|unique:empresa',
            'telefono' => 'nullable|string|max:20',
            'correo' => 'nullable|email|max:255',
            'status' => 'boolean',
            'pais_id' => 'nullable|exists:pais,id',
            'direccion' => 'nullable|string',
            'longitud' => 'nullable|numeric',
            'latitud' => 'nullable|numeric',
        ]);

        $empresa = Empresa::create($validated);

        return response()->json($empresa, 201);
    }

    public function show(Empresa $empresa)
    {
        $empresa->load('pais');

        return response()->json($empresa);
    }

    public function update(Request $request, Empresa $empresa)
    {
        $validated = $request->validate([
            'razon_social' => 'required|string|max:255',
            'documento' => 'required|string|max:50|unique:empresa,documento,' . $empresa->id,
            'telefono' => 'nullable|string|max:20',
            'correo' => 'nullable|email|max:255',
            'status' => 'boolean',
            'pais_id' => 'nullable|exists:pais,id',
            'direccion' => 'nullable|string',
            'longitud' => 'nullable|numeric',
            'latitud' => 'nullable|numeric',
        ]);

        $empresa->update($validated);

        return response()->json($empresa);
    }

    public function destroy(Empresa $empresa)
    {
        $empresa->delete();

        return response()->json(['message' => 'Empresa eliminada exitosamente']);
    }

    public function stats()
    {
        $total = Empresa::count();
        $activos = Empresa::where('status', true)->count();

        return response()->json([
            'total' => $total,
            'activos' => $activos,
            'inactivos' => $total - $activos,
            'por_pais' => Empresa::whereNotNull('pais_id')
                ->join('pais', 'empresa.pais_id', '=', 'pais.id')
                ->selectRaw('pais.nombre as pais, count(*) as total')
                ->groupBy('pais.nombre')
                ->pluck('total', 'pais'),
        ]);
    }

    public function activas()
    {
        return Empresa::where('status', true)
            ->select('id', 'razon_social')
            ->orderBy('razon_social')
            ->get();
    }

    public function toggleStatus(Empresa $empresa)
    {
        $empresa->update(['status' => !$empresa->status]);

        return response()->json($empresa);
    }
}
