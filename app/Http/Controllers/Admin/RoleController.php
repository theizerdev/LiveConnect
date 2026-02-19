<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $query = Role::withCount('permissions');

        if ($request->buscar) {
            $query->where('name', 'like', "%{$request->buscar}%");
        }

        return $query->paginate($request->per_page ?? 10);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
            'permissions' => 'nullable|array',
        ]);

        $role = Role::create(['name' => $validated['name'], 'guard_name' => 'web']);

        if (!empty($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        return response()->json($role->load('permissions'), 201);
    }

    public function show(Role $role)
    {
        return response()->json($role->load('permissions'));
    }

    public function update(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'nullable|array',
        ]);

        $role->update(['name' => $validated['name']]);

        if (isset($validated['permissions'])) {
            $role->syncPermissions($validated['permissions']);
        }

        return response()->json($role->load('permissions'));
    }

    public function destroy(Role $role)
    {
        // Prevenir eliminación de roles del sistema
        if (in_array($role->name, ['Super Administrador', 'Administrador'])) {
            return response()->json(['message' => 'No se puede eliminar este rol del sistema'], 403);
        }

        $role->delete();

        return response()->json(['message' => 'Rol eliminado exitosamente']);
    }

    public function stats()
    {
        $total = Role::count();

        return response()->json([
            'total' => $total,
            'con_permisos' => Role::has('permissions')->count(),
            'sin_permisos' => Role::doesntHave('permissions')->count(),
        ]);
    }

    public function getPermissionsStructure()
    {
        $sectorsMetadata = [
            'configuracion' => [
                'name' => 'Configuración',
                'description' => 'Gestión de empresas, usuarios, roles y configuraciones del sistema',
                'color' => 'primary',
            ],
            'monitoreo' => [
                'name' => 'Monitoreo',
                'description' => 'Supervisión de sesiones, actividad del sistema y respaldos',
                'color' => 'info',
            ],
            'comunicaciones' => [
                'name' => 'Comunicaciones',
                'description' => 'Gestión de canales de comunicación y mensajería',
                'color' => 'success',
            ],
        ];

        $permissions = Permission::all();
        $structure = [];

        foreach ($permissions as $permission) {
            $sector = $permission->sector ?? 'sin_sector';
            $module = $permission->module ?? 'sin_modulo';

            if (!isset($structure[$sector])) {
                $metadata = $sectorsMetadata[$sector] ?? [
                    'name' => ucfirst(str_replace('_', ' ', $sector)),
                    'description' => '',
                    'color' => 'secondary',
                ];
                
                $structure[$sector] = [
                    'name' => $metadata['name'],
                    'description' => $metadata['description'],
                    'color' => $metadata['color'],
                    'modules' => [],
                ];
            }

            if (!isset($structure[$sector]['modules'][$module])) {
                $structure[$sector]['modules'][$module] = [
                    'name' => ucfirst(str_replace('_', ' ', $module)),
                    'permissions' => [],
                ];
            }

            $structure[$sector]['modules'][$module]['permissions'][] = [
                'id' => $permission->id,
                'name' => $permission->name,
                'display_name' => $this->formatPermissionName($permission->name),
            ];
        }

        return response()->json($structure);
    }

    private function formatPermissionName($name)
    {
        // Convertir "access empresas" a "Acceder"
        $translations = [
            'access' => 'Acceder',
            'create' => 'Crear',
            'edit' => 'Editar',
            'delete' => 'Eliminar',
            'view' => 'Ver',
            'activate' => 'Activar',
            'deactivate' => 'Desactivar',
            'assign' => 'Asignar',
            'configure' => 'Configurar',
            'export' => 'Exportar',
            'manage' => 'Gestionar',
            'reset' => 'Resetear',
            'monitor' => 'Monitorear',
            'send' => 'Enviar',
            'schedule' => 'Programar',
            'download' => 'Descargar',
            'filter' => 'Filtrar',
        ];

        $parts = explode(' ', $name);
        $action = $parts[0] ?? '';

        return $translations[$action] ?? ucfirst($action);
    }
}
