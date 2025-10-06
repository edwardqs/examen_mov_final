<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Electrónicos',
                'description' => 'Dispositivos electrónicos y tecnología',
                'image_url' => 'https://via.placeholder.com/300x200/007bff/ffffff?text=Electrónicos',
                'is_active' => true
            ],
            [
                'name' => 'Ropa y Accesorios',
                'description' => 'Vestimenta y accesorios de moda',
                'image_url' => 'https://via.placeholder.com/300x200/28a745/ffffff?text=Ropa',
                'is_active' => true
            ],
            [
                'name' => 'Hogar y Jardín',
                'description' => 'Artículos para el hogar y jardinería',
                'image_url' => 'https://via.placeholder.com/300x200/ffc107/ffffff?text=Hogar',
                'is_active' => true
            ],
            [
                'name' => 'Deportes',
                'description' => 'Equipos y accesorios deportivos',
                'image_url' => 'https://via.placeholder.com/300x200/dc3545/ffffff?text=Deportes',
                'is_active' => true
            ],
            [
                'name' => 'Libros',
                'description' => 'Libros físicos y digitales',
                'image_url' => 'https://via.placeholder.com/300x200/6f42c1/ffffff?text=Libros',
                'is_active' => true
            ],
            [
                'name' => 'Salud y Belleza',
                'description' => 'Productos de cuidado personal y belleza',
                'image_url' => 'https://via.placeholder.com/300x200/e83e8c/ffffff?text=Belleza',
                'is_active' => true
            ],
            [
                'name' => 'Juguetes',
                'description' => 'Juguetes y entretenimiento para niños',
                'image_url' => 'https://via.placeholder.com/300x200/fd7e14/ffffff?text=Juguetes',
                'is_active' => true
            ],
            [
                'name' => 'Automóviles',
                'description' => 'Accesorios y repuestos para vehículos',
                'image_url' => 'https://via.placeholder.com/300x200/6c757d/ffffff?text=Auto',
                'is_active' => true
            ]
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
