<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Product;
use App\Services\FirebaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Order::with(['user', 'orderItems.product', 'payment']);

        // Filtros
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->has('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Ordenamiento
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Paginación
        $perPage = $request->get('per_page', 15);
        $orders = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
                'from' => $orders->firstItem(),
                'to' => $orders->lastItem(),
                'has_more_pages' => $orders->hasMorePages()
            ]
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'shipping_address' => 'required|array',
            'shipping_address.street' => 'required|string|max:255',
            'shipping_address.city' => 'required|string|max:100',
            'shipping_address.state' => 'required|string|max:100',
            'shipping_address.postal_code' => 'required|string|max:20',
            'shipping_address.country' => 'required|string|max:100',
            'billing_address' => 'nullable|array',
            'billing_address.street' => 'required_with:billing_address|string|max:255',
            'billing_address.city' => 'required_with:billing_address|string|max:100',
            'billing_address.state' => 'required_with:billing_address|string|max:100',
            'billing_address.postal_code' => 'required_with:billing_address|string|max:20',
            'billing_address.country' => 'required_with:billing_address|string|max:100',
            'notes' => 'nullable|string|max:500',
            'tax_rate' => 'nullable|numeric|min:0|max:1',
            'shipping_cost' => 'nullable|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Errores de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Calcular totales
            $subtotal = 0;
            $orderItems = [];

            foreach ($request->items as $item) {
                $product = Product::find($item['product_id']);
                
                if (!$product || !$product->is_active) {
                    throw new \Exception("Producto no disponible: {$product->name}");
                }

                if ($product->stock < $item['quantity']) {
                    throw new \Exception("Stock insuficiente para: {$product->name}");
                }

                $itemSubtotal = $product->price * $item['quantity'];
                $subtotal += $itemSubtotal;

                $orderItems[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_price' => $product->price,
                    'quantity' => $item['quantity'],
                    'subtotal' => $itemSubtotal
                ];

                // Actualizar stock
                $product->decrement('stock', $item['quantity']);
            }

            $taxRate = $request->get('tax_rate', 0.16); // 16% por defecto
            $tax = $subtotal * $taxRate;
            $shippingCost = $request->get('shipping_cost', 0);
            $total = $subtotal + $tax + $shippingCost;

            // Crear orden
            $order = Order::create([
                'order_number' => 'ORD-' . time() . '-' . rand(1000, 9999),
                'user_id' => $request->user()->id,
                'status' => 'pending',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping_cost' => $shippingCost,
                'total' => $total,
                'shipping_address' => $request->shipping_address,
                'billing_address' => $request->billing_address ?? $request->shipping_address,
                'notes' => $request->notes
            ]);

            // Crear items de la orden
            foreach ($orderItems as $item) {
                $order->orderItems()->create($item);
            }

            DB::commit();

            $order->load(['orderItems.product', 'user']);

            // Sincronizar con Firebase
            try {
                $this->firebaseService->syncOrder($order);
            } catch (\Exception $e) {
                \Log::error('Error sincronizando orden con Firebase', [
                    'order_id' => $order->id,
                    'error' => $e->getMessage()
                ]);
                // No fallar la creación de la orden si Firebase falla
            }

            return response()->json([
                'success' => true,
                'message' => 'Orden creada exitosamente',
                'data' => $order
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();
            
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $order = Order::with(['user', 'orderItems.product', 'payment'])->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Orden no encontrada'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Orden no encontrada'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:pending,confirmed,processing,shipped,delivered,cancelled',
            'shipping_address' => 'sometimes|array',
            'billing_address' => 'sometimes|array',
            'notes' => 'sometimes|nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Errores de validación',
                'errors' => $validator->errors()
            ], 422);
        }

        // Actualizar fechas según el estado
        $updateData = $request->only(['status', 'shipping_address', 'billing_address', 'notes']);

        if ($request->has('status')) {
            if ($request->status === 'shipped' && !$order->shipped_at) {
                $updateData['shipped_at'] = now();
            }
            if ($request->status === 'delivered' && !$order->delivered_at) {
                $updateData['delivered_at'] = now();
            }
        }

        $order->update($updateData);
        $order->load(['orderItems.product', 'user', 'payment']);

        // Sincronizar con Firebase
        try {
            $this->firebaseService->syncOrder($order);
        } catch (\Exception $e) {
            \Log::error('Error sincronizando orden actualizada con Firebase', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
            // No fallar la actualización si Firebase falla
        }

        return response()->json([
            'success' => true,
            'message' => 'Orden actualizada exitosamente',
            'data' => $order
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Orden no encontrada'
            ], 404);
        }

        if (!in_array($order->status, ['pending', 'cancelled'])) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede eliminar una orden que ya está en proceso'
            ], 400);
        }

        DB::beginTransaction();

        try {
            // Restaurar stock si la orden está pendiente
            if ($order->status === 'pending') {
                foreach ($order->orderItems as $item) {
                    $product = Product::find($item->product_id);
                    if ($product) {
                        $product->increment('stock', $item->quantity);
                    }
                }
            }

            $order->delete();
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Orden eliminada exitosamente'
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            return response()->json([
                'success' => false,
                'message' => 'Error al eliminar la orden'
            ], 500);
        }
    }

    /**
     * Obtener órdenes del usuario autenticado
     */
    public function myOrders(Request $request)
    {
        $query = Order::where('user_id', $request->user()->id)
                     ->with(['orderItems.product', 'payment']);

        // Filtros
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Ordenamiento
        $query->orderBy('created_at', 'desc');

        // Paginación
        $perPage = $request->get('per_page', 10);
        $orders = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $orders->items(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
                'from' => $orders->firstItem(),
                'to' => $orders->lastItem(),
                'has_more_pages' => $orders->hasMorePages()
            ]
        ]);
    }

    /**
     * Cancelar orden
     */
    public function cancel(string $id)
    {
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Orden no encontrada'
            ], 404);
        }

        if (!in_array($order->status, ['pending', 'confirmed'])) {
            return response()->json([
                'success' => false,
                'message' => 'No se puede cancelar esta orden'
            ], 400);
        }

        DB::beginTransaction();

        try {
            // Restaurar stock
            foreach ($order->orderItems as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $product->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => 'cancelled']);
            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Orden cancelada exitosamente',
                'data' => $order
            ]);

        } catch (\Exception $e) {
            DB::rollback();
            
            return response()->json([
                'success' => false,
                'message' => 'Error al cancelar la orden'
            ], 500);
        }
    }
}
