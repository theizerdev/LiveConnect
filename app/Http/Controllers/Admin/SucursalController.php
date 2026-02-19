<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sucursal;
use Illuminate\Http\Request;

class SucursalController extends Controller
{
    public function index(Request $request)
    {
        $query = Sucursal::with('empresa:id,razon_social');

        if ($request->buscar) {
            $query->where(function ($q) use ($request) {
                $q->where('nombre', 'like', "%{$request->buscar}%")
                  ->orWhere('encargado', 'like', "%{$request->buscar}%")
                  ->orWhere('telefono', 'like', "%{$request->buscar}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->empresa_id) {
            $query->where('empresa_id', $request->empresa_id);
        }

        return $query->paginate($request->per_page ?? 10);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'empresa_id' => 'required|exists:empresa,id',
            'telefono' => 'nullable|string|max:20',
            'encargado' => 'nullable|string|max:255',
            'direccion' => 'nullable|string',
            'longitud' => 'nullable|numeric',
            'latitud' => 'nullable|numeric',
            'status' => 'boolean',
        ]);

        $sucursal = Sucursal::create($validated);

        return response()->json($sucursal->load('empresa'), 201);
    }

    public function show(Sucursal $sucursal)
    {
        $sucursal->load('empresa');

        return response()->json($sucursal);
    }

    public function update(Request $request, Sucursal $sucursal)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:255',
            'empresa_id' => 'required|exists:empresa,id',
            'telefono' => 'nullable|string|max:20',
            'encargado' => 'nullable|string|max:255',
            'direccion' => 'nullable|string',
            'longitud' => 'nullable|numeric',
            'latitud' => 'nullable|numeric',
            'status' => 'boolean',
        ]);

        $sucursal->update($validated);

        return response()->json($sucursal->load('empresa'));
    }

    public function destroy(Sucursal $sucursal)
    {
        $sucursal->delete();

        return response()->json(['message' => 'Sucursal eliminada exitosamente']);
    }

    public function stats()
    {
        $total = Sucursal::count();
        $activos = Sucursal::where('status', true)->count();

        return response()->json([
            'total' => $total,
            'activos' => $activos,
            'inactivos' => $total - $activos,
            'por_empresa' => Sucursal::join('empresa', 'sucursal.empresa_id', '=', 'empresa.id')
                ->selectRaw('empresa.razon_social as empresa, count(*) as total')
                ->groupBy('empresa.razon_social')
                ->pluck('total', 'empresa'),
        ]);
    }

    public function toggleStatus(Sucursal $sucursal)
    {
        $sucursal->update(['status' => !$sucursal->status]);

        return response()->json($sucursal->load('empresa'));
    }
}
