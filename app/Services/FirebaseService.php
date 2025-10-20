<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Database;
use App\Models\Product;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;

class FirebaseService
{
    private $database;

    public function __construct()
    {
        try {
            $credentialsPath = base_path(env('FIREBASE_CREDENTIALS'));
            $databaseUrl = env('FIREBASE_DATABASE_URL');

            if (!file_exists($credentialsPath)) {
                throw new \Exception("Archivo de credenciales no encontrado: " . $credentialsPath);
            }

            $factory = (new Factory)
                ->withServiceAccount($credentialsPath)
                ->withDatabaseUri($databaseUrl);

            $this->database = $factory->createDatabase();
        } catch (\Exception $e) {
            \Log::error('Error inicializando Firebase: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Sincronizar orden con Firebase
     */
    public function syncOrder(Order $order)
    {
        try {
            $orderData = [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'user_id' => $order->user_id,
                'user_name' => $order->user ? $order->user->name : null,
                'user_email' => $order->user ? $order->user->email : null,
                'status' => $order->status,
                'subtotal' => (float) $order->subtotal,
                'tax' => (float) $order->tax,
                'shipping_cost' => (float) $order->shipping_cost,
                'total' => (float) $order->total,
                'shipping_address' => $order->shipping_address,
                'billing_address' => $order->billing_address,
                'notes' => $order->notes,
                'items' => [],
                'created_at' => $order->created_at->toISOString(),
                'updated_at' => $order->updated_at->toISOString(),
            ];

            // Agregar items de la orden
            if ($order->orderItems) {
                foreach ($order->orderItems as $item) {
                    $orderData['items'][] = [
                        'product_id' => $item->product_id,
                        'product_name' => $item->product_name,
                        'product_price' => (float) $item->product_price,
                        'quantity' => $item->quantity,
                        'subtotal' => (float) $item->subtotal
                    ];
                }
            }

            $this->database
                ->getReference('orders/' . $order->id)
                ->set($orderData);

            \Log::info('Orden sincronizada con Firebase', ['order_id' => $order->id]);
            return true;

        } catch (\Throwable $e) {
            \Log::error('Error sincronizando orden con Firebase', [
                'order_id' => $order->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Eliminar orden de Firebase
     */
    public function deleteOrder($orderId)
    {
        try {
            $this->database
                ->getReference('orders/' . $orderId)
                ->remove();

            \Log::info('Orden eliminada de Firebase', ['order_id' => $orderId]);
            return true;

        } catch (\Throwable $e) {
            \Log::error('Error eliminando orden de Firebase', [
                'order_id' => $orderId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Sincronizar producto con Firebase
     */
    public function syncProduct(Product $product)
    {
        try {
            $productData = [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $product->description,
                'price' => (float) $product->price,
                'stock' => $product->stock,
                'sku' => $product->sku,
                'category_id' => $product->category_id,
                'category_name' => $product->category ? $product->category->name : null,
                'images' => $product->images,
                'weight' => $product->weight ? (float) $product->weight : null,
                'specifications' => $product->specifications,
                'is_active' => $product->is_active,
                'created_at' => $product->created_at->toISOString(),
                'updated_at' => $product->updated_at->toISOString(),
            ];

            $this->database
                ->getReference('products/' . $product->id)
                ->set($productData);

            \Log::info('Producto sincronizado con Firebase', ['product_id' => $product->id]);
            return true;

        } catch (\Throwable $e) {
            \Log::error('Error sincronizando producto con Firebase', [
                'product_id' => $product->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Eliminar producto de Firebase
     */
    public function deleteProduct($productId)
    {
        try {
            $this->database
                ->getReference('products/' . $productId)
                ->remove();

            \Log::info('Producto eliminado de Firebase', ['product_id' => $productId]);
            return true;

        } catch (\Throwable $e) {
            \Log::error('Error eliminando producto de Firebase', [
                'product_id' => $productId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Sincronizar categoría con Firebase
     */
    public function syncCategory(Category $category)
    {
        try {
            $categoryData = [
                'id' => $category->id,
                'name' => $category->name,
                'description' => $category->description,
                'is_active' => $category->is_active,
                'created_at' => $category->created_at->toISOString(),
                'updated_at' => $category->updated_at->toISOString(),
            ];

            $this->database
                ->getReference('categories/' . $category->id)
                ->set($categoryData);

            \Log::info('Categoría sincronizada con Firebase', ['category_id' => $category->id]);
            return true;

        } catch (\Throwable $e) {
            \Log::error('Error sincronizando categoría con Firebase', [
                'category_id' => $category->id,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Sincronizar todos los productos existentes
     */
    public function syncAllProducts()
    {
        try {
            $products = Product::with('category')->get();
            $synced = 0;

            foreach ($products as $product) {
                if ($this->syncProduct($product)) {
                    $synced++;
                }
            }

            \Log::info('Sincronización masiva completada', [
                'total_products' => $products->count(),
                'synced_products' => $synced
            ]);

            return [
                'total' => $products->count(),
                'synced' => $synced
            ];

        } catch (\Throwable $e) {
            \Log::error('Error en sincronización masiva', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Sincronizar todas las categorías existentes
     */
    public function syncAllCategories()
    {
        try {
            $categories = Category::all();
            $synced = 0;

            foreach ($categories as $category) {
                if ($this->syncCategory($category)) {
                    $synced++;
                }
            }

            \Log::info('Sincronización de categorías completada', [
                'total_categories' => $categories->count(),
                'synced_categories' => $synced
            ]);

            return [
                'total' => $categories->count(),
                'synced' => $synced
            ];

        } catch (\Throwable $e) {
            \Log::error('Error en sincronización de categorías', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Sincronizar usuario con Firebase
     */
    public function syncUser($userId, $userData)
    {
        try {
            $this->database
                ->getReference('users/' . $userId)
                ->set($userData);

            \Log::info('Usuario sincronizado con Firebase', ['user_id' => $userId]);
            return true;

        } catch (\Throwable $e) {
            \Log::error('Error sincronizando usuario con Firebase', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Eliminar usuario de Firebase
     */
    public function deleteUser($userId)
    {
        try {
            $this->database
                ->getReference('users/' . $userId)
                ->remove();

            \Log::info('Usuario eliminado de Firebase', ['user_id' => $userId]);
            return true;

        } catch (\Throwable $e) {
            \Log::error('Error eliminando usuario de Firebase', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * Sincronizar todos los usuarios existentes
     */
    public function syncAllUsers()
    {
        try {
            $users = User::all();
            $synced = 0;

            foreach ($users as $user) {
                $userData = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'address' => $user->address,
                    'role' => $user->role,
                    'is_active' => $user->is_active,
                    'created_at' => $user->created_at->toISOString(),
                    'updated_at' => $user->updated_at->toISOString(),
                ];

                if ($this->syncUser($user->id, $userData)) {
                    $synced++;
                }
            }

            \Log::info('Sincronización de usuarios completada', [
                'total_users' => $users->count(),
                'synced_users' => $synced
            ]);

            return [
                'total' => $users->count(),
                'synced' => $synced
            ];

        } catch (\Throwable $e) {
            \Log::error('Error en sincronización de usuarios', ['error' => $e->getMessage()]);
            throw $e;
        }
    }
}