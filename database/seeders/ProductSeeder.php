<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Product;
use App\Models\Category;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Obtener las categorías creadas
        $electronics = Category::where('name', 'Electrónicos')->first();
        $clothing = Category::where('name', 'Ropa y Accesorios')->first();
        $home = Category::where('name', 'Hogar y Jardín')->first();
        $sports = Category::where('name', 'Deportes')->first();
        $books = Category::where('name', 'Libros')->first();
        $beauty = Category::where('name', 'Salud y Belleza')->first();

        $products = [
            // Electrónicos
            [
                'name' => 'Smartphone Samsung Galaxy A54',
                'description' => 'Smartphone con pantalla de 6.4 pulgadas, cámara triple de 50MP y batería de 5000mAh',
                'price' => 299.99,
                'stock' => 50,
                'sku' => 'SAMSUNG-A54-001',
                'images' => [
                    'https://via.placeholder.com/400x400/007bff/ffffff?text=Galaxy+A54',
                    'https://via.placeholder.com/400x400/0056b3/ffffff?text=Galaxy+A54+Back'
                ],
                'category_id' => $electronics->id,
                'is_active' => true,
                'weight' => 202.0,
                'specifications' => [
                    'pantalla' => '6.4" Super AMOLED',
                    'procesador' => 'Exynos 1380',
                    'ram' => '6GB',
                    'almacenamiento' => '128GB',
                    'camara' => '50MP + 12MP + 5MP',
                    'bateria' => '5000mAh'
                ]
            ],
            [
                'name' => 'Laptop HP Pavilion 15',
                'description' => 'Laptop con procesador Intel Core i5, 8GB RAM, SSD 256GB y pantalla de 15.6 pulgadas',
                'price' => 649.99,
                'stock' => 25,
                'sku' => 'HP-PAVILION-15-001',
                'images' => [
                    'https://via.placeholder.com/400x400/007bff/ffffff?text=HP+Pavilion',
                    'https://via.placeholder.com/400x400/0056b3/ffffff?text=HP+Pavilion+Open'
                ],
                'category_id' => $electronics->id,
                'is_active' => true,
                'weight' => 1750.0,
                'specifications' => [
                    'procesador' => 'Intel Core i5-1235U',
                    'ram' => '8GB DDR4',
                    'almacenamiento' => '256GB SSD',
                    'pantalla' => '15.6" Full HD',
                    'grafica' => 'Intel Iris Xe',
                    'sistema' => 'Windows 11'
                ]
            ],
            [
                'name' => 'Auriculares Sony WH-1000XM4',
                'description' => 'Auriculares inalámbricos con cancelación de ruido activa y hasta 30 horas de batería',
                'price' => 199.99,
                'stock' => 75,
                'sku' => 'SONY-WH1000XM4-001',
                'images' => [
                    'https://via.placeholder.com/400x400/007bff/ffffff?text=Sony+WH1000XM4'
                ],
                'category_id' => $electronics->id,
                'is_active' => true,
                'weight' => 254.0,
                'specifications' => [
                    'tipo' => 'Over-ear',
                    'conectividad' => 'Bluetooth 5.0',
                    'bateria' => '30 horas',
                    'cancelacion_ruido' => 'Activa',
                    'carga_rapida' => '10 min = 5 horas'
                ]
            ],

            // Ropa y Accesorios
            [
                'name' => 'Camiseta Polo Clásica',
                'description' => 'Camiseta polo de algodón 100% en varios colores disponibles',
                'price' => 29.99,
                'stock' => 100,
                'sku' => 'POLO-CLASSIC-001',
                'images' => [
                    'https://via.placeholder.com/400x400/28a745/ffffff?text=Polo+Shirt'
                ],
                'category_id' => $clothing->id,
                'is_active' => true,
                'weight' => 200.0,
                'specifications' => [
                    'material' => '100% Algodón',
                    'tallas' => 'S, M, L, XL, XXL',
                    'colores' => 'Blanco, Negro, Azul, Rojo',
                    'cuidado' => 'Lavable en máquina'
                ]
            ],
            [
                'name' => 'Jeans Denim Clásico',
                'description' => 'Pantalón jeans de corte clásico en denim de alta calidad',
                'price' => 59.99,
                'stock' => 80,
                'sku' => 'JEANS-CLASSIC-001',
                'images' => [
                    'https://via.placeholder.com/400x400/28a745/ffffff?text=Jeans'
                ],
                'category_id' => $clothing->id,
                'is_active' => true,
                'weight' => 500.0,
                'specifications' => [
                    'material' => '98% Algodón, 2% Elastano',
                    'tallas' => '28, 30, 32, 34, 36, 38',
                    'corte' => 'Regular fit',
                    'color' => 'Azul índigo'
                ]
            ],

            // Hogar y Jardín
            [
                'name' => 'Cafetera Automática Delonghi',
                'description' => 'Cafetera automática con molinillo integrado y sistema de espuma de leche',
                'price' => 399.99,
                'stock' => 30,
                'sku' => 'DELONGHI-CAFE-001',
                'images' => [
                    'https://via.placeholder.com/400x400/ffc107/ffffff?text=Cafetera'
                ],
                'category_id' => $home->id,
                'is_active' => true,
                'weight' => 8500.0,
                'specifications' => [
                    'capacidad' => '1.8L',
                    'presion' => '15 bar',
                    'molinillo' => 'Integrado',
                    'espumador' => 'Automático',
                    'programable' => 'Sí'
                ]
            ],
            [
                'name' => 'Set de Herramientas de Jardín',
                'description' => 'Kit completo de herramientas para jardinería con mango ergonómico',
                'price' => 79.99,
                'stock' => 45,
                'sku' => 'GARDEN-TOOLS-001',
                'images' => [
                    'https://via.placeholder.com/400x400/ffc107/ffffff?text=Garden+Tools'
                ],
                'category_id' => $home->id,
                'is_active' => true,
                'weight' => 2500.0,
                'specifications' => [
                    'incluye' => 'Pala, rastrillo, tijeras, regadera',
                    'material' => 'Acero inoxidable',
                    'mango' => 'Ergonómico antideslizante',
                    'garantia' => '2 años'
                ]
            ],

            // Deportes
            [
                'name' => 'Pelota de Fútbol Nike',
                'description' => 'Pelota oficial de fútbol con tecnología Nike Aerowsculpt',
                'price' => 39.99,
                'stock' => 60,
                'sku' => 'NIKE-FOOTBALL-001',
                'images' => [
                    'https://via.placeholder.com/400x400/dc3545/ffffff?text=Nike+Ball'
                ],
                'category_id' => $sports->id,
                'is_active' => true,
                'weight' => 450.0,
                'specifications' => [
                    'talla' => '5 (oficial)',
                    'material' => 'Cuero sintético',
                    'tecnologia' => 'Nike Aerowsculpt',
                    'certificacion' => 'FIFA Quality'
                ]
            ],
            [
                'name' => 'Mancuernas Ajustables 20kg',
                'description' => 'Par de mancuernas ajustables de 5kg a 20kg cada una',
                'price' => 149.99,
                'stock' => 20,
                'sku' => 'DUMBBELLS-ADJ-001',
                'images' => [
                    'https://via.placeholder.com/400x400/dc3545/ffffff?text=Dumbbells'
                ],
                'category_id' => $sports->id,
                'is_active' => true,
                'weight' => 40000.0,
                'specifications' => [
                    'peso_max' => '20kg por mancuerna',
                    'peso_min' => '5kg por mancuerna',
                    'incrementos' => '2.5kg',
                    'material' => 'Hierro fundido con recubrimiento'
                ]
            ],

            // Libros
            [
                'name' => 'El Quijote de la Mancha',
                'description' => 'Edición completa de la obra maestra de Miguel de Cervantes',
                'price' => 24.99,
                'stock' => 40,
                'sku' => 'BOOK-QUIJOTE-001',
                'images' => [
                    'https://via.placeholder.com/400x400/6f42c1/ffffff?text=El+Quijote'
                ],
                'category_id' => $books->id,
                'is_active' => true,
                'weight' => 800.0,
                'specifications' => [
                    'autor' => 'Miguel de Cervantes',
                    'paginas' => '1200',
                    'editorial' => 'Clásicos Universales',
                    'idioma' => 'Español',
                    'formato' => 'Tapa dura'
                ]
            ],

            // Salud y Belleza
            [
                'name' => 'Crema Facial Hidratante',
                'description' => 'Crema facial hidratante con ácido hialurónico para todo tipo de piel',
                'price' => 34.99,
                'stock' => 70,
                'sku' => 'CREAM-FACE-001',
                'images' => [
                    'https://via.placeholder.com/400x400/e83e8c/ffffff?text=Face+Cream'
                ],
                'category_id' => $beauty->id,
                'is_active' => true,
                'weight' => 150.0,
                'specifications' => [
                    'contenido' => '50ml',
                    'ingredientes' => 'Ácido hialurónico, Vitamina E',
                    'tipo_piel' => 'Todo tipo',
                    'spf' => 'No',
                    'uso' => 'Día y noche'
                ]
            ]
        ];

        foreach ($products as $product) {
            Product::create($product);
        }
    }
}
