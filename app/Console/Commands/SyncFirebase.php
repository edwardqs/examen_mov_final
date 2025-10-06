<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\FirebaseService;

class SyncFirebase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'firebase:sync {--type=all : Tipo de sincronización (products, categories, all)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sincronizar datos existentes con Firebase';

    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        parent::__construct();
        $this->firebaseService = $firebaseService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->option('type');

        $this->info('🔥 Iniciando sincronización con Firebase...');

        try {
            switch ($type) {
                case 'products':
                    $this->syncProducts();
                    break;
                case 'categories':
                    $this->syncCategories();
                    break;
                case 'all':
                default:
                    $this->syncCategories();
                    $this->syncProducts();
                    break;
            }

            $this->info('✅ Sincronización completada exitosamente!');

        } catch (\Exception $e) {
            $this->error('❌ Error durante la sincronización: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }

    private function syncProducts()
    {
        $this->info('📦 Sincronizando productos...');
        
        $result = $this->firebaseService->syncAllProducts();
        
        $this->info("✅ Productos sincronizados: {$result['synced']}/{$result['total']}");
    }

    private function syncCategories()
    {
        $this->info('📂 Sincronizando categorías...');
        
        $result = $this->firebaseService->syncAllCategories();
        
        $this->info("✅ Categorías sincronizadas: {$result['synced']}/{$result['total']}");
    }
}