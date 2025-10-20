<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Services\FirebaseService;

class UserController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    /**
     * Display a listing of users.
     */
    public function index(Request $request)
    {
        $query = User::query();

        // Filtros
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->has('search')) {
            $query->where(function($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%')
                  ->orWhere('phone', 'like', '%' . $request->search . '%');
            });
        }

        // Ordenamiento
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginación
        $perPage = $request->get('per_page', 15);
        $perPage = min($perPage, 50); // Máximo 50 elementos por página
        
        $users = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $users->items(),
            'pagination' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
                'from' => $users->firstItem(),
                'to' => $users->lastItem(),
                'has_more_pages' => $users->hasMorePages()
            ]
        ]);
    }

    /**
     * Display the specified user.
     */
    public function show($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $user
        ]);
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, $id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|string|email|max:255|unique:users,email,' . $id,
            'phone' => 'sometimes|nullable|string|max:20',
            'address' => 'sometimes|nullable|string|max:500',
            'role' => 'sometimes|in:customer,admin',
            'is_active' => 'sometimes|boolean',
            'password' => 'sometimes|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Errores de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        $updateData = $request->only(['name', 'email', 'phone', 'address', 'role', 'is_active']);
        
        // Si se proporciona una nueva contraseña, hashearla
        if ($request->has('password')) {
            $updateData['password'] = Hash::make($request->password);
        }

        $user->update($updateData);

        // Sincronizar cambios con Firebase
        try {
            $firebaseUserData = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'updated_at' => $user->updated_at->toISOString(),
            ];
            
            $this->firebaseService->syncUser($user->id, $firebaseUserData);
        } catch (\Throwable $e) {
            \Log::error('Error actualizando usuario en Firebase: ' . $e->getMessage());
            // No fallar la operación si Firebase falla, pero registrar el error
        }

        return response()->json([
            'success' => true,
            'message' => 'Usuario actualizado exitosamente',
            'data' => $user->fresh()
        ]);
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Verificar que no sea el usuario actual
        if (auth()->id() === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes eliminar tu propia cuenta'
            ], 403);
        }

        // Verificar si el usuario tiene órdenes asociadas
        if ($user->orders()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar el usuario porque tiene órdenes asociadas. Considera desactivarlo en su lugar.'
            ], 409);
        }

        try {
            // Eliminar de Firebase
            $this->firebaseService->deleteUser($user->id);
        } catch (\Throwable $e) {
            \Log::error('Error eliminando usuario de Firebase: ' . $e->getMessage());
        }

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Usuario eliminado exitosamente'
        ]);
    }

    /**
     * Toggle user active status.
     */
    public function toggleStatus($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Usuario no encontrado'
            ], 404);
        }

        // Verificar que no sea el usuario actual
        if (auth()->id() === $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'No puedes cambiar el estado de tu propia cuenta'
            ], 403);
        }

        $user->is_active = !$user->is_active;
        $user->save();

        // Sincronizar cambios con Firebase
        try {
            $firebaseUserData = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'updated_at' => $user->updated_at->toISOString(),
            ];
            
            $this->firebaseService->syncUser($user->id, $firebaseUserData);
        } catch (\Throwable $e) {
            \Log::error('Error actualizando estado de usuario en Firebase: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Estado del usuario actualizado exitosamente',
            'data' => $user
        ]);
    }

    /**
     * Get user statistics.
     */
    public function statistics()
    {
        $totalUsers = User::count();
        $activeUsers = User::where('is_active', true)->count();
        $inactiveUsers = User::where('is_active', false)->count();
        $adminUsers = User::where('role', 'admin')->count();
        $customerUsers = User::where('role', 'customer')->count();

        return response()->json([
            'success' => true,
            'data' => [
                'total_users' => $totalUsers,
                'active_users' => $activeUsers,
                'inactive_users' => $inactiveUsers,
                'admin_users' => $adminUsers,
                'customer_users' => $customerUsers,
            ]
        ]);
    }
}