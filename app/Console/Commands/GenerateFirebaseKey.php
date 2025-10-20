<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\FirebaseService;
use App\Models\Product;

class GenerateFirebaseKey extends Command
{
    protected $signature = 'firebase:diagnose';
    protected $description = 'Diagnostica problemas de conexión con Firebase';

    public function handle()
    {
        $this->info('🔍 Diagnosticando conexión con Firebase...');
        
        // Verificar archivo de credenciales
        $credentialsPath = config('firebase.projects.app.credentials.file');
        $this->info("📁 Ruta de credenciales: {$credentialsPath}");
        
        if (!file_exists($credentialsPath)) {
            $this->error('❌ El archivo de credenciales no existe');
            return 1;
        }
        
        $this->info('✅ Archivo de credenciales encontrado');
        
        // Verificar contenido del archivo
        try {
            $credentials = json_decode(file_get_contents($credentialsPath), true);
            $this->info("📧 Client email: {$credentials['client_email']}");
            $this->info("🆔 Project ID: {$credentials['project_id']}");
        } catch (\Exception $e) {
            $this->error("❌ Error leyendo credenciales: {$e->getMessage()}");
            return 1;
        }
        
        // Verificar URL de base de datos
        $databaseUrl = config('firebase.projects.app.database.url');
        $this->info("🌐 Database URL: {$databaseUrl}");
        
        // Probar conexión con Firebase
        $this->info('🔄 Probando conexión con Firebase...');
        
        try {
            $firebaseService = app(FirebaseService::class);
            $product = Product::first();
            
            if (!$product) {
                $this->error('❌ No hay productos para probar');
                return 1;
            }
            
            $this->info("🛍️ Probando con producto ID: {$product->id}");
            
            // Intentar sincronizar
            $result = $firebaseService->syncProduct($product);
            
            if ($result) {
                $this->info('✅ Sincronización exitosa con Firebase');
            } else {
                $this->error('❌ Falló la sincronización con Firebase');
                
                // Mostrar los últimos logs para más detalles
                $this->warn('📋 Revisando logs recientes...');
                $logPath = storage_path('logs/laravel.log');
                if (file_exists($logPath)) {
                    $logs = file_get_contents($logPath);
                    $lines = explode("\n", $logs);
                    $recentLines = array_slice($lines, -10);
                    foreach ($recentLines as $line) {
                        if (strpos($line, 'Firebase') !== false || strpos($line, 'Error') !== false) {
                            $this->warn($line);
                        }
                    }
                }
            }
            
        } catch (\Exception $e) {
            $this->error("❌ Error de conexión: {$e->getMessage()}");
            $this->error("📋 Detalles: {$e->getFile()}:{$e->getLine()}");
            
            // Mostrar posibles soluciones
            $this->warn('💡 Posibles soluciones:');
            $this->warn('1. Regenerar credenciales de Firebase desde la consola');
            $this->warn('2. Verificar que el tiempo del servidor esté sincronizado');
            $this->warn('3. Verificar permisos de la cuenta de servicio');
            
            return 1;
        }
        
        return 0;
    }
}
