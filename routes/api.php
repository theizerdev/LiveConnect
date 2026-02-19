<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Admin\PaisController;
use App\Http\Controllers\Admin\EmpresaController;
use App\Http\Controllers\Admin\SucursalController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
    Route::post('resend-verification', [AuthController::class, 'resendVerification']);
    Route::get('verify-email/{id}/{hash}', [AuthController::class, 'verifyEmail'])->name('verification.verify');

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

// Rutas de Países
Route::prefix('paises')->middleware('auth:api')->group(function () {
    Route::get('/', [PaisController::class, 'index']);
    Route::get('/stats', [PaisController::class, 'stats']);
    Route::get('/activos', [PaisController::class, 'activos']);
    Route::get('/{pais}', [PaisController::class, 'show']);
    Route::post('/', [PaisController::class, 'store']);
    Route::put('/{pais}', [PaisController::class, 'update']);
    Route::delete('/{pais}', [PaisController::class, 'destroy']);
    Route::patch('/{pais}/toggle-activo', [PaisController::class, 'toggleActivo']);
});

// Rutas de Empresas
Route::prefix('empresas')->middleware('auth:api')->group(function () {
    Route::get('/', [EmpresaController::class, 'index']);
    Route::get('/stats', [EmpresaController::class, 'stats']);
    Route::get('/activas', [EmpresaController::class, 'activas']);
    Route::get('/{empresa}', [EmpresaController::class, 'show']);
    Route::post('/', [EmpresaController::class, 'store']);
    Route::put('/{empresa}', [EmpresaController::class, 'update']);
    Route::delete('/{empresa}', [EmpresaController::class, 'destroy']);
    Route::patch('/{empresa}/toggle-status', [EmpresaController::class, 'toggleStatus']);
});

// Rutas de Sucursales
Route::prefix('sucursales')->middleware('auth:api')->group(function () {
    Route::get('/', [SucursalController::class, 'index']);
    Route::get('/stats', [SucursalController::class, 'stats']);
    Route::get('/{sucursal}', [SucursalController::class, 'show']);
    Route::post('/', [SucursalController::class, 'store']);
    Route::put('/{sucursal}', [SucursalController::class, 'update']);
    Route::delete('/{sucursal}', [SucursalController::class, 'destroy']);
    Route::patch('/{sucursal}/toggle-status', [SucursalController::class, 'toggleStatus']);
});

// Rutas de Usuarios
Route::prefix('users')->middleware('auth:api')->group(function () {
    Route::get('/', [UserController::class, 'index']);
    Route::get('/stats', [UserController::class, 'stats']);
    Route::post('/check-username', [UserController::class, 'checkUsername']);
    Route::post('/generate-username', [UserController::class, 'generateUsername']);
    Route::get('/{user}', [UserController::class, 'show']);
    Route::post('/', [UserController::class, 'store']);
    Route::put('/{user}', [UserController::class, 'update']);
    Route::delete('/{user}', [UserController::class, 'destroy']);
    Route::patch('/{user}/toggle-status', [UserController::class, 'toggleStatus']);
});

// Rutas de Roles
Route::prefix('roles')->middleware('auth:api')->group(function () {
    Route::get('/', [RoleController::class, 'index']);
    Route::get('/stats', [RoleController::class, 'stats']);
    Route::get('/permissions-structure', [RoleController::class, 'getPermissionsStructure']);
    Route::get('/{role}', [RoleController::class, 'show']);
    Route::post('/', [RoleController::class, 'store']);
    Route::put('/{role}', [RoleController::class, 'update']);
    Route::delete('/{role}', [RoleController::class, 'destroy']);
});
