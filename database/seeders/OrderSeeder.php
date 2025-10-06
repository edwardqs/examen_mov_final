<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Product;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $users = User::all();
        $products = Product::all();

        if ($users->isEmpty() || $products->isEmpty()) {
            $this->command->info('No hay usuarios o productos para crear órdenes');
            return;
        }

        $statuses = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];

        for ($i = 1; $i <= 15; $i++) {
            $user = $users->random();
            $status = $statuses[array_rand($statuses)];
            
            $subtotal = rand(50, 500);
            $tax = $subtotal * 0.19; // 19% IVA
            $shipping = rand(5, 25);
            $total = $subtotal + $tax + $shipping;

            $order = Order::create([
                'order_number' => 'ORD-' . str_pad($i, 6, '0', STR_PAD_LEFT),
                'user_id' => $user->id,
                'status' => $status,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'shipping_cost' => $shipping,
                'total' => $total,
                'shipping_address' => [
                    'street' => 'Calle ' . rand(1, 100) . ' #' . rand(1, 50) . '-' . rand(1, 99),
                    'city' => 'Bogotá',
                    'state' => 'Cundinamarca',
                    'postal_code' => rand(10000, 99999),
                    'country' => 'Colombia'
                ],
                'billing_address' => [
                    'street' => 'Calle ' . rand(1, 100) . ' #' . rand(1, 50) . '-' . rand(1, 99),
                    'city' => 'Bogotá',
                    'state' => 'Cundinamarca',
                    'postal_code' => rand(10000, 99999),
                    'country' => 'Colombia'
                ],
                'notes' => $i % 3 == 0 ? 'Entrega en horario de oficina' : null,
                'shipped_at' => in_array($status, ['shipped', 'delivered']) ? now()->subDays(rand(1, 5)) : null,
                'delivered_at' => $status === 'delivered' ? now()->subDays(rand(0, 3)) : null,
            ]);

            // Crear items para la orden
            $numItems = rand(1, 4);
            for ($j = 0; $j < $numItems; $j++) {
                $product = $products->random();
                $quantity = rand(1, 3);
                $price = $product->price;
                $itemSubtotal = $price * $quantity;

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_price' => $price,
                    'quantity' => $quantity,
                    'subtotal' => $itemSubtotal,
                ]);
            }
        }

        $this->command->info('15 órdenes creadas exitosamente');
    }
}
