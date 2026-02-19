<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with(['empresa:id,razon_social', 'sucursal:id,nombre', 'roles:id,name']);

        if ($request->buscar) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->buscar}%")
                  ->orWhere('email', 'like', "%{$request->buscar}%")
                  ->orWhere('username', 'like', "%{$request->buscar}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->empresa_id) {
            $query->where('empresa_id', $request->empresa_id);
        }

        if ($request->sucursal_id) {
            $query->where('sucursal_id', $request->sucursal_id);
        }

        return $query->paginate($request->per_page ?? 10);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|email|max:255|unique:users',
            'phone' => 'nullable|string|max:20',
            'empresa_id' => 'nullable|exists:empresa,id',
            'sucursal_id' => 'nullable|exists:sucursal,id',
            'status' => 'boolean',
            'roles' => 'nullable|array',
        ]);

        // Generar contraseña aleatoria
        $password = Str::random(10);
        $validated['password'] = Hash::make($password);

        $user = User::create($validated);

        // Asignar roles
        if (!empty($validated['roles'])) {
            $user->syncRoles($validated['roles']);
        }

        // Enviar credenciales por WhatsApp
        if ($user->phone) {
            $this->sendCredentialsViaWhatsApp($user, $password);
        }

        return response()->json([
            'user' => $user->load(['empresa', 'sucursal', 'roles']),
            'password' => $password, // Solo para mostrar en la respuesta
        ], 201);
    }

    public function show(User $user)
    {
        $user->load(['empresa', 'sucursal', 'roles']);

        return response()->json($user);
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users,username,' . $user->id,
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'nullable|string|max:20',
            'empresa_id' => 'nullable|exists:empresa,id',
            'sucursal_id' => 'nullable|exists:sucursal,id',
            'status' => 'boolean',
            'roles' => 'nullable|array',
        ]);

        $user->update($validated);

        // Actualizar roles
        if (isset($validated['roles'])) {
            $user->syncRoles($validated['roles']);
        }

        return response()->json($user->load(['empresa', 'sucursal', 'roles']));
    }

    public function destroy(User $user)
    {
        $user->delete();

        return response()->json(['message' => 'Usuario eliminado exitosamente']);
    }

    public function stats()
    {
        $total = User::count();
        $activos = User::where('status', true)->count();

        return response()->json([
            'total' => $total,
            'activos' => $activos,
            'inactivos' => $total - $activos,
            'por_empresa' => User::whereNotNull('empresa_id')
                ->join('empresa', 'users.empresa_id', '=', 'empresa.id')
                ->selectRaw('empresa.razon_social as empresa, count(*) as total')
                ->groupBy('empresa.razon_social')
                ->pluck('total', 'empresa'),
        ]);
    }

    public function toggleStatus(User $user)
    {
        $user->update(['status' => !$user->status]);

        return response()->json($user->load(['empresa', 'sucursal', 'roles']));
    }

    public function checkUsername(Request $request)
    {
        $username = $request->username;
        $userId = $request->user_id;

        $query = User::where('username', $username);
        
        if ($userId) {
            $query->where('id', '!=', $userId);
        }

        $exists = $query->exists();

        return response()->json(['available' => !$exists]);
    }

    public function generateUsername(Request $request)
    {
        $name = $request->name;
        
        if (empty($name)) {
            return response()->json(['username' => '']);
        }

        $username = $this->createUsername($name);

        return response()->json(['username' => $username]);
    }

    private function createUsername($name)
    {
        // Limpiar y separar el nombre
        $name = trim($name);
        $parts = preg_split('/\s+/', $name);

        if (count($parts) < 2) {
            // Si solo hay un nombre, usar las primeras letras
            $username = strtolower(substr($parts[0], 0, 8));
        } else {
            // Tomar primera letra del primer nombre + primer apellido
            $firstInitial = strtolower(substr($parts[0], 0, 1));
            $lastName = strtolower($parts[count($parts) - 1]);
            $username = $firstInitial . $lastName;
        }

        // Verificar si existe y agregar iniciales adicionales si es necesario
        $originalUsername = $username;
        $counter = 1;

        while (User::where('username', $username)->exists()) {
            if ($counter == 1 && count($parts) >= 3) {
                // Agregar inicial del segundo nombre
                $secondInitial = strtolower(substr($parts[1], 0, 1));
                $username = $parts[0][0] . $secondInitial . $parts[count($parts) - 1];
            } else {
                // Agregar número
                $username = $originalUsername . $counter;
            }
            $counter++;
        }

        return $username;
    }

    private function sendCredentialsViaWhatsApp($user, $password)
    {
        try {
            $message = "🔐 *Credenciales de Acceso*\n\n";
            $message .= "Hola *{$user->name}*,\n\n";
            $message .= "Tus credenciales de acceso son:\n\n";
            $message .= "📧 *Email:* {$user->email}\n";
            $message .= "👤 *Usuario:* {$user->username}\n";
            $message .= "🔑 *Contraseña:* {$password}\n\n";
            $message .= "Por favor, cambia tu contraseña después del primer inicio de sesión.\n\n";
            $message .= "Saludos! 👋";

            // Aquí integrarías con tu API de WhatsApp
            // Por ahora solo lo dejamos preparado
            
            // Ejemplo de integración:
            // Http::withHeaders([
            //     'X-API-Key' => config('whatsapp.api_key'),
            // ])->post(config('whatsapp.api_url') . '/api/whatsapp/send', [
            //     'to' => $user->phone,
            //     'message' => $message,
            // ]);

        } catch (\Exception $e) {
            \Log::error('Error sending WhatsApp credentials: ' . $e->getMessage());
        }
    }
}
